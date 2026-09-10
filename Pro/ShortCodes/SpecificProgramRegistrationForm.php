<?php

namespace WPAffiliate\Pro\ShortCodes;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\AssetHelper;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Helpers\WordpressHelper;
use WPAffiliate\App\Hooks\AssetsActions;
use WPAffiliate\App\Route;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Program;
use WPAffiliate\Pro\Models\Program as ProgramPro;

class SpecificProgramRegistrationForm
{

    public static function register()
    {
        add_shortcode('wpaff_registration_with_custom_fields', [__CLASS__, 'handlSpecificProgramRegistrationShortcode']);
        //BACKWARD Compatibility before version < 1.0.5
        add_shortcode('wpaff_registration_with_custom_fields', [__CLASS__, 'handlSpecificProgramRegistrationShortcode']);
    }

    public static function handlSpecificProgramRegistrationShortcode($attr)
    {
        $plugin_name = WPAFF_PLUGIN_NAME;

        if (!empty($notice = static::canShortCodeViewable($attr))) {
            return $notice;
        }

        $program_id = $attr['program_id'];
        $program_slug = $attr['slug'];

        $program = Program::query()->where("id = %d AND custom_field_shortcode = %s", [$program_id, $program_slug])
            ->first();

        if (empty($program)) {
            $notice_html = '<div class="woocommerce-message woocommerce-error">' . esc_html("ShortCode Attributes Values does not match Any Programs. {$plugin_name}") . '</div>';
            return $notice_html;
        }

        $pluginSlug = WPAFF_PLUGIN_SLUG;
        $registrationScriptHandle = "{$pluginSlug}-program-registration-script";
        $registrationHandle = "{$pluginSlug}-program-registration";
        $storeConfig = AssetsActions::getStoreConfigValues();
        $isPro = PluginHelper::isPRO();

        $resourcePath = AssetHelper::getResourceURL();
        $js_file = WPAFF_PLUGIN_URL . '/Pro/views/scripts/program-registration.js';
        $css_file = WPAFF_PLUGIN_URL . '/Pro/views/css/program-registration.css';
        wp_enqueue_script($registrationScriptHandle, "{$js_file}", array('jquery'), WPAFF_VERSION, true);
        wp_enqueue_style($registrationHandle, "{$css_file}", [], WPAFF_VERSION);
        wp_localize_script($registrationScriptHandle, 'wpaff_relay_store', $storeConfig);
        $site_key = Settings::get('affiliate_settings.recaptcha.site_key');

        if (!empty($site_key)) {
            wp_enqueue_script('google-recaptcha', "https://www.google.com/recaptcha/api.js?render={$site_key}", array(), WPAFF_VERSION, true);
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
                $notice_html = '<div class="woocommerce-message woocommerce-error">' . vsprintf(esc_html__('Email Already Registered as affiliate %s', 'wpaff'), [$email]) . '</div>';
                return $notice_html;
            }
        }

        $nonce = [
            '_wp_nonce_key' => 'affiliate_registration_nonce',
            '_wp_nonce' => WordpressHelper::createNonce('affiliate_registration_nonce')
        ];

        $rendering_details = ProgramPro::getFormDataForRendering($program);

        $actionName = is_user_logged_in() ? Route::AJAX_NAME : Route::AJAX_NO_PRIV_NAME;
        $colors = Settings::get('general_settings.color_settings');

	    $all_data = [
		    'email' => $email,
		    'firstName' => $firstName,
		    'lastName' => $lastName,
		    'rendering_details' => $rendering_details,
		    'nonce' => $nonce,
		    'actionName' => $actionName,
		    'program' => $program,
		    'colors' => $colors,
	    ];

	    $path = WPAFF_PLUGIN_PATH . 'Pro/views/';

	    wc_get_template('program-based-registration.php',$all_data,WPAFF_TEMPLATE_OVERRIDE_DIR_PATH,$path);

//        ob_start(); // Start output buffering
//        include $path . 'program-based-registration.php'; // Include the PHP file
//        return ob_get_clean();
    }


    public static function canShortCodeViewable($attr)
    {
        $plugin_name = WPAFF_PLUGIN_NAME;

        $site_key = Settings::get('affiliate_settings.recaptcha.site_key');
        $secret_key = Settings::get('affiliate_settings.recaptcha.secret_key');

        if (apply_filters('wpaff_enable_spam_verification_services', true) && (empty($site_key) || empty($secret_key))) {
            /* translators: placeholder description */
            $notice_html = '<div class="woocommerce-message woocommerce-error">' . vsprintf(esc_html__('Google Recaptcha Keys are not configured in %s', 'wp-affiliate'), [$plugin_name]) . '</div>';
            return $notice_html;
        }

        if (empty($attr['program_id']) || empty($attr['slug'])) {
            $notice_html = '<div class="woocommerce-message woocommerce-error">' . esc_html("ShortCode Missing the Required Attributes {$plugin_name}") . '</div>';
            return $notice_html;
        }

        return false;
    }
}
