<?php

namespace WPAffiliate\Core\Controllers\Admin\HooksController\WooCommerce;

defined("ABSPATH") or exit;

use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Notifications\Emails\AffiliateApprovedEmail;
use WPAffiliate\App\Notifications\Emails\AffiliateRegisteredEmail;
use WPAffiliate\App\Notifications\Emails\AffiliateRejectedEmail;
use WPAffiliate\App\Notifications\Emails\AffiliateSaleMadeEmail;
use WPAffiliate\App\Notifications\Emails\CommissionApprovedEmail;
use WPAffiliate\App\Notifications\Emails\CommissionRejectedEmail;
use WPAffiliate\App\Notifications\Emails\PaymentProcessedEmail;
use WPAffiliate\App\Notifications\Emails\AffiliateNewSaleMadeEmail;
use WPAffiliate\App\Notifications\Emails\PayoutRequestEmail;

class EmailController
{
    public static function addEmails($emails)
    {
        if (!isset($emails['AffiliateApprovedEmail']) && class_exists(AffiliateApprovedEmail::class)) {
            $emails['AffiliateApprovedEmail'] = new AffiliateApprovedEmail();
        }

        if (!isset($emails['AffiliateRejectedEmail']) && class_exists(AffiliateRejectedEmail::class)) {
            $emails['AffiliateRejectedEmail'] = new AffiliateRejectedEmail();
        }

        if (!isset($emails['AffiliateSaleMadeEmail']) && class_exists(AffiliateSaleMadeEmail::class)) {
            $emails['AffiliateSaleMadeEmail'] = new AffiliateSaleMadeEmail();
        }

        if (!isset($emails['PaymentProcessedEmail']) && class_exists(PaymentProcessedEmail::class)) {
            $emails['PaymentProcessedEmail'] = new PaymentProcessedEmail();
        }

        if (!isset($emails['CommissionApprovedEmail']) && class_exists(CommissionApprovedEmail::class)) {
            $emails['CommissionApprovedEmail'] = new CommissionApprovedEmail();
        }

        if (!isset($emails['CommissionRejectedEmail']) && class_exists(CommissionRejectedEmail::class)) {
            $emails['CommissionRejectedEmail'] = new CommissionRejectedEmail();
        }

        if (!isset($emails['AffiliateRegisteredEmail']) && class_exists(AffiliateRegisteredEmail::class)) {
            $emails['AffiliateRegisteredEmail'] = new AffiliateRegisteredEmail();
        }

        if (!isset($emails['PayoutRequestEmail']) && class_exists(PayoutRequestEmail::class)) {
            $emails['PayoutRequestEmail'] = new PayoutRequestEmail();
        }

        if(!isset($emails['AffiliateNewSaleMadeEmail']) && class_exists(AffiliateNewSaleMadeEmail::class)){
            $emails['AffiliateNewSaleMadeEmail'] = new AffiliateNewSaleMadeEmail();
        }

        return $emails;
    }

    public static function sendAffiliateApprovedEmail($data)
    {
        try {
            \WC_Emails::instance();

            $emails = wc()->mailer()->get_emails();

            if (isset($emails['AffiliateApprovedEmail'])) {
                $emails['AffiliateApprovedEmail']->trigger($data);
            }
        } catch (\Error $error) {
            PluginHelper::logError('Error Occurred While Sending Affiliate Approved Email', [__CLASS__, __FUNCTION__], $error);
        }
    }

    public static function sendAffiliateRejectedEmail($data)
    {
        try {
            \WC_Emails::instance();

            $emails = wc()->mailer()->get_emails();

            if (isset($emails['AffiliateRejectedEmail'])) {
                $emails['AffiliateRejectedEmail']->trigger($data);
            }
        } catch (\Error $error) {
            PluginHelper::logError('Error Occurred While Sending Affiliate Rejected Email', [__CLASS__, __FUNCTION__], $error);
        }
    }

    public static function paymentProcessedEmail($data)
    {
        try {
            \WC_Emails::instance();

            $emails = wc()->mailer()->get_emails();

            if (isset($emails['PaymentProcessedEmail'])) {

                $emails['PaymentProcessedEmail']->trigger($data);
            }
        } catch (\Error $error) {
            PluginHelper::logError('Error Occurred While Sending Payment Processed Email', [__CLASS__, __FUNCTION__], $error);
        }
    }

    public static function commissionApprovedEmail($data)
    {
        try {

            \WC_Emails::instance();

            $emails = wc()->mailer()->get_emails();

            if (isset($emails['CommissionApprovedEmail'])) {

                $emails['CommissionApprovedEmail']->trigger($data);
            }
        } catch (\Error $error) {
            PluginHelper::logError('Error Occurred While Sending Commission Approved Email', [__CLASS__, __FUNCTION__], $error);
        }
    }

    public static function commissionRejectedEmail($data)
    {
        try {
            \WC_Emails::instance();

            $emails = wc()->mailer()->get_emails();

            if (isset($emails['CommissionRejectedEmail'])) {
                $emails['CommissionRejectedEmail']->trigger($data);
            }
        } catch (\Error $error) {
            PluginHelper::logError('Error Occurred While Sending Commission Rejected Email', [__CLASS__, __FUNCTION__], $error);
        }
    }

    public static function affiliateRegisteredEmail($data)
    {
        try {
            \WC_Emails::instance();

            $emails = wc()->mailer()->get_emails();

            if (isset($emails['AffiliateRegisteredEmail'])) {
                $emails['AffiliateRegisteredEmail']->trigger($data);
            }
        } catch (\Error $error) {
            PluginHelper::logError('Error Occurred While Sending Affiliate Registered Email', [__CLASS__, __FUNCTION__], $error);
        }
    }

    public static function newSaleMadeEmail($data, $order_id)
    {
        try {

            \WC_Emails::instance();

            $emails = wc()->mailer()->get_emails();

            if (isset($emails['AffiliateSaleMadeEmail'])) {
                $emails['AffiliateSaleMadeEmail']->trigger($data, $order_id);
            }
        } catch (\Error $error) {
            PluginHelper::logError('Error Occurred While Sending New Sale Made Email to Store Owner', [__CLASS__, __FUNCTION__], $error);
        }
    }
    public static function sendAffiliateNewSaleMadeEmail($data, $order_id)
    {
        try {
            \WC_Emails::instance();

            $emails = wc()->mailer()->get_emails();

            if (isset($emails['AffiliateNewSaleMadeEmail'])) {
                $emails['AffiliateNewSaleMadeEmail']->trigger($data, $order_id);
            }
        } catch (\Error $error) {
            PluginHelper::logError('Error Occurred While Sending Affiliate Rejected Email', [__CLASS__, __FUNCTION__], $error);
        }
    }
}

