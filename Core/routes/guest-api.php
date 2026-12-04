<?php

//All routes actions will be performed in Route::handleGuestRequest method.

defined("ABSPATH") or exit;

use WPAffiliate\Core\Controllers\Admin\WcController;
use WPAffiliate\Core\Controllers\StoreFront\CustomerController;
use WPAffiliate\Core\Controllers\StoreFront\RegisterController;

// Quitada 'update_affiliate' (MenuController): sin sesion ni nonce, dejaba
// cambiar el email de cobro y los datos de cualquier afiliado. El afiliado
// edita sus datos desde Mi cuenta > Recompensas (App\Front\Rewards).
return [
    'capture_customer_visit' => ['callable' => [CustomerController::class, 'captureVisit']],
    'new_affiliate_registration' => ['callable' => [RegisterController::class, 'newAffiliateRequest']],
    'get_wc_states_for_store_front' => ['callable' => [WcController::class, 'getWcStates']],
];
