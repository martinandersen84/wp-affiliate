<?php

namespace WPAffiliate\App;

defined("ABSPATH") or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Hooks\AdminHooks;
use WPAffiliate\App\Hooks\AssetsActions;
use WPAffiliate\App\Hooks\CustomHooks;
use WPAffiliate\App\Hooks\WooCommerceHooks;
use WPAffiliate\App\Hooks\WPHooks;
use Cartrabbit\Request\Request;
use Cartrabbit\Request\Response;
use WPAffiliate\App\Hooks\ConditionalHooks;
use WPAffiliate\App\Services\CustomRules;

class Route
{
    //declare the below constants with unique reference for your plugin
    const AJAX_NAME = 'wpaff_affiliate';
    const AJAX_NO_PRIV_NAME = 'guest_apis';

    public static function register()
    {
        add_action('wp_ajax_nopriv_' . static::AJAX_NO_PRIV_NAME, [__CLASS__, 'handleGuestRequests']);
        add_action('wp_ajax_' . static::AJAX_NAME, [__CLASS__, 'handleAuthRequests']);

        AdminHooks::register();
        AssetsActions::register();
        WooCommerceHooks::register();
        CustomHooks::register();
        WPHooks::register();
        ConditionalHooks::register();
    }

    public static function getRequestObject()
    {
        return Request::make()->setCustomRuleInstance(new CustomRules());
    }

    public static function handleAuthRequests()
    {
        $request = static::getRequestObject();

        $method = $request->get('method');

        // Con sesion solo quedan las mismas rutas que sin ella (registro,
        // visitas, provincias). La API del antiguo panel Vue de WPRelay
        // (auth-api.php de Core y Pro) se ha quitado: el panel es PHP nativo y
        // ni el panel ni el front la usaban.
        $handlers = require(PluginHelper::pluginRoutePath() . '/guest-api.php');

        if (wpaff_app()->get('is_pro_plugin')) {
            $handlers = array_merge($handlers, require(PluginHelper::pluginRoutePath(true) . '/guest-api.php'));
        }

        if (!isset($handlers[$method])) {
            Response::error(['message' => __('Method not exists', 'wp-affiliate')]);
        }

        $targetAction = $handlers[$method];

        return static::handleRequest($targetAction, $request);
    }

    public static function handleGuestRequests()
    {
        $request = static::getRequestObject();

        $method = $request->get('method');

        //loading guest routes
        $handlers = require(PluginHelper::pluginRoutePath() . '/guest-api.php');

        if (wpaff_app()->get('is_pro_plugin')) {
            $handlers = array_merge($handlers, require(PluginHelper::pluginRoutePath(true) . '/guest-api.php'));
        }

        if (!isset($handlers[$method])) {
            wp_send_json_error(['message' => 'Method not exists'], 404);
        }

        $targetAction = $handlers[$method];

        return static::handleRequest($targetAction, $request);
    }


    public static function handleRequest($targetAction, $request)
    {
        $target = $targetAction['callable'];

        $class = $target[0];

        $targetMethod = $target[1];

        $controller = new $class();

        $response = $controller->{$targetMethod}($request);

        return wp_send_json_success($response);
    }
}
