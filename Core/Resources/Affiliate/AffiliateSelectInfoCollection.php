<?php

namespace WPAffiliate\Core\Resources\Affiliate;

defined("ABSPATH") or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Collection;
use WPAffiliate\Core\Models\Affiliate;

class AffiliateSelectInfoCollection extends Collection
{
    public function toArray($items)
    {
        $data = [];

        foreach ($items as $item) {
            $data[] = [
                'value' => $item->affiliate_id,
                'label' => $item->email,
            ];
        }

        return [
            'affiliates' => $data
        ];
    }
}

