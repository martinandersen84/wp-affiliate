<?php

namespace WPAffiliate\Core\ValidationRequest\Affiliate;

defined("ABSPATH") or exit;

use WPAffiliate\App\Helpers\WC;
use Cartrabbit\Request\Request;
use Cartrabbit\Request\Validation\FormRequest;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;

class AffiliateRequest implements FormRequest
{
    public function rules(Request $request)
    {
        $rules = [
            'first_name' => ['required'],
            //            'code' => ['required', 'string_rwt', ['uniqueColumn', Affiliate::getTableName(), 'referral_code'], 'is_coupon_exists'],
            'program_id' => ['required', 'numeric'],
            'last_name' => ['required'],
            'email' => ['required', 'email', 'is_affiliate_email_already_exists'],
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [
            /* translators: placeholder description */
            'first_name.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('First Name', 'wp-affiliate')]),
            /* translators: placeholder description */
            'last_name.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Last Name', 'wp-affiliate')]),
            /* translators: placeholder description */
            'phone_number.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Phone Number', 'wp-affiliate')]),
            /* translators: placeholder description */
            'program_id.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Program', 'wp-affiliate')]),
            /* translators: placeholder description */
            'program_id.numeric' => __('Expected value is numeric', 'wp-affiliate'),
            /* translators: placeholder description */
            'email.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Email', 'wp-affiliate')]),
            /* translators: placeholder description */
            'email.email' => vsprintf(esc_html__('Not a valid %s', 'wp-affiliate'), [__('Email', 'wp-affiliate')]),
            /* translators: placeholder description */
            'email.is_affiliate_email_already_exists' => vsprintf(esc_html__('%1$s already exists as %1$s', 'wp-affiliate'), [__('Email', 'wp-affiliate'), __('Affiliate', 'wp-affiliate')]),
        ];
    }
}
