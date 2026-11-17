<?php

namespace WPAffiliate\App\Services;

use WPAffiliate\Core\Models\CommissionEarning;
use WPAffiliate\Core\Models\Order;

defined('ABSPATH') or exit;

/**
 * Corrige datos guardados por versiones anteriores (y por Relay):
 *
 * - ordered_at se guardaba en formato de 12 horas y con el desfase horario
 *   aplicado: se recalcula en UTC desde el pedido de WooCommerce.
 * - total_amount se sobrescribia con la base comisionable al cambiar el estado
 *   del pedido: se restaura el total real y la base pasa a calculated_total_amount.
 *
 * - Las comisiones anuladas sin nota para el afiliado reciben la nota
 *   automatica con el motivo (pedido cancelado, reembolsado...).
 *
 * Es idempotente: se puede ejecutar varias veces sin efectos secundarios.
 */
class DataRepair
{
    /**
     * Sube este numero cuando haya que volver a pasar la reparacion.
     */
    const REVISION = 4;
    const OPTION = 'wpaff_data_repair_rev';
    const BATCH = 200;

    public static function maybeRun()
    {
        if ((int)get_option(self::OPTION, 0) >= self::REVISION) {
            return;
        }

        // wc_get_order() necesita WooCommerce inicializado.
        if (!did_action('woocommerce_init')) {
            return;
        }

        self::run();
    }

    public static function run()
    {
        global $wpdb;

        if (!function_exists('wc_get_order')) {
            return 0;
        }

        $table = Order::getTableName();
        $fixed = 0;
        $lastId = 0;

        do {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT id, woo_order_id, total_amount, calculated_total_amount FROM `{$table}` WHERE id > %d ORDER BY id ASC LIMIT %d",
                $lastId,
                self::BATCH
            ));

            foreach ($rows as $row) {
                $lastId = (int)$row->id;
                $order = wc_get_order((int)$row->woo_order_id);

                if (!$order) {
                    continue;
                }

                $data = ['total_amount' => (float)$order->get_total()];

                $created = $order->get_date_created();

                if ($created) {
                    $data['ordered_at'] = gmdate('Y-m-d H:i:s', $created->getTimestamp());
                }

                // Si total_amount guardaba la base y calculated_total_amount esta vacio,
                // se recupera la base antes de sobrescribir.
                if ($row->calculated_total_amount === null && $row->total_amount !== null) {
                    $data['calculated_total_amount'] = (float)$row->total_amount;
                }

                $wpdb->update($table, $data, ['id' => (int)$row->id]);
                $fixed++;
            }
        } while (count($rows) === self::BATCH);

        self::fillRejectionNotes();

        // Restos de versiones anteriores que ya no se usan.
        delete_option('wpaff_code_aliases');
        delete_option('wpaff_github_token');

        update_option(self::OPTION, self::REVISION);

        return $fixed;
    }

    /**
     * Nota automatica para las comisiones anuladas que no tienen ninguna.
     */
    private static function fillRejectionNotes()
    {
        global $wpdb;

        $ce = CommissionEarning::getTableName();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $columns = (array)$wpdb->get_col("SHOW COLUMNS FROM `{$ce}`");

        if (!in_array('affiliate_note', $columns, true)) {
            return;
        }

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT c.id, c.reason, c.order_id FROM `{$ce}` c
             WHERE c.status = %s AND (c.affiliate_note IS NULL OR c.affiliate_note = '')",
            CommissionEarning::REJECTED
        ));
        // phpcs:enable

        foreach ($rows as $row) {
            if (preg_match('/Failure Order\s+([a-z0-9_-]+)/i', (string)$row->reason, $m)) {
                $note = CommissionNotes::forOrderStatus(strtolower($m[1]));
            } else {
                $note = CommissionNotes::forRejectedCommission((object)['order_id' => $row->order_id]);
            }

            $wpdb->update($ce, ['affiliate_note' => $note, 'affiliate_note_auto' => 1], ['id' => (int)$row->id]);
        }
    }
}
