<?php

namespace WPAffiliate\App\Services;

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
 * Es idempotente: se puede ejecutar varias veces sin efectos secundarios.
 */
class DataRepair
{
    /**
     * Sube este numero cuando haya que volver a pasar la reparacion.
     */
    const REVISION = 3;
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

        // Alias de codigos de una version de pruebas: ya no se usan.
        delete_option('wpaff_code_aliases');

        update_option(self::OPTION, self::REVISION);

        return $fixed;
    }
}
