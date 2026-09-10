<?php

defined("ABSPATH") or exit;

use WPAffiliate\App\Helpers\Updater;

$store_front_hooks = [
    'actions' => [
        // Actualizaciones automaticas desde GitHub (sustituye al validador de licencia remoto).
        'wp_loaded' => ['callable' => [Updater::class, 'init'], 'priority' => 10, 'accepted_args' => 1],
    ],
    'filters' => [],
];

$admin_hooks = [
    'actions' => [],
    'filters' => [],
];

return [
    'store_front_hooks' => $store_front_hooks,
    'admin_hooks' => $admin_hooks
];
