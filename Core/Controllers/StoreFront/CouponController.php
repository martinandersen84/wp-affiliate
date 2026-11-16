<?php

namespace WPAffiliate\Core\Controllers\StoreFront;

defined("ABSPATH") or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\WC;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;

class CouponController
{
    public static $billing_email;
    public static $customer_removed_coupon = 'customer_removed_coupon';

    public static function getBillingEmail($post_data)
    {
        parse_str($post_data, $data);

        $billing_email = isset($data['billing_email']) ? $data['billing_email'] : null;

        if (empty($billing_email)) return;

        $referralCode = Functions::isAffiliateCookieSet();

        if (empty($referralCode)) {
            return;
            //check whether the request has affiliate_id cookie and it exists in db
        }

        //        $affiliate = Affiliate::query()->findBy('referral_code', $referralCode);
        //
        //        if (empty($affiliate)) return;
        //
        //        $member = Member::query()->find($affiliate->member_id);
        //
        //        if (empty($member)) return;

        //        if ($member->email == $billing_email) {
        static::$billing_email = $billing_email;
        //        }
    }

    public static function couponRemovedManually($coupon_code)
    {
        $affiliate = \WPAffiliate\App\Services\ReferralCodes::affiliateFromCoupons([$coupon_code]);

        $coupon = new \WC_Coupon($coupon_code);

        if (!$coupon->is_valid()) {
            return;
        }

        if (empty($affiliate)) {
            return;
        }
        WC::setSession(static::$customer_removed_coupon, $coupon_code);
    }

    public static function clearCustomerRemovedCoupon($hook)
    {
        WC::setSession(static::$customer_removed_coupon, null);
    }
}
