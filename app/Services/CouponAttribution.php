<?php

namespace WPAffiliate\App\Services;

use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\CommissionTier;
use WPAffiliate\Core\Models\Program;
use WPAffiliate\Pro\Helpers\RulesHelper;

defined('ABSPATH') or exit;

/**
 * El codigo de un afiliado cuenta tambien en los productos sin descuento.
 *
 * WooCommerce rechaza un cupon si ningun producto del carrito tiene descuento.
 * Con el codigo de un afiliado eso le quitaria la venta aunque cobre comision
 * por esos productos. Aqui el codigo se acepta si el afiliado gana algo con
 * ellos, y a la hora de descontar se vuelven a dejar fuera.
 */
class CouponAttribution
{
    /**
     * Mientras se consulta la validez «de fabrica», sin este filtro.
     */
    private static $native = false;

    public static function init()
    {
        // Sin este filtro (WooCommerce 8.8) no se podria aceptar el codigo sin
        // descontar: se deja el comportamiento normal.
        if (!defined('WC_VERSION') || version_compare(WC_VERSION, '8.8', '<')) {
            return;
        }

        add_filter('woocommerce_coupon_is_valid_for_product', [__CLASS__, 'acceptProduct'], 20, 3);
        add_filter('woocommerce_coupon_get_items_to_apply', [__CLASS__, 'removeExcluded'], 20, 2);
        add_filter('woocommerce_coupon_message', [__CLASS__, 'message'], 20, 3);
    }

    public static function acceptProduct($valid, $product, $coupon)
    {
        if ($valid || self::$native || !$product instanceof \WC_Product || !self::handles($coupon)) {
            return $valid;
        }

        return self::earnsOn(ReferralCodes::affiliateIdForCoupon($coupon->get_code()), $product);
    }

    public static function removeExcluded($items, $coupon)
    {
        if (!self::handles($coupon)) {
            return $items;
        }

        return array_values(array_filter($items, function ($item) use ($coupon) {
            return self::hasDiscount($coupon, $item->product, $item->object);
        }));
    }

    /**
     * Si nada del carrito tiene descuento, se dice: si no, parece un fallo.
     */
    public static function message($message, $code, $coupon)
    {
        if ((int)$code !== \WC_Coupon::WC_COUPON_SUCCESS || !function_exists('WC') || !WC()->cart || !self::handles($coupon)) {
            return $message;
        }

        foreach (WC()->cart->get_cart() as $item) {
            if (self::hasDiscount($coupon, $item['data'], $item)) {
                return $message;
            }
        }

        return __('Código aplicado. Los productos de tu carrito no tienen descuento, pero tu compra cuenta para quien te lo ha dado.', 'wp-affiliate');
    }

    /**
     * Cupon de afiliado que se aplica por producto (no al total del carrito).
     */
    private static function handles($coupon)
    {
        return $coupon instanceof \WC_Coupon
            && $coupon->is_type(wc_get_product_coupon_types())
            && ReferralCodes::affiliateIdForCoupon($coupon->get_code()) > 0;
    }

    private static function hasDiscount($coupon, $product, $values)
    {
        self::$native = true;

        try {
            return (bool)$coupon->is_valid_for_product($product, $values);
        } finally {
            self::$native = false;
        }
    }

    private static function earnsOn($affiliateId, \WC_Product $product)
    {
        static $cache = [];

        $key = $affiliateId . ':' . $product->get_id();

        if (!isset($cache[$key])) {
            $cache[$key] = self::calculateEarnsOn($affiliateId, $product);
        }

        return $cache[$key];
    }

    private static function calculateEarnsOn($affiliateId, \WC_Product $product)
    {
        $affiliate = Affiliate::query()->find((int)$affiliateId);
        $program = $affiliate && $affiliate->status === 'approved' ? Program::query()->find((int)$affiliate->program_id) : null;

        if (!$program || !Program::isValid($program)) {
            return false;
        }

        $tier = CommissionTier::query()->where('program_id = %d', [(int)$program->id])->first();

        if (!$tier || $tier->rate_type === 'no_commission') {
            return false;
        }

        if ($tier->rate_type !== 'rule_based') {
            return true;
        }

        return (bool)RulesHelper::isProductIsValidForAffiliateLink(false, $product->get_id(), (int)$program->id, (int)$affiliate->id);
    }
}
