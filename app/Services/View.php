<?php

namespace WPAffiliate\App\Services;

defined('ABSPATH') or exit;

use WPAffiliate\App\App;
use WPAffiliate\App\Helpers\AssetHelper;

class View
{
    public static function instance()
    {
        return new static();
    }

    public static function render($path, $data = [])
    {
        return static::instance()->view($path, array_merge(['app' => App::make()], $data));
    }

    public function view($path, $data, $print = true)
    {
        $file = WPAFF_PLUGIN_PATH . 'resources/' . $path . '.php';
        return AssetHelper::renderTemplate($file, $data);
    }
}
