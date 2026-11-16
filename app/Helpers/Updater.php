<?php

namespace WPAffiliate\App\Helpers;

defined("ABSPATH") or exit;

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

/**
 * Actualizaciones automaticas desde el repositorio de GitHub.
 *
 * Sustituye al sistema de licencias del plugin original, que consultaba
 * un servidor remoto que ya no se mantiene.
 */
class Updater
{
    /**
     * Repositorio del que se descargan las actualizaciones.
     */
    const REPOSITORY = 'https://github.com/martinandersen84/wp-affiliate/';

    /**
     * Rama estable.
     */
    const BRANCH = 'main';

    /**
     * @var \YahnisElsts\PluginUpdateChecker\v5p5\Vcs\PluginUpdateChecker|null
     */
    private static $checker = null;

    public static function init()
    {
        if (!is_admin()) {
            return;
        }

        if (!class_exists(PucFactory::class)) {
            return;
        }

        if (self::$checker !== null) {
            return;
        }

        self::$checker = PucFactory::buildUpdateChecker(
            self::REPOSITORY,
            WPAFF_PLUGIN_FILE,
            WPAFF_PLUGIN_SLUG
        );

        $api = self::$checker->getVcsApi();

        if ($api) {
            // Las releases publicadas en GitHub mandan sobre los commits de la rama.
            $api->enableReleaseAssets();
        }

        self::$checker->setBranch(self::BRANCH);

        $token = self::getToken();

        if (!empty($token)) {
            self::$checker->setAuthentication($token);
        }
    }

    /**
     * Token de GitHub, solo necesario si el repositorio es privado.
     *
     * Se puede definir en wp-config.php:
     *   define('WPAFF_GITHUB_TOKEN', 'ghp_xxx');
     */
    public static function getToken()
    {
        if (defined('WPAFF_GITHUB_TOKEN') && WPAFF_GITHUB_TOKEN) {
            return WPAFF_GITHUB_TOKEN;
        }

        return get_option('wpaff_github_token', '');
    }

    /**
     * El token esta fijado en wp-config.php y no se puede editar desde el panel.
     */
    public static function tokenIsConstant()
    {
        return defined('WPAFF_GITHUB_TOKEN') && WPAFF_GITHUB_TOKEN;
    }

    /**
     * Version enmascarada del token, para mostrarla sin exponerla.
     */
    public static function maskedToken()
    {
        $token = self::getToken();

        if (empty($token)) {
            return '';
        }

        $length = strlen($token);

        if ($length <= 8) {
            return str_repeat('*', $length);
        }

        return substr($token, 0, 4) . str_repeat('*', $length - 8) . substr($token, -4);
    }

    /**
     * Fuerza una comprobacion inmediata de actualizaciones.
     */
    public static function checkNow()
    {
        if (self::$checker === null) {
            self::init();
        }

        if (self::$checker === null) {
            return false;
        }

        return self::$checker->checkForUpdates();
    }
}
