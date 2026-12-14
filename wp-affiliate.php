<?php

/**
 * Plugin Name:          WP Affiliate
 * Plugin URI:           https://github.com/martinandersen84/wp-affiliate
 * Description:          Marketing de afiliados para WooCommerce: seguimiento por enlace y cupón, comisiones, pagos y programas.
 * Version:              0.5.1
 * Requires at least:    5.9
 * Requires PHP:         7.3
 * Author:               Martin Andersen
 * Author URI:           https://martinandersen.es
 * Text Domain:          wp-affiliate
 * Domain Path:          /i18n/languages
 * License:              GPL v3 or later
 * License URI:          https://www.gnu.org/licenses/gpl-3.0.html
 * Requires Plugins:     woocommerce
 * WC requires at least: 7.0
 */


defined('ABSPATH') or exit;

defined('WPAFF_PLUGIN_PATH') or define('WPAFF_PLUGIN_PATH', plugin_dir_path(__FILE__));
defined('WPAFF_PLUGIN_URL') or define('WPAFF_PLUGIN_URL', plugin_dir_url(__FILE__));
defined('WPAFF_PLUGIN_FILE') or define('WPAFF_PLUGIN_FILE', __FILE__);
defined('WPAFF_PLUGIN_NAME') or define('WPAFF_PLUGIN_NAME', 'WP Affiliate');
defined('WPAFF_PLUGIN_SLUG') or define('WPAFF_PLUGIN_SLUG', "wp-affiliate");
defined('WPAFF_VERSION') or define('WPAFF_VERSION', "0.5.1");
defined('WPAFF_PREFIX') or define('WPAFF_PREFIX', "prefix_");
defined('WPAFF_TEMPLATE_OVERRIDE_DIR_PATH') or define('WPAFF_TEMPLATE_OVERRIDE_DIR_PATH', "wp-affiliate/");

/**
 * Required PHP Version
 */
if (!defined('WPAFF_REQUIRED_PHP_VERSION')) {
    define('WPAFF_REQUIRED_PHP_VERSION', 7.2);
}

$php_version = phpversion();

if (version_compare($php_version, WPAFF_REQUIRED_PHP_VERSION, '<=')) {
    $message = WPAFF_PLUGIN_NAME . ": Minimum PHP Version Required Is " . WPAFF_REQUIRED_PHP_VERSION;
    $status = 'warning';

    add_action('admin_notices', function () use ($message, $status) {
?>
        <div class="notice notice-<?php echo esc_attr($status); ?>">
            <p><?php echo wp_kses_post($message); ?></p>
        </div>
        <?php
    }, 1);
    return;
}

/**
 * Required Woocommerce Version
 * e */
if (!defined('WPAFF_WC_REQUIRED_VERSION')) {
    define('WPAFF_WC_REQUIRED_VERSION', '7.0.0');
}


// To load PSR4 autoloader
if (file_exists(WPAFF_PLUGIN_PATH . '/vendor/autoload.php')) {
    require WPAFF_PLUGIN_PATH . '/vendor/autoload.php';
} else {
    //    wp_die('{plugin_name} is unable to find the autoload file.');
    return;
}

// Traducciones
add_action('init', function () {
    load_plugin_textdomain('wp-affiliate', false, dirname(plugin_basename(__FILE__)) . '/i18n/languages');
});

if (!function_exists('wpaff_check_is_woo_commerce_installed')) {
    function wpaff_check_is_woo_commerce_installed()
    {
        $plugin_path = trailingslashit(WP_PLUGIN_DIR) . 'woocommerce/woocommerce.php';
        if (

            in_array($plugin_path, wp_get_active_and_valid_plugins())

            || (is_multisite() && in_array($plugin_path, wp_get_active_network_plugins()))

        ) {
            return true;
            //woocommerce installed
        } else {
            $message = WPAFF_PLUGIN_NAME . ": Woo Commerce Not Activated and it should be minimum version of => " . WPAFF_WC_REQUIRED_VERSION;
            $status = 'warning';

            add_action('admin_notices', function () use ($message, $status) {
        ?>
                <div class="notice notice-<?php echo esc_attr($status); ?>">
                    <p><?php echo wp_kses_post($message); ?></p>
                </div>
            <?php
            }, 1);
            return false;
        }
    }
}

if (function_exists('wpaff_check_is_woo_commerce_installed')) {
    if (wpaff_check_is_woo_commerce_installed()) {
        if (defined('WC_VERSION') && version_compare(WC_VERSION, WPAFF_WC_REQUIRED_VERSION, '<=')) {
            $message = WPAFF_PLUGIN_NAME . ": Woo Commerce minimum version Should be => " . WPAFF_WC_REQUIRED_VERSION;
            $status = 'warning';

            add_action('admin_notices', function () use ($message, $status) {
            ?>
                <div class="notice notice-<?php echo esc_attr($status); ?>">
                    <p><?php echo wp_kses_post($message); ?></p>
                </div>
        <?php
            }, 1);
            return false;
        }
    } else {
        return;
    }

    /**
     * To set plugin is compatible for WC Custom Order Table (HPOS) feature.
     */
    add_action('before_woocommerce_init', function () {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        }
    });
} else {
    $message = "Unable to register following function wpaff_check_is_woo_commerce_installed";
    $status = 'warning';
    add_action('admin_notices', function () use ($message, $status) {
        ?>
        <div class="notice notice-<?php echo esc_attr($status); ?>">
            <p><?php echo wp_kses_post($message); ?></p>
        </div>
    <?php
    }, 1);
    return;
}

//Loading woo-commerce action scheduler (usado por la aprobacion automatica de comisiones)
if (!class_exists('ActionScheduler')) {
    $wpaff_action_scheduler = plugin_dir_path(__FILE__) . '../woocommerce/packages/action-scheduler/action-scheduler.php';
    if (file_exists($wpaff_action_scheduler)) {
        require_once($wpaff_action_scheduler);
    }
}

if (!function_exists('wpaff_app')) {
    function wpaff_app()
    {
        return \WPAffiliate\App\App::make();
    }
}

//here __FILE__ Will Return the Included File Path so it the base of the starting point.
// To bootstrap the plugin
if (class_exists('WPAffiliate\App\App')) {
    $app = wpaff_app();
    //If the Directory Exists it means it's a pro pack;
    //Check Whether it is PRO USER
    $proDirectoryPath = __DIR__ . '/Pro';

    if (is_dir($proDirectoryPath)) {
        $isPro = $app->set('is_pro_plugin', true);
    }

    $app->bootstrap(); // to load the plugin
} else {
    //    wp_die('Plugin is unable to find the App class.');
    return;
}


if (!function_exists('wpaff_add_extra_plugin_headers')) {
    function wpaff_add_extra_plugin_headers($header)
    {
        $header[] = 'WPAffiliate';
        $header[] = 'WPAffiliate Icon';
        $header[] = 'WPAffiliate Document Link';
        $header[] = 'WPAffiliate Page Link';
        return $header;
    }
}
add_filter('extra_plugin_headers', 'wpaff_add_extra_plugin_headers');

add_action('admin_head', function () {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $page = !empty($_GET['page']) ? $_GET['page'] : '';
    if (in_array($page, array(WPAFF_PLUGIN_SLUG))) {
    ?>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                self = window;
            });
        </script>
<?php
    }
}, 11);
