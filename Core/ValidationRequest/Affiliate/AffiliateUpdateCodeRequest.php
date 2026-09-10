<?php

namespace WPAffiliate\Core\ValidationRequest\Affiliate;

defined("ABSPATH") or exit;

use WPAffiliate\App\Helpers\WC;
use Cartrabbit\Request\Request;
use Cartrabbit\Request\Validation\FormRequest;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;

class AffiliateUpdateCodeRequest implements FormRequest
{
    public function rules(Request $request)
    {
        $rules = [
            'referral_code' => ['required', 'string_rwt'],
            'affiliate_id' => ['required', 'integer']
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [];
    }
}

