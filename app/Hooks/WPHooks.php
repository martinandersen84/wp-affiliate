<?php

namespace WPAffiliate\App\Hooks;

defined('ABSPATH') or exit;

class WPHooks extends RegisterHooks
{
    public static function register()
    {
        static::registerCoreHooks('wp-hooks.php');

        if (wpaff_app()->get('is_pro_plugin')) {
            static::registerProHooks('wp-hooks.php');
        }
    }
}

