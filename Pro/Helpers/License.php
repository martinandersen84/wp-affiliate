<?php

namespace WPAffiliate\Pro\Helpers;

defined("ABSPATH") or exit;

use Cartrabbit\Request\Request;
use Cartrabbit\Request\Response;
use WPAffiliate\App\Helpers\Updater;

/**
 * Stub de licencia.
 *
 * El plugin original validaba la licencia contra un servidor remoto que ya no
 * se mantiene. WP Affiliate es GPL y no tiene funciones bajo licencia, asi que
 * esta clase se limita a responder "activa" y a delegar las actualizaciones en
 * el Updater de GitHub.
 *
 * Se conserva para que los endpoints que consumia el panel antiguo sigan
 * respondiendo mientras se completa la migracion a paginas PHP nativas.
 */
class License
{
    public static function init()
    {
        Updater::init();
    }

    public static function getLicenseKey()
    {
        return '';
    }

    public static function getLicenseStatus()
    {
        return 'active';
    }

    public static function isActive()
    {
        return true;
    }

    public static function validateLicense(Request $request)
    {
        return Response::success([
            'licence_key' => '',
            'status'      => 'active',
            'message'     => __('WP Affiliate no requiere licencia.', 'wp-affiliate'),
        ]);
    }

    public static function getLicenceDetails(Request $request)
    {
        return Response::success([
            'licence_key' => '',
            'status'      => 'active',
            'message'     => __('WP Affiliate no requiere licencia.', 'wp-affiliate'),
        ]);
    }
}
