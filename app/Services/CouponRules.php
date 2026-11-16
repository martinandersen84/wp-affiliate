<?php

namespace WPAffiliate\App\Services;

defined('ABSPATH') or exit;

/**
 * El codigo de afiliado no se combina con ningun otro descuento:
 *
 * - Ni con otros cupones: si se aplica el codigo de afiliado se quitan los
 *   demas, y con el codigo de afiliado puesto no se admite ningun otro.
 * - Ni con otro codigo de afiliado: solo uno por pedido.
 * - Ni con el descuento por productos registrados (plugin WP Product Serials),
 *   que se desactiva mientras haya un codigo de afiliado en el carrito.
 * - Ni con las reglas de Discount Rules (Flycart): ofertas, volumen, grupos
 *   de clientes... no se aplican mientras haya un codigo de afiliado.
 *
 * Se puede desactivar en Ajustes («Código de afiliado exclusivo»).
 */
class CouponRules
{
    public static function init()
    {
        if (!self::enabled()) {
            return;
        }

        add_filter('woocommerce_coupon_is_valid', [__CLASS__, 'validate'], 10, 2);
        add_filter('woocommerce_apply_with_individual_use_coupon', [__CLASS__, 'allowOverIndividualUse'], 10, 2);
        add_action('woocommerce_applied_coupon', [__CLASS__, 'removeOtherCoupons'], 5);

        // Descuento por productos registrados (WP Product Serials).
        add_filter('ial_loyalty_exclude_product', [__CLASS__, 'excludeLoyalty'], 10, 1);

        // Reglas de Discount Rules (Flycart): el filtro de producto de cada regla
        // deja de pasar mientras haya un codigo de afiliado en el carrito.
        add_filter('advanced_woo_discount_rules_filter_passed', [__CLASS__, 'excludeDiscountRules'], 99, 1);
    }

    public static function enabled()
    {
        return (bool)apply_filters('wpaff_exclusive_affiliate_coupon', Settings::get('affiliate_settings.general.exclusive_coupon', true) !== false);
    }

    public static function isAffiliateCoupon($code)
    {
        return ReferralCodes::affiliateIdForCoupon($code) > 0;
    }

    private static function appliedCoupons()
    {
        if (!function_exists('WC') || !WC()->cart) {
            return [];
        }

        return array_map([ReferralCodes::class, 'normalize'], (array)WC()->cart->get_applied_coupons());
    }

    public static function cartAffiliateCoupon()
    {
        foreach (self::appliedCoupons() as $code) {
            if (self::isAffiliateCoupon($code)) {
                return $code;
            }
        }

        return '';
    }

    /**
     * Validacion de cada cupon (al aplicarlo y en cada recalculo del carrito).
     *
     * @throws \Exception Mensaje que WooCommerce muestra al cliente.
     */
    public static function validate($valid, $coupon)
    {
        if (!$valid) {
            return $valid;
        }

        $code = ReferralCodes::normalize($coupon->get_code());
        $applied = self::appliedCoupons();
        $position = array_search($code, $applied, true);
        // Al aplicar un cupon nuevo aun no esta en la lista: cuentan todos los
        // aplicados. En los recalculos solo cuentan los que van antes que el.
        $previous = $position === false ? $applied : array_slice($applied, 0, $position);
        $isAffiliate = self::isAffiliateCoupon($code);

        foreach ($applied as $other) {
            if ($other === $code) {
                continue;
            }

            $otherIsAffiliate = self::isAffiliateCoupon($other);

            // Un cupon normal con un codigo de afiliado ya puesto: no.
            if (!$isAffiliate && $otherIsAffiliate) {
                throw new \Exception(sprintf(
                    __('El código %s no se puede combinar con otros descuentos.', 'wp-affiliate'),
                    strtoupper($other)
                ), 100);
            }

            // Dos codigos de afiliado: se queda el primero.
            if ($isAffiliate && $otherIsAffiliate && in_array($other, $previous, true)) {
                throw new \Exception(__('Solo se puede usar un código de afiliado por pedido.', 'wp-affiliate'), 100);
            }
        }

        return $valid;
    }

    /**
     * Un cupon de uso individual no impide poner el codigo de afiliado: lo
     * sustituye (ver removeOtherCoupons).
     */
    public static function allowOverIndividualUse($allow, $theCoupon)
    {
        if ($theCoupon instanceof \WC_Coupon && self::isAffiliateCoupon($theCoupon->get_code())) {
            return true;
        }

        return $allow;
    }

    /**
     * Al poner el codigo de afiliado se retiran los demas cupones.
     */
    public static function removeOtherCoupons($appliedCode)
    {
        $appliedCode = ReferralCodes::normalize($appliedCode);

        if (!self::isAffiliateCoupon($appliedCode) || !function_exists('WC') || !WC()->cart) {
            return;
        }

        $removed = [];

        foreach (self::appliedCoupons() as $code) {
            if ($code !== $appliedCode && !self::isAffiliateCoupon($code)) {
                WC()->cart->remove_coupon($code);
                $removed[] = strtoupper($code);
            }
        }

        if ($removed && function_exists('wc_add_notice')) {
            wc_add_notice(sprintf(
                _n(
                    'Hemos quitado el cupón %1$s: el código %2$s no se combina con otros descuentos.',
                    'Hemos quitado los cupones %1$s: el código %2$s no se combina con otros descuentos.',
                    count($removed),
                    'wp-affiliate'
                ),
                implode(', ', $removed),
                strtoupper($appliedCode)
            ), 'notice');
        }
    }

    public static function excludeDiscountRules($passed)
    {
        if (!$passed) {
            return $passed;
        }

        return self::cartAffiliateCoupon() === '' ? $passed : false;
    }

    /**
     * Con un codigo de afiliado en el carrito no se aplica el descuento por
     * productos registrados (y su arbitraje no puede quitar el codigo).
     */
    public static function excludeLoyalty($exclude)
    {
        return $exclude || self::cartAffiliateCoupon() !== '';
    }
}
