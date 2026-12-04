<?php

namespace WPAffiliate\App\Services;

use WPAffiliate\App\Front\RewardsData;
use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;

defined('ABSPATH') or exit;

/**
 * Solicitudes de pago desde el panel del afiliado.
 *
 * El afiliado pulsa «Solicitar pago» y se envia un email a la tienda (email
 * de WooCommerce «Solicitud de pago de afiliado», configurable en
 * WooCommerce > Ajustes > Emails). Se guarda la fecha en meta_data del
 * afiliado para no repetir la solicitud: se puede volver a pedir tras un
 * pago o pasado el plazo de espera.
 */
class PayoutRequests
{
    const COOLDOWN_HOURS = 72;

    /**
     * Saldos a cobrar (> 0) por moneda.
     *
     * @return array moneda => importe
     */
    public static function payableBalances($affiliateId)
    {
        $out = [];

        foreach (RewardsData::summary($affiliateId) as $currency => $row) {
            if ((float)$row['balance'] > 0.004) {
                $out[$currency] = round((float)$row['balance'], 2);
            }
        }

        return $out;
    }

    /**
     * Fecha (timestamp) de la ultima solicitud aun abierta, o 0.
     * Una solicitud se cierra al registrarse un pago posterior o al pasar el plazo.
     */
    public static function openRequestAt($affiliate)
    {
        $meta = Functions::jsonDecode($affiliate->meta_data ?? '');
        $at = is_array($meta) ? (int)($meta['payout_requested_at'] ?? 0) : 0;

        if (!$at) {
            return 0;
        }

        $cooldown = (int)apply_filters('wpaff_payout_request_cooldown_hours', self::COOLDOWN_HOURS);

        if ($cooldown > 0 && time() - $at >= $cooldown * HOUR_IN_SECONDS) {
            return 0;
        }

        if (self::lastPayoutAt($affiliate->id) >= $at) {
            return 0;
        }

        return $at;
    }

    /**
     * Envia la solicitud. Devuelve [ok, mensaje].
     */
    public static function request($affiliate)
    {
        // El mismo bloqueo que «Pasar a mi wallet»: una cosa u otra, no las dos
        // a la vez sobre el mismo saldo.
        if (!WalletTransfer::lock($affiliate->id)) {
            return [false, __('Estamos procesando otra operación con tu saldo. Vuelve a intentarlo en unos segundos.', 'wp-affiliate')];
        }

        try {
            $fresh = Affiliate::query()->find((int)$affiliate->id);

            return self::send($fresh ?: $affiliate);
        } finally {
            WalletTransfer::unlock($affiliate->id);
        }
    }

    private static function send($affiliate)
    {
        $balances = self::payableBalances($affiliate->id);

        if (empty($balances)) {
            return [false, __('Ahora mismo no tienes saldo pendiente de cobro.', 'wp-affiliate')];
        }

        if (self::openRequestAt($affiliate)) {
            return [false, __('Ya hemos recibido tu solicitud. Te avisaremos cuando hagamos el pago.', 'wp-affiliate')];
        }

        $member = Member::query()->find($affiliate->member_id);

        if (!$member) {
            return [false, __('No se ha podido enviar la solicitud. Vuelve a intentarlo.', 'wp-affiliate')];
        }

        $mailer = function_exists('WC') ? WC()->mailer() : null;
        $emails = $mailer ? $mailer->get_emails() : [];
        $email = $emails['PayoutRequestEmail'] ?? null;

        if (!$email || !$email->is_enabled() || !$email->get_recipient()) {
            return [false, __('No se ha podido enviar la solicitud. Escríbenos y lo revisamos.', 'wp-affiliate')];
        }

        $sent = $email->trigger([
            'affiliate' => $affiliate,
            'member'    => $member,
            'balances'  => $balances,
        ]);

        if (!$sent) {
            return [false, __('No se ha podido enviar la solicitud. Vuelve a intentarlo más tarde.', 'wp-affiliate')];
        }

        $meta = Functions::jsonDecode($affiliate->meta_data ?? '');
        $meta = is_array($meta) ? $meta : [];
        $meta['payout_requested_at'] = time();

        Affiliate::query()->update(['meta_data' => wp_json_encode($meta)], ['id' => (int)$affiliate->id]);

        do_action('wpaff_payout_requested', $affiliate, $balances);

        return [true, __('Solicitud enviada. Te avisaremos por email cuando hagamos el pago.', 'wp-affiliate')];
    }

    /**
     * Timestamp del ultimo pago registrado al afiliado.
     */
    private static function lastPayoutAt($affiliateId)
    {
        global $wpdb;

        $table = \WPAffiliate\Core\Models\Payout::getTableName();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nombre de tabla interno
        $last = $wpdb->get_var($wpdb->prepare("SELECT MAX(paid_at) FROM `{$table}` WHERE affiliate_id = %d AND deleted_at IS NULL", (int)$affiliateId));

        return $last ? (int)strtotime($last . ' UTC') : 0;
    }
}
