<?php

namespace WPAffiliate\App\Hooks;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\AssetHelper;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Helpers\WordpressHelper;
use WPAffiliate\App\Route;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\Affiliate;

defined('ABSPATH') or exit;

class AssetsActions
{
    public static function register()
    {
        static::enqueue();
    }

    /**
     * Enqueue scripts
     */
    public static function enqueue()
    {
        add_action('admin_enqueue_scripts', [__CLASS__, 'addAdminPluginAssets']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'addStoreFrontScripts']);
    }

    public static function addAdminPluginAssets($hook)
    {
        // El panel de administracion es PHP nativo; sus estilos se encolan
        // desde App\Admin\Menu::enqueue().
    }

    public static function addStoreFrontScripts()
    {
        $pluginSlug = WPAFF_PLUGIN_SLUG;
        $handle = "{$pluginSlug}-track-order-script";
        $variableName = Settings::get('affiliate_settings.url_options.url_variable');


        $request = Route::getRequestObject();

        $affiliate_variable_is_present = !empty($request->get($variableName));

        if ($affiliate_variable_is_present || is_checkout()) {
            $resourceUrl = AssetHelper::getResourceURL();
            $storeConfig = AssetsActions::getStoreConfigValues();

            wp_enqueue_script($handle, "{$resourceUrl}/scripts/track_wpaff_order.js", array('jquery'), WPAFF_VERSION, true);
            wp_localize_script($handle, 'wpaff_relay_store', $storeConfig);
        }
    }

    public static function getStoreConfigValues()
    {
        return [
            'home_url' => get_home_url(),
            'admin_url' => admin_url(),
            'ajax_url' => admin_url('admin-ajax.php'),
            'enable_spam_verification' => apply_filters('wpaff_enable_spam_verification_services', true),
            'recaptcha_site_key' => Settings::get('affiliate_settings.recaptcha.site_key'),
            'affiliate_url_variable' => Settings::get('affiliate_settings.url_options.url_variable'),
            'cookie_duration' => Settings::get('general_settings.cookie_duration'),
            'cookie_host_name' => apply_filters('wpaff_get_host_name_for_cookie', null),
            'nonces' => [
                'wpaff_state_list_nonce' => WordpressHelper::createNonce('wpaff_state_list_nonce'),
            ]
        ];
    }
}
