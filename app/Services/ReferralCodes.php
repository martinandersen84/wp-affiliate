<?php

namespace WPAffiliate\App\Services;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\AffiliateCoupon;

defined('ABSPATH') or exit;

/**
 * Codigos de afiliado: el codigo de referido (el del enlace) y el cupon de
 * descuento van siempre a la par, como en el plugin original.
 *
 * Cada afiliado tiene un unico codigo activo. Al cambiarlo, el anterior (y el
 * enlace con el anterior) deja de funcionar, para que nadie pueda ir
 * acumulando codigos. Los pedidos ya hechos se le siguen atribuyendo porque
 * llevan guardado el id del afiliado.
 */
class ReferralCodes
{
    const MIN_LENGTH = 4;
    const MAX_LENGTH = 20;

    /**
     * Horas minimas entre dos cambios de codigo del mismo afiliado.
     */
    const COOLDOWN_HOURS = 24;

    public static function normalize($code)
    {
        $code = function_exists('wc_format_coupon_code') ? wc_format_coupon_code((string)$code) : trim((string)$code);

        return function_exists('wc_strtolower') ? wc_strtolower($code) : strtolower($code);
    }

    /**
     * Afiliado por codigo de referido o por codigo de cupon.
     */
    public static function findAffiliate($code)
    {
        $code = self::normalize($code);

        if ($code === '') {
            return null;
        }

        $affiliate = Affiliate::query()->where('referral_code = %s', [$code])->first();

        if ($affiliate) {
            return $affiliate;
        }

        $affiliateId = self::affiliateIdForCoupon($code);

        return $affiliateId ? (Affiliate::query()->find($affiliateId) ?: null) : null;
    }

    /**
     * Afiliado del primer cupon de afiliado aplicado en el pedido.
     */
    public static function affiliateFromCoupons(array $codes)
    {
        foreach ($codes as $code) {
            $affiliateId = self::affiliateIdForCoupon($code);

            if ($affiliateId) {
                $affiliate = Affiliate::query()->find($affiliateId);

                if ($affiliate) {
                    return $affiliate;
                }
            }
        }

        return null;
    }

    /**
     * Id del afiliado dueño de un codigo de cupon, o 0.
     */
    public static function affiliateIdForCoupon($code)
    {
        static $cache = [];

        $code = self::normalize($code);

        if ($code === '') {
            return 0;
        }

        if (!array_key_exists($code, $cache)) {
            $coupon = AffiliateCoupon::query()
                ->where('coupon = %s', [$code])
                ->where('deleted_at IS NULL')
                ->first();

            $cache[$code] = $coupon ? (int)$coupon->affiliate_id : 0;
        }

        return $cache[$code];
    }

    /**
     * Comprueba si un codigo nuevo es valido para este afiliado.
     *
     * @return string|true Mensaje de error, o true si es valido.
     */
    public static function validate($code, $affiliateId)
    {
        if ($code === '') {
            return __('Escribe el código que quieres usar.', 'wp-affiliate');
        }

        if (!preg_match('/^[a-z0-9][a-z0-9\-]*[a-z0-9]$/', $code)) {
            return __('Usa solo letras sin tilde, números y guiones (sin espacios).', 'wp-affiliate');
        }

        $length = strlen($code);

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            return sprintf(__('El código debe tener entre %1$d y %2$d caracteres.', 'wp-affiliate'), self::MIN_LENGTH, self::MAX_LENGTH);
        }

        $reserved = apply_filters('wpaff_reserved_codes', ['admin', 'test', 'prueba', 'gratis', 'free', 'descuento', 'discount']);

        if (in_array($code, $reserved, true)) {
            return __('Ese código no está disponible. Prueba con otro.', 'wp-affiliate');
        }

        $owner = Affiliate::query()->where('referral_code = %s', [$code])->first();

        // Tampoco uno que otro afiliado ya retiro: sus enlaces antiguos siguen
        // circulando y atribuirian las ventas a quien lo reutilizara.
        if (($owner && (int)$owner->id !== (int)$affiliateId) || self::retiredByOther($code, $affiliateId)) {
            return __('Ese código ya lo usa otra persona. Prueba con otro.', 'wp-affiliate');
        }

        $current = self::primaryCoupon($affiliateId);
        $couponId = function_exists('wc_get_coupon_id_by_code') ? (int)wc_get_coupon_id_by_code($code) : 0;

        if ($couponId && (!$current || $couponId !== (int)$current->woo_coupon_id)) {
            return __('Ese código ya existe en la tienda. Prueba con otro.', 'wp-affiliate');
        }

