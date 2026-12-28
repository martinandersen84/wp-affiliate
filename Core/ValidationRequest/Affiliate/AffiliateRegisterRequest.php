<?php

namespace WPAffiliate\Core\ValidationRequest\Affiliate;

defined("ABSPATH") or exit;

use Cartrabbit\Request\Request;
use Cartrabbit\Request\Validation\FormRequest;

class AffiliateRegisterRequest implements FormRequest
{
    public function rules(Request $request)
    {
        $rules = [
            'first_name' => ['required'],
            'last_name' => ['required'],
            'email' => ['required', 'email', 'is_affiliate_email_already_exists'],
            'phone_number' => ['required'],
            'country' => ['required'],
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'first_name.required' => __('Escribe tu nombre.', 'wp-affiliate'),
            'last_name.required' => __('Escribe tus apellidos.', 'wp-affiliate'),
            'phone_number.required' => __('Escribe tu teléfono.', 'wp-affiliate'),
            'country.required' => __('Elige tu país.', 'wp-affiliate'),
            'email.required' => __('Escribe tu email.', 'wp-affiliate'),
            'email.email' => __('Ese email no es válido.', 'wp-affiliate'),
            'email.is_affiliate_email_already_exists' => __('Ya hay un afiliado con ese email.', 'wp-affiliate'),
        ];
    }
}
