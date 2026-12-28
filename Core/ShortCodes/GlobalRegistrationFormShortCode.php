<?php

namespace WPAffiliate\Core\ShortCodes;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\AssetHelper;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Helpers\WordpressHelper;
use WPAffiliate\App\Hooks\AssetsActions;
use WPAffiliate\App\Route;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;

class GlobalRegistrationFormShortCode
{

    public static function register()
    {
        add_shortcode('wpaff_affiliate_go_registration_form', [__CLASS__, 'handleGlobalRegistrationShortCode']);

        //BACKWARD Compatibility before version < 1.0.5
        add_shortcode('affiliate_go_registration_form', [__CLASS__, 'handleGlobalRegistrationShortCode']);
    }

    public static function handleGlobalRegistrationShortCode()
    {

        $enable_registration = Settings::get('affiliate_settings.general.allow_affiliate_registration');
        $plugin_name = WPAFF_PLUGIN_NAME;
        if (!$enable_registration) {
            /* translators: placeholder description */
            $notice_html = '<div class="woocommerce-message woocommerce-error">' . vsprintf(esc_html__('Affiliate Registration Not Enabled in %s', 'wp-affiliate'), [$plugin_name]) . '</div>';
            return $notice_html;
        }

        $site_key = Settings::get('affiliate_settings.recaptcha.site_key');
        $secret_key = Settings::get('affiliate_settings.recaptcha.secret_key');

        if (apply_filters('wpaff_enable_spam_verification_services', true) && (empty($site_key) || empty($secret_key))) {
            /* translators: placeholder description */
            $notice_html = '<div class="woocommerce-message woocommerce-error">' . vsprintf(esc_html__('Google Recaptcha Keys are not configured in %s', 'wp-affiliate'), [$plugin_name]) . '</div>';
            return $notice_html;
        }

        $email = '';
        $firstName = '';
        $lastName = '';

        if (is_user_logged_in()) {
            global $current_user;
            $email = $current_user->user_email;
            $firstName = $current_user->user_firstname;
            $lastName = $current_user->user_lastname;

            $affiliate = Member::query()->where("email = %s AND type = %s", [$email, 'affiliate'])->first();

            if (!empty($affiliate) && apply_filters('wpaff_hide_registration_form_for_registered_accounts', true)) {
                /* translators: placeholder description */
                $notice_html = '<div class="woocommerce-message woocommerce-error">' . vsprintf(esc_html__('Ya eres afiliado con el email %s.', 'wp-affiliate'), [$email]) . '</div>';
                return $notice_html;
            }
        }

        $pluginSlug = WPAFF_PLUGIN_SLUG;
        $registrationScriptHandle = "{$pluginSlug}-registration-script";
        $registrationHandle = "{$pluginSlug}-registration";
        $storeConfig = AssetsActions::getStoreConfigValues();
        $isPro = PluginHelper::isPRO();

        $resourcePath = AssetHelper::getResourceURL();
        wp_enqueue_script($registrationScriptHandle, "{$resourcePath}/scripts/registration.js", array('jquery'), WPAFF_VERSION, true);
        wp_enqueue_style($registrationHandle, "{$resourcePath}/css/registration.css", [], WPAFF_VERSION);
        wp_localize_script($registrationScriptHandle, 'wpaff_relay_store', $storeConfig);
        wp_localize_script($registrationScriptHandle, 'wpaffRegistration', [
            'maxLinks'     => Affiliate::MAX_SOCIAL_LINKS,
            'invalidLink'  => __('Pega la dirección completa del perfil, por ejemplo instagram.com/tu_usuario.', 'wp-affiliate'),
            'tooManyLinks' => sprintf(__('Puedes añadir hasta %d enlaces.', 'wp-affiliate'), Affiliate::MAX_SOCIAL_LINKS),
            'remove'       => __('Quitar', 'wp-affiliate'),
            'checkFields'  => __('Revisa los campos marcados.', 'wp-affiliate'),
            'captcha'      => __('No hemos podido comprobar que no eres un robot. Recarga la página e inténtalo de nuevo.', 'wp-affiliate'),
            'serverError'  => __('No hemos podido guardar tu registro. Inténtalo de nuevo en unos minutos.', 'wp-affiliate'),
        ]);
        $site_key = Settings::get('affiliate_settings.recaptcha.site_key');

        if (!empty($site_key)) {
            wp_enqueue_script('google-recaptcha', "https://www.google.com/recaptcha/api.js?render={$site_key}", array(), WPAFF_VERSION, true);
        }


        if (function_exists('WC')) {
            $countries = WC()->countries->get_countries();
        } else {
            $countries = [];
        }

        $countries = apply_filters('wpaff_get_countries_to_show_for_registration', $countries);
        $countries = apply_filters('wpaff_get_countries_to_show_for_registration', $countries);
        $default_country_code = apply_filters('wpaff_get_default_country_code_for_registration', null);
        $default_country_code = apply_filters('wpaff_get_default_country_code_for_registration', $default_country_code);

        $nonce = [
            '_wp_nonce_key' => 'affiliate_registration_nonce',
            '_wp_nonce' => WordpressHelper::createNonce('affiliate_registration_nonce')
        ];

        $actionName = is_user_logged_in() ? Route::AJAX_NAME : Route::AJAX_NO_PRIV_NAME;
        $colors = Settings::get('general_settings.color_settings');

        if (!is_array($countries) || empty($countries)) {
            $notice_html = '<div class="woocommerce-message woocommerce-error">' . esc_html("Countries data is empty - {$plugin_name}") . '</div>';
            return $notice_html;
        }

        $affiliate_success_message = apply_filters(
            'wpaff_affiliate_registration_form_success_message',
            '<p><strong>' . __('¡Gracias por registrarte!', 'wp-affiliate') . '</strong></p>'
            . '<p>' . __('Hemos recibido tus datos. Te escribiremos por email con los siguientes pasos.', 'wp-affiliate') . '</p>'
        );

        $all_data = [
			'email' => $email,
	        'firstName' => $firstName,
	        'lastName' => $lastName,
	        'default_country_code' => $default_country_code,
	        'countries' => $countries,
	        'nonce' => $nonce,
	        'actionName' => $actionName,
	        'colors' => $colors,
	        'affiliate_success_message' => $affiliate_success_message,
        ];

        $path = WPAFF_PLUGIN_PATH . 'resources/pages/';

        // Un shortcode devuelve su HTML; si lo imprime, sale fuera de su sitio.
        return wc_get_template_html('registration.php', $all_data, WPAFF_TEMPLATE_OVERRIDE_DIR_PATH, $path);
    }
}