        return true;
    }

    /**
     * El codigo esta en previous_codes de otro afiliado.
     */
    private static function retiredByOther($code, $affiliateId)
    {
        global $wpdb;

        $table = Affiliate::getTableName();

        // Filtro grueso en SQL y comprobacion exacta al decodificar el JSON.
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nombre de tabla interno
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, meta_data FROM `{$table}` WHERE id <> %d AND meta_data LIKE %s",
            (int)$affiliateId,
            '%' . $wpdb->esc_like('"' . $code . '"') . '%'
        ));

        foreach ((array)$rows as $row) {
            $meta = Functions::jsonDecode($row->meta_data);
            $previous = is_array($meta) && isset($meta['previous_codes']) ? (array)$meta['previous_codes'] : [];

            if (in_array($code, array_map([__CLASS__, 'normalize'], $previous), true)) {
                return true;
            }
        }

        return false;
    }

    public static function primaryCoupon($affiliateId)
    {
        $coupon = AffiliateCoupon::query()
            ->where('affiliate_id = %d', [(int)$affiliateId])
            ->where('deleted_at IS NULL')
            ->orderBy('is_primary', 'DESC')
            ->orderBy('id', 'ASC')
            ->first();

        return $coupon ?: null;
    }

    /**
     * Horas que faltan para poder volver a cambiar el codigo (0 si ya se puede).
     */
    public static function hoursUntilNextChange($affiliate)
    {
        $meta = Functions::jsonDecode($affiliate->meta_data ?? '');
        $last = is_array($meta) ? (int)($meta['code_changed_at'] ?? 0) : 0;
        $cooldown = (int)apply_filters('wpaff_code_change_cooldown_hours', self::COOLDOWN_HOURS);

        if (!$last || $cooldown <= 0) {
            return 0;
        }

        $remaining = ($last + $cooldown * HOUR_IN_SECONDS) - time();

        return $remaining > 0 ? (int)ceil($remaining / HOUR_IN_SECONDS) : 0;
    }

    /**
     * Cambia el codigo del afiliado (cupon + enlace). El anterior deja de funcionar.
     *
     * @return array{0: bool, 1: string}
     */
    public static function change($affiliate, $rawCode)
    {
        $code = self::normalize($rawCode);
        $old = self::normalize($affiliate->referral_code);

        if ($code === $old) {
            return [false, __('Ese ya es tu código.', 'wp-affiliate')];
        }

        $valid = self::validate($code, $affiliate->id);

        if ($valid !== true) {
            return [false, $valid];
        }

        $hours = self::hoursUntilNextChange($affiliate);

        if ($hours > 0) {
            return [false, sprintf(_n('Podrás volver a cambiar tu código dentro de %d hora.', 'Podrás volver a cambiar tu código dentro de %d horas.', $hours, 'wp-affiliate'), $hours)];
        }

        $affiliateCoupon = self::primaryCoupon($affiliate->id);
        $oldCouponCode = $affiliateCoupon ? self::normalize($affiliateCoupon->coupon) : '';

        if ($affiliateCoupon) {
            $coupon = new \WC_Coupon((int)$affiliateCoupon->woo_coupon_id);

            if (!$coupon->get_id()) {
                return [false, __('No hemos encontrado tu cupón. Escríbenos y lo revisamos.', 'wp-affiliate')];
            }

            $coupon->set_code($code);
            $coupon->save();

            AffiliateCoupon::query()->update(
                AffiliateCoupon::getCouponData($coupon) + ['updated_at' => Functions::currentUTCTime()],
                ['id' => (int)$affiliateCoupon->id]
            );
        }

        // Historial solo informativo: los codigos antiguos ya no se aceptan.
        $meta = Functions::jsonDecode($affiliate->meta_data ?? '');
        $meta = is_array($meta) ? $meta : [];
        $meta['code_changed_at'] = time();
        $meta['previous_codes'] = array_values(array_unique(array_filter(array_merge(
            (array)($meta['previous_codes'] ?? []),
            [$old, $oldCouponCode]
        ))));

        Affiliate::query()->update([
            'referral_code' => $code,
            'meta_data'     => wp_json_encode($meta),
        ], ['id' => (int)$affiliate->id]);

        do_action('wpaff_affiliate_code_changed', (int)$affiliate->id, $code, $old);

        return [true, sprintf(__('Listo: tu código ahora es %s. El anterior ya no funciona.', 'wp-affiliate'), strtoupper($code))];
    }
}
