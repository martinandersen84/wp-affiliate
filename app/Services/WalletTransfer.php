<?php

namespace WPAffiliate\App\Services;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\Core\Models\Payout;
use WPAffiliate\Core\Models\Transaction;

defined('ABSPATH') or exit;

/**
 * Pasa el saldo del afiliado a su wallet (plugin WP Simple Wallet) para que lo
 * pueda gastar en la tienda al momento.
 *
 * - Solo el saldo en la moneda base de la tienda (el wallet tiene una sola).
 * - Se registra como un pago con metodo «wallet» y se abona en el wallet en
 *   la misma transaccion de base de datos: o se hacen las dos cosas o ninguna.
 * - Si el afiliado no tenia el wallet activo, se activa; si la tienda permite
 *   saldo negativo por defecto, a el se le deja sin descubierto.
 */
class WalletTransfer
{
    const SOURCE = 'wp-affiliate';
    const TYPE = 'affiliate_payout';

    public static function init()
    {
        add_filter('wsw_transaction_type_label', [__CLASS__, 'typeLabel'], 10, 2);
    }

    public static function typeLabel($label, $type)
    {
        return $type === self::TYPE ? __('Recompensas (afiliados)', 'wp-affiliate') : $label;
    }

    /**
     * El plugin de wallet esta activo.
     */
    public static function walletInstalled()
    {
        return function_exists('wsw_credit') && function_exists('wsw_is_active');
    }

    /**
     * Ajuste del panel (activado por defecto).
     */
    public static function enabled()
    {
        return self::walletInstalled()
            && (bool)apply_filters('wpaff_wallet_transfer_enabled', Settings::get('account_settings.allow_wallet_transfer', true) !== false);
    }

    /**
     * Moneda del wallet: la moneda base de WooCommerce (sin el conmutador de divisas).
     */
    public static function currency()
    {
        return strtoupper((string)get_option('woocommerce_currency', 'EUR'));
    }

    /**
     * Importe que se puede pasar al wallet ahora mismo.
     */
    public static function availableAmount($affiliateId)
    {
        $balances = PayoutRequests::payableBalances($affiliateId);

        return (float)($balances[self::currency()] ?? 0);
    }

    /**
     * Hace la transferencia. Devuelve [ok, mensaje, importe].
     */
    public static function transfer($affiliate, $userId)
    {
        $userId = (int)$userId;

        if (!self::enabled() || !$userId) {
            return [false, __('Ahora mismo no se puede pasar el saldo al wallet.', 'wp-affiliate'), 0];
        }

        // Evita dos transferencias a la vez (doble clic, dos pestañas).
        $lock = 'wpaff_wallet_lock_' . (int)$affiliate->id;

        if (!add_option($lock, time(), '', 'no')) {
            if (time() - (int)get_option($lock) < 60) {
                return [false, __('Ya estamos procesando una transferencia. Espera unos segundos.', 'wp-affiliate'), 0];
            }

            update_option($lock, time(), false);
        }

        try {
            return self::run($affiliate, $userId);
        } finally {
            delete_option($lock);
        }
    }

    private static function run($affiliate, $userId)
    {
        $currency = self::currency();
        $amount = round(self::availableAmount($affiliate->id), 2);

        if ($amount <= 0) {
            return [false, __('No tienes saldo disponible para pasar al wallet.', 'wp-affiliate'), 0];
        }

        global $wpdb;

        $now = Functions::currentUTCTime();
        $payoutId = 0;
        $txId = 0;

        // Transaccion real (Database::beginTransaction no hace nada).
        $wpdb->query('START TRANSACTION');

        try {
            Payout::query()->create([
                'amount'         => $amount,
                'payment_source' => 'wallet',
                'affiliate_note' => __('Transferido a tu wallet', 'wp-affiliate'),
                'admin_note'     => __('Transferido por el afiliado desde su panel', 'wp-affiliate'),
                'currency'       => $currency,
                'paid_at'        => $now,
                'affiliate_id'   => (int)$affiliate->id,
                'status'         => 'success',
                'paid_by'        => $userId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);

            $payoutId = (int)Payout::query()->lastInsertedId();

            if ($payoutId <= 0) {
                throw new \RuntimeException('payout');
            }

            Transaction::query()->create([
                'affiliate_id'         => (int)$affiliate->id,
                'type'                 => Transaction::DEBIT,
                'currency'             => $currency,
                'amount'               => $amount,
                'system_note'          => "Wallet Payout #{$payoutId}",
                'transactionable_id'   => $payoutId,
                'transactionable_type' => 'payout',
                'created_at'           => $now,
            ]);

            self::prepareWallet($userId);

            $txId = wsw_credit($userId, $amount, sprintf(__('Saldo de Recompensas (pago #%d)', 'wp-affiliate'), $payoutId), [
                'type'       => self::TYPE,
                'source'     => self::SOURCE,
                'created_by' => $userId,
            ]);

            if (is_wp_error($txId) || (int)$txId <= 0) {
                throw new \RuntimeException(is_wp_error($txId) ? $txId->get_error_message() : 'wallet');
            }

            Payout::query()->update([
                'payout_details' => wp_json_encode(['wallet_transaction_id' => (int)$txId, 'user_id' => $userId]),
            ], ['id' => $payoutId]);

            $wpdb->query('COMMIT');
        } catch (\Throwable $e) {
            $wpdb->query('ROLLBACK');
            wp_cache_delete($userId, 'user_meta');

            // Por si las tablas no admiten transacciones.
            if ($payoutId > 0) {
                $wpdb->delete(Payout::getTableName(), ['id' => $payoutId]);
                $wpdb->delete(Transaction::getTableName(), ['transactionable_id' => $payoutId, 'transactionable_type' => 'payout']);
            }

            return [false, __('No se ha podido pasar el saldo al wallet. Vuelve a intentarlo o escríbenos.', 'wp-affiliate'), 0];
        }

        do_action('wpaff_wallet_transfer', $affiliate, $amount, $currency, $payoutId, (int)$txId);

        return [
            true,
            sprintf(__('%s añadidos a tu wallet. Ya puedes usarlos en tus compras.', 'wp-affiliate'), Functions::formatMoney($amount, $currency)),
            $amount,
        ];
    }

    /**
     * Activa el wallet si hacia falta, sin darle descubierto al afiliado.
     */
    private static function prepareWallet($userId)
    {
        if (wsw_is_active($userId)) {
            return;
        }

        wsw_set_active($userId, true);

        $overdraft = class_exists('WSW_User') ? \WSW_User::get_overdraft($userId) : null;

        if ($overdraft && !empty($overdraft['allow_negative']) && $overdraft['allow_source'] === 'default') {
            \WSW_User::set_overdraft($userId, 'no', '');
        }
    }

    /**
     * Enlace a la pestaña del wallet en Mi cuenta.
     */
    public static function walletUrl()
    {
        return function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('wallet') : '';
    }
}
