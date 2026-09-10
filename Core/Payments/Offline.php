<?php

namespace WPAffiliate\Core\Payments;

defined('ABSPATH') or exit;

use WPAffiliate\Core\Models\Payout;
use WPAffiliate\Core\Models\Transaction;

class Offline extends WPAffPayment
{
    protected $payout = null;

    public static function addOfflinePayment($paymentMethods)
    {
        $paymentMethods['manual'] = new self();

        return $paymentMethods;
    }

    public function getPaymentSource()
    {
        return [
            'name' => __('Manual', 'wp-affiliate'),
            'value' => 'manual',
            'label' => __('Offline Payment', 'wp-affiliate'),
            'description' => __('Offline payment methods are ways to pay, that do not require a credit card or a traditional payment gateway', 'wp-affiliate'),
            'disabled' => true
        ];
    }

    /**
     * @param $payout
     * @return void
     */
    public function process($payout_ids)
    {
        foreach ($payout_ids as $payout_id) {
            true ? $this->paymentSucceeded($payout_id, []) : $this->paymentFailed($payout_id, []);
        }
    }
}
