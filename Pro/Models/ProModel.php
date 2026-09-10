<?php

namespace WPAffiliate\Pro\Models;

defined("ABSPATH") or exit;

use WPAffiliate\App\Model;

class ProModel extends Model
{

    public function createTable()
    {
        // TODO: Implement createTable() method.
    }

    public static function getProModels($models)
    {
        return array_merge($models, [
            Rules::class,
            RulesMeta::class,
            RulesCommissionDetail::class,
        ]);
    }
}
