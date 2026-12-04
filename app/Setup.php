<?php

namespace WPAffiliate\App;

defined("ABSPATH") or exit;

use WPAffiliate\App\Services\AffiliateUser;
use WPAffiliate\App\Services\DataRepair;

class Setup
{
    /**
     * Init setup
     */
    public static function init()
    {
        register_activation_hook(WPAFF_PLUGIN_FILE, [__CLASS__, 'activate']);
        register_deactivation_hook(WPAFF_PLUGIN_FILE, [__CLASS__, 'deactivate']);
        register_uninstall_hook(WPAFF_PLUGIN_FILE, [__CLASS__, 'uninstall']);

        add_action('plugins_loaded', [__CLASS__, 'maybeRunMigration']);
        add_action('admin_init', [DataRepair::class, 'maybeRun']);
        //        add_action('upgrader_process_complete', [__CLASS__, 'maybeRunMigration']);
    }

    /**
     * Run plugin activation scripts
     */
    public static function activate() {}

    /**
     * Run plugin activation scripts
     */
    public static function deactivate()
    {
        //        wp_clear_scheduled_hook('wpaff_update_affiliate_coupons');
    }

    /**
     * Run plugin activation scripts
     */
    public static function uninstall()
    {
        //        $models = static::getModels();
        //
        //        global $wpdb;
        //        foreach ($models as $model) {
        //            $object = (new $model);
        //
        //            if ($object instanceof Model) {
        //                $query = $object->deleteTable();
        //                $wpdb->query("set foreign_key_checks = 0;");
        //                $wpdb->query($query);
        //                $wpdb->query("set foreign_key_checks = 1;");
        //            }
        //        }
        //        delete_option('wpaff_current_version');
        //        delete_option('wpaff_plugin_settings');

    }

    /**
     * Maybe run database migration
     */
    public static function maybeRunMigration()
    {
        $current_version = get_option('wpaff_current_version', get_option('wpaff_current_version', "0.0"));

        if (version_compare(WPAFF_VERSION, $current_version) > 0) {
            // En la primera peticion tras actualizar (tambien en el front, para
            // que el panel no consulte columnas que aun no existen).
            static::runMigration();
            static::upgrade($current_version);
            update_option('wpaff_current_version', WPAFF_VERSION);
        }
    }

    /**
     * Cambios de datos por version (idempotentes).
     */
    private static function upgrade($from)
    {
        if (version_compare($from, '0.5.0', '<')) {
            // El panel del afiliado deja de identificarle por el email de la
            // cuenta: los usuarios existentes toman su email actual como inicial.
            AffiliateUser::rememberExistingUsers();

            // El rol «affiliate» se creaba con edit_posts y upload_files.
            $role = get_role('affiliate');

            if ($role) {
                $role->remove_cap('edit_posts');
                $role->remove_cap('upload_files');
            }
        }
    }

    /**
     * Run database migration
     */
    /**
     * Crea o actualiza las tablas del plugin al esquema actual (dbDelta).
     */
    public static function ensureSchema()
    {
        static::runMigration();
    }

    private static function runMigration()
    {
        $models = static::getModels();

        foreach ($models as $model) {
            $object = (new $model);

            if ($object instanceof Model) {
                $query = $object->createTable();
                $object->executeDatabaseQuery($query);
            }
        }
    }

    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return apply_filters('wpaff_affiliate_get_models', []);
    }
}
