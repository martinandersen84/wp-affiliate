<?php

namespace WPAffiliate\Core\ValidationRequest\Affiliate\StoreFront;

defined("ABSPATH") or exit;

use Cartrabbit\Request\Request;
use Cartrabbit\Request\Validation\FormRequest;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;

class AffiliateUpdateRequest implements FormRequest
{
    public function rules(Request $request)
    {
        $data = $request->all();

        $rules = [
            'affiliate_id' => ['required', 'numeric'],
            'first_name' => ['required'],
            'last_name' => ['required'],
            'billing_email' => ['optional', 'email'],
            'phone_number' => ['required'],
            'address' => ['required'],
            'country' => ['required'],
            'zip_code' => ['required'],
            'city' => ['required'],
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
            'address.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Address', 'wp-affiliate')]),
            /* translators: placeholder description */
            'city.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('City', 'wp-affiliate')]),
            /* translators: placeholder description */
            'zip_code.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Zip code', 'wp-affiliate')]),
            /* translators: placeholder description */
            'email.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Email', 'wp-affiliate')]),
            /* translators: placeholder description */
            'email.email' => vsprintf(esc_html__('Not a valid %s', 'wp-affiliate'), [__('Email', 'wp-affiliate')]),
            /* translators: placeholder description */
            'email.is_affiliate_email_already_exists' => vsprintf(esc_html__('%1$s already exists as %1$s', 'wp-affiliate'), [__('Email', 'wp-affiliate'), __('Affiliate', 'wp-affiliate')]),
        ];
    }
}
