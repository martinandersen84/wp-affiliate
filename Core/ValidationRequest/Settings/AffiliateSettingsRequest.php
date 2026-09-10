<?php

namespace WPAffiliate\Core\ValidationRequest\Settings;

defined("ABSPATH") or exit;

use Cartrabbit\Request\Request;
use Cartrabbit\Request\Validation\FormRequest;

class AffiliateSettingsRequest implements FormRequest
{
    public function rules(Request $request)
    {
        $rules = [
            'general' => ['required', 'array'],
            'general.allow_affiliate_registration' => ['optional', 'bool_type'],
            'general.auto_approve_commission' => ['optional', 'bool_type'],
            'url_options' => ['required', 'array'],
            'url_options.url_variable' => ['required', 'string_rwt'],
            'failure_order_status' => ['required', 'array'],
            'successful_order_status' => ['required', 'array'],
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [
            /* translators: placeholder description */
            'url_options.url_variable.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Url Variable', 'wp-affiliate')]),
            'url_options.url_variable.string_rwt' => __('Not a valid string', 'wp-affiliate'),
            /* translators: placeholder description */
            'successful_order_status.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Successful Order Status', 'wp-affiliate')]),
            /* translators: placeholder description */
            'failure_order_status.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Failure Order Status', 'wp-affiliate')]),
        ];
    }
}
