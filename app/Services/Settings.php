<?php

namespace WPAffiliate\App\Services;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;

class Settings
{
    private static $settings = [];

    public static function get($key, $default = null)
    {
        if (empty(static::$settings)) {
            static::$settings = static::fetchSettings();
        }

        return Functions::dataGet(static::$settings, $key, $default);
    }

    public static function getDefaultSettingsData($key = null)
    {
        $data = require WPAFF_PLUGIN_PATH . "app/config/settings.php";

        if (isset($data[$key])) {
            return $data[$key];
        }

        return $data;
    }

    public static function fetchSettings()
    {

        $settings = [];

        $wpaff_settings = get_option('wpaff_plugin_settings', get_option('wpaff_plugin_settings', '[]'));

        $wpaff_settings = Functions::jsonDecode($wpaff_settings);

        $default_settings = static::getDefaultSettingsData();

        $settings['general_settings'] = isset($wpaff_settings['general_settings']) ? $wpaff_settings['general_settings'] : $default_settings['general_settings'];
        $settings['affiliate_settings'] = isset($wpaff_settings['affiliate_settings']) ? $wpaff_settings['affiliate_settings'] : $default_settings['affiliate_settings'];
        $settings['email_settings'] = isset($wpaff_settings['email_settings']) ? $wpaff_settings['email_settings'] : $default_settings['email_settings'];
        $settings['payment_settings'] = isset($wpaff_settings['payment_settings']) ? $wpaff_settings['payment_settings'] : $default_settings['payment_settings'];

        // Panel del cliente (Mi cuenta): nombre, dirección, código personalizado
        // y cobro en el wallet. Sin esto se ignoraban y valían siempre los
        // valores por defecto de cada Settings::get().
        $settings['account_settings'] = isset($wpaff_settings['account_settings']) && is_array($wpaff_settings['account_settings']) ? $wpaff_settings['account_settings'] : [];

        $settings = apply_filters('wpaff_get_settings', $settings);

        return $settings;
    }

    public static function getAffiliateReferralURLVariable()
    {
        return static::get('affiliate_settings.url_options.url_variable');
    }
}
