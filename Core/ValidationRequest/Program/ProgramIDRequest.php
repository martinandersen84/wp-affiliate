<?php

namespace WPAffiliate\Core\ValidationRequest\Program;

defined("ABSPATH") or exit;

use Cartrabbit\Request\Request;
use Cartrabbit\Request\Validation\FormRequest;
use WPAffiliate\Core\Models\Program;

class ProgramIDRequest implements FormRequest
{
    public function rules(Request $request)
    {
        $rules = [
            'program_id' => ['required'],
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [];
    }
}

