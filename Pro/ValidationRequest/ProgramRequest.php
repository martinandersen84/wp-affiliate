<?php

namespace WPAffiliate\Pro\ValidationRequest;

defined("ABSPATH") or exit;

class ProgramRequest
{

    public static function addCreateRules($rules, $data)
    {
        if (isset($data['commission_type']) && $data['commission_type'] == 'advanced' && !empty($data['commission_sub_type']) && $data['commission_sub_type'] == 'tier_based') {
            $rules['commission_type_options.tier_based_options'] = ['required', 'array'];
            $rules['commission_type_options.tier_based_options.based_on'] = ['required', ['in', ['total_sales_amount', 'number_of_sales_count', 'number_of_referrals']]];
            $rules['commission_type_options.tier_based_options.type'] = ['required', ['in', ['fixed', 'percentage']]];

            if (isset($data['commission_type_options']['tier_based_options']['ranges'])) {
                $ranges = $data['commission_type_options']['tier_based_options']['ranges'];

                foreach ($ranges as $index => $range) {
                    $rules["commission_type_options.tier_based_options.ranges.{$index}"] = ['required', 'array'];
                    //                    $rules["commission_type_options.tier_based_options.ranges.{$index}.type"] = ['required', ['in', ['percentage', 'fixed']]];
                    if (isset($data['commission_type_options']['tier_based_options']['based_on']) && $data['commission_type_options']['tier_based_options']['based_on'] == 'total_sales_amount') {
                        $rules["commission_type_options.tier_based_options.ranges.{$index}.currency"] = ['required', 'array'];
                        $rules["commission_type_options.tier_based_options.ranges.{$index}.currency.label"] = ['required'];
                        $rules["commission_type_options.tier_based_options.ranges.{$index}.currency.value"] = ['required'];
                    }

                    $rules["commission_type_options.tier_based_options.ranges.{$index}.condition"] = ['required', 'numeric', ['min', 1]];
                    $rules["commission_type_options.tier_based_options.ranges.{$index}.value"] = ['required', 'numeric', ['min', 1]];
                }
            }
        }

        return $rules;
    }

    public static function addProgramRequestMessages($messages, $data)
    {
        $messages = array_merge($messages, [
            'commission_type_options.tier_based_options.based_on.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Based On', 'wp-affiliate')]),
            'commission_type_options.tier_based_options.type.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Type', 'wp-affiliate')]),
        ]);

        if (isset($data['commission_type_options']['tier_based_options']['ranges'])) {
            $ranges = $data['commission_type_options']['tier_based_options']['ranges'];

            foreach ($ranges as $index => $range) {
                $messages["commission_type_options.tier_based_options.ranges.{$index}.required"] = vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('This Field', 'wp-affiliate')]);
                if (isset($data['commission_type_options']['tier_based_options']['based_on']) && $data['commission_type_options']['tier_based_options']['based_on'] == 'total_sales_amount') {
                    $messages["commission_type_options.tier_based_options.ranges.{$index}.currency.required"] = vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Currency', 'wp-affiliate')]);
                    $messages["commission_type_options.tier_based_options.ranges.{$index}.currency.label.required"] = vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Currency Label', 'wp-affiliate')]);
                    $messages["commission_type_options.tier_based_options.ranges.{$index}.currency.value.required"] = vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Currency Value', 'wp-affiliate')]);
                }

                $messages["commission_type_options.tier_based_options.ranges.{$index}.condition.required"] = vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Condition', 'wp-affiliate')]);
                $messages["commission_type_options.tier_based_options.ranges.{$index}.value.required"] = vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Value', 'wp-affiliate')]);
            }
        }

        return $messages;
    }
}
