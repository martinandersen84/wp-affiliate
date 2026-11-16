<?php

namespace WPAffiliate\App;

defined('ABSPATH') or exit;

class App extends Container
{

    public static $app;

    public static function make()
    {
        if (!isset(self::$app)) {
            self::$app = new static();
        }

        return self::$app;
    }

    /* Bootstrap plugin
     */
    public function bootstrap()
    {
        Setup::init();
        add_action('plugins_loaded', function () {
            do_action('wpaff_before_init');
            Route::register();

            Admin\Menu::init();
            Front\Rewards::init();
            add_filter('woocommerce_get_shop_coupon_data', [Services\ReferralCodes::class, 'aliasCouponData'], 10, 3);
            add_filter('woocommerce_coupon_is_valid', [Services\ReferralCodes::class, 'preventDuplicateAffiliateCoupons'], 10, 2);

            static::registerShortCodes();
            do_action('wpaff_after_init');
        }, 1);
    }

    public static function registerShortCodes()
    {
        //register the shortcode classes
        $classes =  apply_filters('wpaff_get_shortcodes_classes', []);

        foreach ($classes as $class) {
            $class::register();
        }
    }
}
