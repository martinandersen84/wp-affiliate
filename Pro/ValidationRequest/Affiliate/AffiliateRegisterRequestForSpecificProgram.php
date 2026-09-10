<?php

namespace WPAffiliate\Pro\ValidationRequest\Affiliate;

defined("ABSPATH") or exit;

use Cartrabbit\Request\Request;
use Cartrabbit\Request\Validation\FormRequest;
use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\Core\Models\Program;

class AffiliateRegisterRequestForSpecificProgram implements FormRequest
{
    public function rules(Request $request)
    {
        $data = $request->all();

        $rules = [
            'program_id' => ['required', 'numeric'],
            'first_name' => ['required'],
            'last_name' => ['required'],
            'email' => ['is_affiliate_email_already_exists', 'required', 'email'],
        ];


        if (!empty($data['program_id'])) {
            $program_id = $data['program_id'];
            $program = Program::query()->find($program_id);

            $custom_affiliate_fields = Functions::jsonDecode($program->custom_affiliate_fields);
            $fields = $custom_affiliate_fields['fields'];

            foreach ($fields as $field) {
                if (($field['is_important'] ?? false) && !(in_array($field['field_name'], ['first_name', 'last_name', 'email']))) {
                    $rules[$field['field_name']] = ['required'];
                }
            }
        }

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
            'program_id.required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Program', 'wp-affiliate')]),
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
