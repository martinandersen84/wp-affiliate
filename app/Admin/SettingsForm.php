<?php

namespace WPAffiliate\App\Admin;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;

/**
 * Guardado de los ajustes del plugin desde el formulario nativo.
 *
 * Escribe en la misma option (wpaff_plugin_settings) y con la misma forma
 * que usaba el panel antiguo, de modo que el resto del plugin sigue leyendo
 * los valores por su ruta habitual (Settings::get('...')).
 */
class SettingsForm
{
    public static function save(array $post)
    {
        try {
            $stored = get_option('wpaff_plugin_settings', '[]');
            $settings = Functions::jsonDecode($stored);
            $settings = is_array($settings) ? $settings : [];

            $settings['general_settings']   = self::generalSettings($post, $settings['general_settings'] ?? []);
            $settings['affiliate_settings'] = self::affiliateSettings($post, $settings['affiliate_settings'] ?? []);
            $settings['email_settings']     = self::emailSettings($post, $settings['email_settings'] ?? []);
            $settings['account_settings']   = self::accountSettings($post, $settings['account_settings'] ?? []);

            update_option('wpaff_plugin_settings', wp_json_encode($settings));

            // El token de actualizaciones va aparte: es una credencial, no un ajuste.
            if (!defined('WPAFF_GITHUB_TOKEN') && isset($post['github_token'])) {
                $token = trim(sanitize_text_field(wp_unslash($post['github_token'])));

                // El campo llega enmascarado si no se ha tocado.
                if (strpos($token, '*') === false) {
                    update_option('wpaff_github_token', $token);
                }
            }

            return [true, __('Ajustes guardados', 'wp-affiliate')];
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
    }

    private static function generalSettings(array $post, array $existing)
    {
        $existing['cookie_duration'] = max(1, (int)self::value($post, 'cookie_duration', 90));

        $existing['contact_information']['merchant_name'] = sanitize_text_field(self::value($post, 'merchant_name', ''));
        $existing['contact_information']['merchant_email'] = sanitize_email(self::value($post, 'merchant_email', ''));

        $existing['commission_settings']['exclude_shipping'] = !empty($post['exclude_shipping']);
        $existing['commission_settings']['exclude_taxes'] = !empty($post['exclude_taxes']);

        $existing['color_settings']['primary_color'] = sanitize_hex_color(self::value($post, 'primary_color', '#000000')) ?: '#000000';
        $existing['color_settings']['secondary_color'] = sanitize_hex_color(self::value($post, 'secondary_color', '#ffffff')) ?: '#ffffff';

        return $existing;
    }

    private static function affiliateSettings(array $post, array $existing)
    {
        $existing['general']['allow_affiliate_registration'] = !empty($post['allow_affiliate_registration']);

        $pageId = (int)self::value($post, 'affiliate_registration_page_id', 0);
        $existing['general']['affiliate_registration_page_id'] = $pageId ?: null;

        $defaultProgram = (int)self::value($post, 'default_program_id', 0);
        $existing['general']['default_program_id'] = $defaultProgram ?: null;

        // El codigo de afiliado no se combina con otros descuentos.
        $existing['general']['exclusive_coupon'] = !empty($post['exclusive_coupon']);

        // Aprobacion automatica de comisiones.
        $existing['general']['auto_approve_commission'] = !empty($post['auto_approve_commission']);
        $existing['general']['auto_approve_delay_in_days'] = max(0, (int)self::value($post, 'auto_approve_delay_in_days', 0));

        $urlVariable = sanitize_key(self::value($post, 'url_variable', 'affiliate'));
        $existing['url_options']['url_variable'] = $urlVariable ?: 'affiliate';

        $existing['recaptcha']['site_key'] = sanitize_text_field(self::value($post, 'recaptcha_site_key', ''));
        $existing['recaptcha']['secret_key'] = sanitize_text_field(self::value($post, 'recaptcha_secret_key', ''));

        $successful = isset($post['successful_order_status']) ? (array)$post['successful_order_status'] : [];
        $failure = isset($post['failure_order_status']) ? (array)$post['failure_order_status'] : [];

        $existing['successful_order_status'] = array_values(array_map('sanitize_key', $successful));
        $existing['failure_order_status'] = array_values(array_map('sanitize_key', $failure));

        return $existing;
    }

    private static function accountSettings(array $post, array $existing)
    {
        $label = trim(sanitize_text_field(self::value($post, 'account_label', '')));
        $endpoint = sanitize_title(self::value($post, 'account_endpoint', ''));

        // No puede chocar con los endpoints de WooCommerce.
        $reserved = ['orders', 'view-order', 'downloads', 'edit-account', 'edit-address', 'payment-methods', 'lost-password', 'customer-logout', 'add-payment-method'];

        if (in_array($endpoint, $reserved, true)) {
            $endpoint = '';
        }

        $existing['label'] = $label ?: __('Recompensas', 'wp-affiliate');
        $existing['allow_code_change'] = !empty($post['account_allow_code_change']);
        $existing['endpoint'] = $endpoint ?: 'recompensas';

        return $existing;
    }

    private static function emailSettings(array $post, array $existing)
    {
        $affiliateEmails = [
            'affiliate_approved',
            'affiliate_rejected',
            'commission_approved',
            'commission_rejected',
            'payment_processed',
        ];

        foreach ($affiliateEmails as $key) {
            $existing['affiliate_emails'][$key] = !empty($post['email_' . $key]);
        }

        $adminEmails = [
            'affiliate_registered',
            'affiliate_sale_made',
        ];

        foreach ($adminEmails as $key) {
            $existing['admin_emails'][$key] = !empty($post['email_admin_' . $key]);
        }

        return $existing;
    }

    private static function value(array $post, $key, $default = '')
    {
        return isset($post[$key]) ? wp_unslash($post[$key]) : $default;
    }
}
