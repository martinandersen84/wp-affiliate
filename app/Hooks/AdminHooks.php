<?php

namespace WPAffiliate\App\Hooks;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\PluginHelper;

class AdminHooks extends RegisterHooks
{
    public static function register()
    {
        static::registerCoreHooks('admin-hooks.php');

        if (PluginHelper::isPRO()) {
            static::registerProHooks('admin-hooks.php');
        }
    }

    public static function init() {}

    public static function head() {}

}
