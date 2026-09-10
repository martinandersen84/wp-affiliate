<?php

namespace WPAffiliate\Pro\ValidationRequest\Rules;

defined("ABSPATH") or exit;

use Cartrabbit\Request\Request;
use Cartrabbit\Request\Validation\FormRequest;
use WPAffiliate\Core\Models\Program;

class RulesRequest implements FormRequest
{
    public function rules(Request $request)
    {
        $data = $request->all();

        $rules = [
            'title' => ['required', ['lengthBetween', 5, 256]],
            'affiliates_type' => ['required'],
            'type' => ['required', ['in', ['fixed', 'percentage']]],
            'based_on' => ['required', ['in', ['all_products', 'product_in_list', 'product_not_in_list', 'category_in_list', 'category_not_in_list']]],
            'value' => ['required'],
        ];

        if (!empty($data['start_date']) && empty($data['end_date'])) {
            $rules['start_date'] = ['required', ['dateFormat', 'Y-m-d H:i']];
        } else if (!empty($data['start_date']) && !empty($data['end_date'])) {
            $rules['start_date'] = ['required', ['dateFormat', 'Y-m-d H:i']];
            $rules['end_date'] = ['required', ['dateFormat', 'Y-m-d H:i'], ['dateAfter', $data['start_date']]];
        }

        if (!empty($data['based_on']) && ($data['based_on'] == 'product_in_list' || $data['based_on'] == 'product_not_in_list')) {
            $rules['product_ids'] = ['required', 'array'];
        }

        if (!empty($data['based_on']) && ($data['based_on'] == 'category_in_list' || $data['based_on'] == 'category_not_in_list')) {
            $rules['category_ids'] = ['required', 'array'];
        }

        if ($data['affiliates_type'] == 'specific') {
            $rules['affiliate_ids'] = ['required', 'array'];
        }

        return $rules;
    }

    public function messages(): array
    {
        $rules = [
            'title.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Title', 'wp-affiliate')]),
            'affiliates_type.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Affiliates Type', 'wp-affiliate')]),
            'type.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Type', 'wp-affiliate')]),
            'based_on.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Based On', 'wp-affiliate')]),
            'value.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Value', 'wp-affiliate')]),
            'start_date.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Start Date', 'wp-affiliate')]),
            'end_date.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('End Date', 'wp-affiliate')]),
            'end_date.dateAfter' => vsprintf(esc_html__('%1$s must be greater than %2$s', 'wp-affiliate'), [__('End Date', 'wp-affiliate'), __('Start Date', 'wp-affiliate')]),
            'affiliate_ids.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Affiliate', 'wp-affiliate')]),
            'products_ids.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Products', 'wp-affiliate')]),
            'category_ids.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Categories', 'wp-affiliate')]),
        ];

        return $rules;
    }
}
