<?php

namespace WPAffiliate\Core\Resources\WC;

defined("ABSPATH") or exit;

use WPAffiliate\App\Collection;

class StateCollection extends Collection
{

    public function toArray($items)
    {
        $data = [];
        foreach ($items as $countryCode => $countryName) {
            $data[] = [
                "value" => $countryCode,
                "label" => $countryName
            ];
        }

        return $data;
    }
}

