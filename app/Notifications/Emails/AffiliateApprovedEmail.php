<?php

namespace WPAffiliate\App\Notifications\Emails;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\WC;
use WPAffiliate\App\Services\ReferralCodes;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Program;
use WC_Email;


//require_once plugin_dir_path(WPAFF_PLUGIN_FILE) . 'includes/emails/class-wc-email.php';

class AffiliateApprovedEmail extends WC_Email
{
	public $email_data = [];
    public function __construct()
    {
        // Email slug we can use to filter other data.
        $this->id = 'wpaff_affiliate_approved_email';
        $this->title = __('Affiliate Application Approved Email', 'wp-affiliate');
        $this->description = __('An email sent to the affiliate when approving', 'wp-affiliate');
        $this->heading = __("[{site_title}] Welcome to our Affiliate Program - You're In!", 'wp-affiliate');

        $this->subject = __("[{site_title}] Welcome to our Affiliate Program - You're In!", 'wp-affiliate');
	    $this->placeholders   = apply_filters( $this->id . '_short_codes_list', [
		    '{{affiliate_name}}'           => 'joe s',
		    '{{email}}'                    => 'joe@gmail.com',
		    '{{affiliate_dashboard}}'      => WC::getAffilateEndPoint(),
		    '{{store_name}}'               => WC::getStoreName(),
		    '{{referral_code}}'            => 'joe',
		    '{{referral_link}}'            => Affiliate::getReferralURLWithoutCode() . 'joe',
		    '{{program_description}}'      => __('Program description', 'wp-affiliate'),
	    ] );
        // Template paths.
        $this->template_html = 'affiliate-approved.php';

        $this->customer_email = true;

        $this->template_plain = 'plain/affiliate-approved.php';
        parent::__construct();

        $this->template_base = WPAFF_PLUGIN_PATH . 'resources/emails/';

        // Action to which we hook onto to send the email.
    }

    public function trigger($data)
    {
		$this->email_data = $data;
        $email = $data['email'];
	    $this->recipient    = $email;

	    // El codigo identifica al afiliado; su programa trae el texto que redacta
	    // la tienda (Programas > Texto para el afiliado).
	    $affiliate = ReferralCodes::findAffiliate($data['referral_code'] ?? '');
	    $program = $affiliate && $affiliate->program_id ? Program::query()->find((int)$affiliate->program_id) : null;
	    $description = $program ? trim(wp_strip_all_tags((string)$program->description)) : '';

	    $this->email_data['program_description'] = $description;
	    // Sin cuenta en la tienda no puede entrar en su panel.
	    $this->email_data['has_account'] = ($affiliate && !empty($affiliate->wp_customer_id)) || email_exists($email);

	    $this->placeholders['{{affiliate_name}}']        = trim($data['first_name']." ".$data['last_name']);
	    $this->placeholders['{{email}}']                 = $data['email'];
	    $this->placeholders['{{affiliate_dashboard}}']   = WC::getAffilateEndPoint();
	    $this->placeholders['{{store_name}}']            = WC::getStoreName();
	    $this->placeholders['{{referral_code}}']         = $data['referral_code'] ?? '';
	    $this->placeholders['{{referral_link}}']         = $data['referral_link'] ?? '';
	    $this->placeholders['{{program_description}}']   = $description;
	    $this->placeholders = apply_filters('wpaff_affiliate_approved_email_short_codes', $this->placeholders);
	    $html = $this->get_content();
        $this->send($email, $this->get_subject(), $html, $this->get_headers(), $this->get_attachments());
    }

    public function get_content_html()
    {
        // format_string() sustituye los shortcodes tal cual y el nombre lo
        // escribe el afiliado: en HTML van escapados.
        $raw = $this->placeholders;
        $this->placeholders = array_map(function ($value) {
            return nl2br(esc_html($value));
        }, $raw);

        $html = $this->format_string(wc_get_template_html($this->template_html, array(
            'order' => $this->object,
            'email_heading' => $this->get_heading(),
            'sent_to_admin' => false,
            'plain_text' => false,
            'email' => $this,
	        'data' => $this->email_data
        ), '', $this->template_base));

        $this->placeholders = $raw;

        return $html;
    }

    public function get_content_plain()
    {
        $html = $this->format_string(wc_get_template_html($this->template_plain, array(
            'order' => $this->object,
            'email_heading' => $this->get_heading(),
            'sent_to_admin' => false,
            'plain_text' => true,
            'email' => $this,
            'data' => $this->email_data
        ), '', $this->template_base));


        return $html;
    }
}
