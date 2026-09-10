<?php

namespace WPAffiliate\Core\ValidationRequest\Program;

defined("ABSPATH") or exit;

use Cartrabbit\Request\Request;
use Cartrabbit\Request\Validation\FormRequest;
use WPAffiliate\Core\Models\Program;

class ProgramRequest implements FormRequest
{
    public $data = [];

    public function rules(Request $request)
    {
        $this->data = $request->all();
        $data = $this->data;


        $uniqueValidationRule = ['uniqueColumn', Program::getTableName(), 'title'];

        if (isset($data['program_id'])) {
            $uniqueValidationRule[] = 'id';
            $uniqueValidationRule[] = $data['program_id'];
        }

        $rules = [
            'title' => ['required', $uniqueValidationRule, ['lengthBetween', 5, 256]],
            'is_active' => ['optional', 'bool_type'],
            'auto_approve' => ['optional', 'bool_type'],
            'commission_type' => ['required', ['in', ['simple', 'advanced', 'rule_based']]],
            'customer_discount_type' => ['required', ['in', ['fixed_cart', 'percent', 'fixed_product', 'no_discount']]],
            'customer_discount_options.min_requirements' => ['required'],
            'customer_discount_options.usage_limits' => ['required'],
        ];

        if (!empty($data['commission_type']) && $data['commission_type'] != 'rule_based') {
            $rules['commission_sub_type'] = ['required', ['in', ['fixed', 'percentage_per_sale', 'no_commission', 'tier_based']]];
        }

        if (!empty($data['commission_type']) && $data['commission_type'] != 'rule_based' && !empty($data['commission_sub_type']) && $data['commission_sub_type'] != 'no_commission') {
            $rules['commission_type_options'] = ['required'];
        }

        if (!empty($data['commission_type']) && $data['commission_type'] != 'rule_based' && !empty($data['commission_sub_type']) && !in_array($data['commission_sub_type'], ['no_commission', 'tier_based'])) {
            $rules['commission_type_options.value'] = ['required', 'numeric', ['min', 1]];
        }


        if (!empty($data['start_date']) && empty($data['end_date'])) {
            $rules['start_date'] = ['required', ['dateFormat', 'Y-m-d H:i']];
        } else if (!empty($data['start_date']) && !empty($data['end_date'])) {
            $rules['start_date'] = ['required', ['dateFormat', 'Y-m-d H:i']];
            $rules['end_date'] = ['required', ['dateFormat', 'Y-m-d H:i'], ['dateAfter', $data['start_date']]];
        }

        if (!empty($data['customer_discount_type']) && $data['customer_discount_type'] != 'no_discount') {
            $rules['customer_discount_options'] = ['required'];
        }

        if (!empty($data['customer_discount_type']) && $data['customer_discount_type'] != 'no_discount') {
            $rules['customer_discount_options.value'] = ['required', 'numeric', ['min', 1]];

            //customer discount options
            if (!empty($data['customer_discount_options']['min_requirements']) && $data['customer_discount_options']['min_requirements']['enabled']) {
                $rules['customer_discount_options.min_requirements.minimum_spend'] = ['optional', 'numeric'];
                if (!empty($data['customer_discount_options']['min_requirements']['minimum_spend']) && ($minimum_spend = $data['customer_discount_options']['min_requirements']['minimum_spend'])) {
                    if (!empty($data['customer_discount_options']['min_requirements']['maximum_spend']))
                        $rules['customer_discount_options.min_requirements.maximum_spend'] = ['optional', 'numeric', ['min', $minimum_spend]];
                }

                $rules['customer_discount_options.min_requirements.individual_use'] = ['optional', 'bool_type'];
                $rules['customer_discount_options.min_requirements.exclude_sale_items'] = ['optional', 'bool_type'];
                $rules['customer_discount_options.min_requirements.products'] = ['optional', 'array'];
                $rules['customer_discount_options.min_requirements.exclude_products'] = ['optional', 'array'];

                //            if (!empty($data['customer_discount_options']['min_requirements']['products'])) {
                //                $product_ids = $data['customer_discount_options']['min_requirements']['products'];
                //                foreach ($product_ids as $index => $product_id) {
                //                    $rules["customer_discount_options.min_requirements.products.{$index}"] = ['required', 'numeric'];
                //                }
                //            }

                //            if (!empty($data['customer_discount_options']['min_requirements']['products'])) {
                //                $exclude_product_ids = $data['customer_discount_options']['min_requirements']['exclude_products'];
                //                foreach ($exclude_product_ids as $index => $product_id) {
                //                    $rules["customer_discount_options.min_requirements.exclude_products.{$index}"] = ['required', 'numeric'];
                //                }
                //            }

                $rules['customer_discount_options.min_requirements.categories'] = ['optional', 'array'];
                $rules['customer_discount_options.min_requirements.exclude_categories'] = ['optional', 'array'];
            }

            if (!empty($data['customer_discount_options']['usage_limits']) && $data['customer_discount_options']['usage_limits']['enabled']) {
                $rules['customer_discount_options.usage_limits.usage_limit_per_user'] = ['optional', 'numeric', ['min', 1]];
            }
        }


        return apply_filters('wpaff_create_program_validation_rules', $rules, $data);
    }

    public function messages(): array
    {
        //messages
        $messages = [
            /* translators: placeholder description */
            'title.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Title', 'wp-affiliate')]),
            /* translators: placeholder description */
            'commission_type.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Commission Type', 'wp-affiliate')]),
            'commission_type.in' => __('Invalid value', 'wp-affiliate'),
            /* translators: placeholder description */
            'commission_sub_type.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Commission Sub Type', 'wp-affiliate')]),
            'commission_sub_type.in' => __('Invalid value', 'wp-affiliate'),
            /* translators: placeholder description */
            'commission_type_options.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Commission Type Options', 'wp-affiliate')]),
            /* translators: placeholder description */
            'commission_type_options.value.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Value', 'wp-affiliate')]),
            'commission_type_options.value.numeric' => __('Expected value is numeric', 'wp-affiliate'),
            'commission_type_options.value.min' => __('Minimum value should be 1', 'wp-affiliate'),

            /* translators: placeholder description */
            'start_date.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Start Date', 'wp-affiliate')]),
            /* translators: placeholder description */
            'end_date.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('End Date', 'wp-affiliate')]),
            /* translators: placeholder description */
            'end_date.dateAfter' => vsprintf(esc_html__('%1$s must be greater than %2$s', 'wp-affiliate'), [__('End Date', 'wp-affiliate'), __('Start Date', 'wp-affiliate')]),

            /* translators: placeholder description */
            'customer_discount_type.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Customer Discount Type', 'wp-affiliate')]),

            'customer_discount_type.in' => __('Invalid value', 'wp-affiliate'),
            /* translators: placeholder description */
            'customer_discount_options.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Customer Discount Options', 'wp-affiliate')]),
            /* translators: placeholder description */
            'customer_discount_options.min_requirements.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Minimum Requirements', 'wp-affiliate')]),
            /* translators: placeholder description */
            'customer_discount_options.usage_limits.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Limits', 'wp-affiliate')]),
            /* translators: placeholder description */
            'customer_discount_options.min_requirements.maximum_spend.min' => vsprintf(esc_html__('%1$s must be greater than %1$s', 'wp-affiliate'), [__('Maximum spend', 'wp-affiliate'), __('Minimum Spend', 'wp-affiliate')]),
        ];

        return apply_filters('wpaff_create_program_validation_messages', $messages, $this->data);
    }
}
