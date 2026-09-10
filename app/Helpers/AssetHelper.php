<?php

namespace WPAffiliate\App\Helpers;

defined('ABSPATH') or exit;

class AssetHelper
{

    /**
     * Render template file
     *
     * @param string $file
     * @param array $data
     * @return false|string
     */
    public static function renderTemplate($file, $data = [])
    {
        if (file_exists($file)) {
            ob_start();
            extract($data);
            include $file;
            return ob_get_clean();
        }
        return false;
    }

    public static function getResourceURL()
    {

        return WPAFF_PLUGIN_URL . 'resources';
    }

}

