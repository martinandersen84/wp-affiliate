<?php

namespace WPAffiliate\Core\Resources\Program;

defined("ABSPATH") or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Collection;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\CommissionTier;
use WPAffiliate\Core\Models\Program;

class ProgramCommissionTierCollection extends Collection
{
    public function toArray($items, $totalCount, $perPage, $currentPage)
    {
        $data = [];
        foreach ($items as $item) {
            $rateJson = Functions::jsonDecode($item->rate_json ?? null);

            $data[] = [
                "program_id" => $item->program_id,
                "is_expired" => !Program::isValid($item),
                "name" => $item->title,
                'commission_type' => $item->rate_type,
                'commission_tier_info' => CommissionTier::getCommissionTierInfo($item),
                "commission_tier_id" => $item->commission_tier_id,
            ];
        }

        return [
            "total" => $totalCount,
            "per_page" => $perPage,
            "total_pages" => ceil($totalCount / $perPage),
            "current_page" => $currentPage,
            'commission_tiers' => $data
        ];
    }
}

