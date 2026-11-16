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
 * Cuando un afiliado cambia su codigo, el antiguo se guarda como alias: los
 * enlaces que ya hubiera compartido siguen funcionando y los pedidos hechos
 * con el codigo antiguo se le siguen atribuyendo.
 */
class ReferralCodes
{
    const ALIASES_OPTION = 'wpaff_code_aliases';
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
     * Afiliado por codigo de referido, codigo de cupon o codigo antiguo.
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

        $coupon = AffiliateCoupon::query()
            ->where('coupon = %s', [$code])
            ->where('deleted_at IS NULL')
            ->first();

        if ($coupon) {
            return Affiliate::query()->find((int)$coupon->affiliate_id) ?: null;
        }

        $aliases = self::aliases();

        if (isset($aliases[$code])) {
            return Affiliate::query()->find((int)$aliases[$code]) ?: null;
        }

        return null;
    }

    /**
     * Afiliado del primer cupon de afiliado aplicado en el pedido (incluidos
     * los codigos antiguos de un afiliado que lo haya cambiado).
     */
    public static function affiliateFromCoupons(array $codes)
    {
        foreach ($codes as $code) {
            $code = self::normalize($code);

            if ($code === '') {
                continue;
            }

            $coupon = AffiliateCoupon::query()
                ->where('coupon = %s', [$code])
                ->where('deleted_at IS NULL')
                ->first();

            if ($coupon) {
                $affiliate = Affiliate::query()->find((int)$coupon->affiliate_id);

                if ($affiliate) {
                    return $affiliate;
                }
            }

            $aliases = self::aliases();

            if (isset($aliases[$code])) {
                $affiliate = Affiliate::query()->find((int)$aliases[$code]);

                if ($affiliate) {
                    return $affiliate;
                }
            }
        }

        return null;
    }

    /**
     * Un codigo antiguo escrito a mano en el carrito sigue funcionando: se
     * sirve como cupon virtual con las condiciones del cupon actual.
     */
    public static function aliasCouponData($data, $code, $coupon = null)
    {
        if ($data !== false || !is_string($code) || $code === '') {
            return $data;
        }

        $code = self::normalize($code);
        $aliases = self::aliases();

        if (!isset($aliases[$code])) {
            return $data;
        }

        // Si alguien ha creado despues un cupon real con ese codigo, manda el real.
        remove_filter('woocommerce_get_shop_coupon_data', [__CLASS__, 'aliasCouponData'], 10);
        $realId = function_exists('wc_get_coupon_id_by_code') ? wc_get_coupon_id_by_code($code) : 0;
        add_filter('woocommerce_get_shop_coupon_data', [__CLASS__, 'aliasCouponData'], 10, 3);

        if ($realId) {
            return $data;
        }

        $primary = self::primaryCoupon((int)$aliases[$code]);

        if (!$primary) {
            return $data;
        }

        remove_filter('woocommerce_get_shop_coupon_data', [__CLASS__, 'aliasCouponData'], 10);
        $current = new \WC_Coupon((int)$primary->woo_coupon_id);
        add_filter('woocommerce_get_shop_coupon_data', [__CLASS__, 'aliasCouponData'], 10, 3);

        if (!$current->get_id() || $current->get_status() !== 'publish') {
            return $data;
        }

        $props = $current->get_data();

        foreach (['id', 'code', 'status', 'date_created', 'date_modified', 'usage_count', 'used_by', 'meta_data'] as $key) {
            unset($props[$key]);
        }

        return $props;
    }

    /**
     * Id del afiliado dueño de un codigo de cupon (actual o antiguo), o 0.
     */
    public static function affiliateIdForCoupon($code)
    {
        $code = self::normalize($code);

        if ($code === '') {
            return 0;
        }

        $coupon = AffiliateCoupon::query()
            ->where('coupon = %s', [$code])
            ->where('deleted_at IS NULL')
            ->first();

        if ($coupon) {
            return (int)$coupon->affiliate_id;
        }

        $aliases = self::aliases();

        return isset($aliases[$code]) ? (int)$aliases[$code] : 0;
    }

    /**
     * Impide acumular dos codigos del mismo afiliado (p. ej. el antiguo y el
     * nuevo). Se conserva el que se aplico primero.
     */
    public static function preventDuplicateAffiliateCoupons($valid, $coupon)
    {
        if (!$valid || !function_exists('WC') || !WC()->cart) {
            return $valid;
        }

        $code = self::normalize($coupon->get_code());
        $owner = self::affiliateIdForCoupon($code);

        if (!$owner) {
            return $valid;
        }

        $applied = array_map([__CLASS__, 'normalize'], (array)WC()->cart->get_applied_coupons());
        $position = array_search($code, $applied, true);
        $previous = $position === false ? $applied : array_slice($applied, 0, $position);

        foreach ($previous as $other) {
            if ($other !== $code && self::affiliateIdForCoupon($other) === $owner) {
                throw new \Exception(__('Ya tienes aplicado un código de descuento de esta misma persona.', 'wp-affiliate'), 100);
            }
        }

        return $valid;
    }

    public static function aliases()
    {
        $aliases = get_option(self::ALIASES_OPTION, []);

        return is_array($aliases) ? $aliases : [];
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

        if ($owner && (int)$owner->id !== (int)$affiliateId) {
            return __('Ese código ya lo usa otra persona. Prueba con otro.', 'wp-affiliate');
        }

        $aliases = self::aliases();

        if (isset($aliases[$code]) && (int)$aliases[$code] !== (int)$affiliateId) {
            return __('Ese código ya lo usa otra persona. Prueba con otro.', 'wp-affiliate');
        }

        $current = self::primaryCoupon($affiliateId);
        $couponId = function_exists('wc_get_coupon_id_by_code') ? (int)wc_get_coupon_id_by_code($code) : 0;

        if ($couponId && (!$current || $couponId !== (int)$current->woo_coupon_id)) {
            return __('Ese código ya existe en la tienda. Prueba con otro.', 'wp-affiliate');
        }

        return true;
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
     * Cambia el codigo del afiliado (cupon + enlace).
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

        // Los codigos antiguos siguen apuntando a este afiliado.
        $aliases = self::aliases();

        foreach ([$old, $oldCouponCode] as $previous) {
            if ($previous !== '' && $previous !== $code) {
                $aliases[$previous] = (int)$affiliate->id;
            }
        }

        unset($aliases[$code]);
        update_option(self::ALIASES_OPTION, $aliases, false);

        do_action('wpaff_affiliate_code_changed', (int)$affiliate->id, $code, $old);

        return [true, sprintf(__('Listo: tu código ahora es %s.', 'wp-affiliate'), strtoupper($code))];
    }
}
