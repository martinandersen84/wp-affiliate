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
     * Repositorio publico del que se descargan las actualizaciones (sin token).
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

    /**
     * Arranca el comprobador en todas las peticiones, no solo en el escritorio.
     *
     * WordPress instala las actualizaciones automaticas desde su cron, que no
     * es una peticion del escritorio. Si el comprobador solo existiera con
     * is_admin(), en el cron no avisaria de la version nueva y WordPress no la
     * instalaria hasta que alguien entrase en el escritorio (hasta 0.5.0).
     */
    public static function init()
    {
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
