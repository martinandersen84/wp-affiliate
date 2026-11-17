<?php

namespace WPAffiliate\App\Services;

use WPAffiliate\Core\Models\CommissionEarning;
use WPAffiliate\Core\Models\Order;

defined('ABSPATH') or exit;

/**
 * Nota de cada comision que ve el afiliado en su panel (sobre todo, por que
 * se ha anulado).
 *
 * - Se rellena sola al anularse (pedido cancelado, reembolsado... o anulada
 *   desde la administracion) y se marca como automatica.
 * - Se puede editar a mano desde la ficha de la comision; entonces deja de
 *   ser automatica y ya no se sobrescribe.
 * - Si una comision anulada vuelve a aprobarse, la nota automatica se borra.
 */
class CommissionNotes
{
    /**
     * Texto para un estado de pedido que anula la comision.
     */
    public static function forOrderStatus($status)
    {
        $status = preg_replace('/^wc-/', '', (string)$status);

        $texts = [
            'cancelled' => __('Pedido cancelado', 'wp-affiliate'),
            'refunded'  => __('Pedido reembolsado', 'wp-affiliate'),
            'failed'    => __('El pago del pedido no se completó', 'wp-affiliate'),
        ];

        if (isset($texts[$status])) {
            return $texts[$status];
        }

        $name = function_exists('wc_get_order_status_name') ? wc_get_order_status_name($status) : $status;

        return sprintf(__('Pedido en estado «%s»', 'wp-affiliate'), $name);
    }

    public static function forManualRejection()
    {
        return __('Anulada por la tienda', 'wp-affiliate');
    }

    /**
     * Motivo de una anulacion hecha desde la administracion: si el pedido esta
     * en un estado que anula la comision, se usa ese motivo.
     */
    public static function forRejectedCommission($commission)
    {
        if (!empty($commission->order_id) && function_exists('wc_get_order')) {
            $order = Order::query()->find((int)$commission->order_id);
            $wcOrder = $order ? wc_get_order((int)$order->woo_order_id) : null;

            if ($wcOrder) {
                $failure = (array)Settings::get('affiliate_settings.failure_order_status', ['cancelled', 'refunded']);

                if (in_array($wcOrder->get_status(), $failure, true) || $wcOrder->get_status() === 'failed') {
                    return self::forOrderStatus($wcOrder->get_status());
                }
            }
        }

        return self::forManualRejection();
    }

    /**
     * Pone una nota automatica, salvo que ya haya una escrita a mano.
     */
    public static function setAuto($commissionId, $note)
    {
        $commission = CommissionEarning::query()->find((int)$commissionId);

        if (!$commission) {
            return;
        }

        $hasManual = trim((string)($commission->affiliate_note ?? '')) !== '' && empty($commission->affiliate_note_auto);

        if ($hasManual) {
            return;
        }

        CommissionEarning::query()->update([
            'affiliate_note'      => $note,
            'affiliate_note_auto' => 1,
        ], ['id' => (int)$commissionId]);
    }

    /**
     * Nota escrita a mano (vacia para quitarla).
     */
    public static function setManual($commissionId, $note)
    {
        $note = trim((string)$note);

        CommissionEarning::query()->update([
            'affiliate_note'      => $note === '' ? null : $note,
            'affiliate_note_auto' => 0,
        ], ['id' => (int)$commissionId]);
    }

    /**
     * Borra la nota si era automatica (p. ej. al volver a aprobarse).
     */
    public static function clearAuto($commissionId)
    {
        $commission = CommissionEarning::query()->find((int)$commissionId);

        if (!$commission || empty($commission->affiliate_note_auto)) {
            return;
        }

        CommissionEarning::query()->update([
            'affiliate_note'      => null,
            'affiliate_note_auto' => 0,
        ], ['id' => (int)$commissionId]);
    }

    /**
     * Ajusta la nota tras un cambio de estado.
     */
    public static function afterStatusChange($commissionId, $newStatus, $autoNote = '')
    {
        if ($newStatus === CommissionEarning::REJECTED) {
            if ($autoNote === '') {
                $commission = CommissionEarning::query()->find((int)$commissionId);
                $autoNote = $commission ? self::forRejectedCommission($commission) : self::forManualRejection();
            }

            self::setAuto($commissionId, $autoNote);

            return;
        }

        self::clearAuto($commissionId);
    }
}
