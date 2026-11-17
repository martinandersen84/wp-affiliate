<?php

namespace WPAffiliate\App\Notifications\Emails;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Services\Settings;
use WC_Email;

/**
 * Aviso a la tienda: un afiliado pide cobrar su saldo.
 *
 * Usa la cabecera y el pie de los emails de WooCommerce y se configura en
 * WooCommerce > Ajustes > Emails (activar, destinatario, asunto...).
 */
class PayoutRequestEmail extends WC_Email
{
    public $email_data = [];

    public function __construct()
    {
        $this->id             = 'wpaff_payout_request_email';
        $this->title          = __('Solicitud de pago de afiliado', 'wp-affiliate');
        $this->description    = __('Se envía a la tienda cuando un afiliado pulsa «Solicitar pago por PayPal» en su panel de Recompensas.', 'wp-affiliate');
        $this->customer_email = false;
        $this->template_html  = 'affiliate-payout-request.php';
        $this->template_plain = 'plain/affiliate-payout-request.php';
        $this->placeholders   = [
            '{affiliate_name}' => '',
        ];

        parent::__construct();

        $this->template_base = WPAFF_PLUGIN_PATH . 'resources/emails/';
        $this->recipient = $this->get_option('recipient', self::defaultRecipient());
    }

    public static function defaultRecipient()
    {
        $email = Settings::get('general_settings.contact_information.merchant_email');

        return $email ?: get_option('admin_email');
    }

    public function get_subject()
    {
        if (empty($this->placeholders['{affiliate_name}'])) {
            $this->placeholders['{affiliate_name}'] = 'Ana García';
        }

        return parent::get_subject();
    }

    public function get_default_subject()
    {
        return __('[{site_title}] {affiliate_name} solicita el pago de sus comisiones por PayPal', 'wp-affiliate');
    }

    public function get_default_heading()
    {
        return __('Solicitud de pago por PayPal', 'wp-affiliate');
    }

    public function init_form_fields()
    {
        parent::init_form_fields();

        $this->form_fields = array_merge([
            'enabled' => $this->form_fields['enabled'],
            'recipient' => [
                'title'       => __('Destinatario(s)', 'wp-affiliate'),
                'type'        => 'text',
                /* translators: %s: email por defecto */
                'description' => sprintf(__('Separados por comas. Por defecto: %s', 'wp-affiliate'), '<code>' . esc_html(self::defaultRecipient()) . '</code>'),
                'placeholder' => '',
                'default'     => '',
                'desc_tip'    => false,
            ],
        ], $this->form_fields);
    }

    /**
     * @param array $data affiliate, member, balances (moneda => importe)
     * @return bool
     */
    public function trigger($data)
    {
        $this->setup_locale();

        $this->email_data = $data;
        $member = $data['member'];
        $this->placeholders['{affiliate_name}'] = trim($member->first_name . ' ' . $member->last_name) ?: $member->email;

        $sent = false;

        if ($this->is_enabled() && $this->get_recipient()) {
            $sent = $this->send($this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments());
        }

        $this->restore_locale();

        return (bool)$sent;
    }

    /**
     * Responder al afiliado directamente.
     */
    public function get_headers()
    {
        $headers = parent::get_headers();
        $member = $this->email_data['member'] ?? null;
        $affiliate = $this->email_data['affiliate'] ?? null;
        $replyTo = $affiliate && $affiliate->payment_email ? $affiliate->payment_email : ($member->email ?? '');

        if ($replyTo && is_email($replyTo)) {
            // WooCommerce pone la tienda como Reply-to; se sustituye por el afiliado.
            $headers = preg_replace('/^Reply-to:.*(\r\n|\n)/mi', '', $headers);
            $headers .= 'Reply-to: ' . $this->placeholders['{affiliate_name}'] . ' <' . $replyTo . ">\r\n";
        }

        return $headers;
    }

    /**
     * Datos de ejemplo para la vista previa de WooCommerce > Ajustes > Emails.
     */
    private function ensureData()
    {
        if (!empty($this->email_data['affiliate']) && !empty($this->email_data['member'])) {
            return;
        }

        $this->email_data = [
            'affiliate' => (object)['id' => 0, 'payment_email' => 'ana.garcia@example.com'],
            'member'    => (object)['first_name' => 'Ana', 'last_name' => 'García', 'email' => 'ana@example.com'],
            'balances'  => [get_woocommerce_currency() => 125],
        ];
        $this->placeholders['{affiliate_name}'] = 'Ana García';
    }

    private function templateArgs($plain)
    {
        $this->ensureData();

        $affiliate = $this->email_data['affiliate'];
        $member = $this->email_data['member'];
        $lines = [];

        foreach ((array)$this->email_data['balances'] as $currency => $amount) {
            $lines[] = Functions::formatMoney($amount, $currency);
        }

        return [
            'email_heading'      => $this->get_heading(),
            'additional_content' => $this->get_additional_content(),
            'sent_to_admin'      => true,
            'plain_text'         => $plain,
            'email'              => $this,
            'affiliate_name'     => $this->placeholders['{affiliate_name}'],
            'account_email'      => $member->email,
            'payment_email'      => $affiliate->payment_email ?: $member->email,
            'amounts'            => $lines,
            'payouts_url'        => admin_url('admin.php?' . http_build_query(array_filter([
                'page'           => WPAFF_PLUGIN_SLUG . '-payouts',
                'tab'            => 'pending',
                's'              => $member->email,
                'wpaff_currency' => count($this->email_data['balances']) === 1 ? key($this->email_data['balances']) : null,
            ]))),
        ];
    }

    public function get_content_html()
    {
        return wc_get_template_html($this->template_html, $this->templateArgs(false), '', $this->template_base);
    }

    public function get_content_plain()
    {
        return wc_get_template_html($this->template_plain, $this->templateArgs(true), '', $this->template_base);
    }
}
