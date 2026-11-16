<?php

defined("ABSPATH") or exit;

use WPAffiliate\Pro\Controllers\Admin\Hooks\CommissionTierController;
use WPAffiliate\Pro\Controllers\StoreFront\OrderController;
use WPAffiliate\Pro\Helpers\RulesHelper;
use WPAffiliate\Pro\Models\Rules;
use WPAffiliate\Pro\ShortCodes\ShortCodes;
use WPAffiliate\Pro\ValidationRequest\ProgramRequest;

$store_front_hooks = [
    'actions' => [],
    'filters' => [
        'wpaff_get_commission_details_for_tier_based_type' => ['callable' => [CommissionTierController::class, 'getTierBasedAmountDetail'], 'priority' => 10, 'accepted_args' => 4],
        'wpaff_get_commission_details_for_rule_based_type' => ['callable' => [RulesHelper::class, 'calculateCommissions'], 'priority' => 10, 'accepted_args' => 4],
        'wpaff_get_pro_recursive_data_to_store' => ['callable' => [CommissionTierController::class, 'getProRecursiveData'], 'priority' => 10, 'accepted_args' => 2],
        'wpaff_get_tier_based_commission_tier_options' => ['callable' => [CommissionTierController::class, 'getTierBasedCommissionOptions'], 'priority' => 10, 'accepted_args' => 2],
        // Sin atribucion automatica de compras posteriores: solo cuenta si el
        // cliente vuelve a usar el codigo del afiliado (ver Order::isNeedToTrackTheOrder).
        'wpaff_get_active_rules_count' => ['callable' => [Rules::class, 'getActiveRulesCount'], 'priority' => 11, 'accepted_args' => 2],
        'wpaff_calculate_bonus_from_rules' => ['callable' => [RulesHelper::class, 'calculateBonusCommission'], 'priority' => 11, 'accepted_args' => 4],
        'wpaff_get_shortcodes_classes' => ['callable' => [ShortCodes::class, 'getShortCodes'], 'priority' => 10, 'accepted_args' => 2],
        'wpaff_is_product_falls_in_any_rule' => ['callable' => [RulesHelper::class, 'isProductIsValidForAffiliateLink'], 'priority' => 11, 'accepted_args' => 4]
    ]
];

$admin_hooks = [
    'actions' => [],
    'filters' => [
        'wpaff_create_program_validation_rules' => ['callable' => [ProgramRequest::class, 'addCreateRules'], 'priority' => 11, 'accepted_args' => 2],
        'wpaff_create_program_validation_messages' => ['callable' => [ProgramRequest::class, 'addProgramRequestMessages'], 'priority' => 11, 'accepted_args' => 2]
    ]
];

return [
    'store_front_hooks' => $store_front_hooks,
    'admin_hooks' => $admin_hooks
];
