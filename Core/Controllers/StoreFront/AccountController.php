<?php

namespace WPAffiliate\Core\Controllers\StoreFront;

defined("ABSPATH") or exit;

use Error;
use Exception;
use WPAffiliate\App\Helpers\AssetHelper;
use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Helpers\WC;
use WPAffiliate\App\Helpers\WordpressHelper;
use WPAffiliate\App\Hooks\AssetsActions;
use WPAffiliate\App\Route;
use WPAffiliate\Core\Models\CouponPayout;
use WPAffiliate\Core\Resources\Affiliate\AffiliateCommissionCollection;
use WPAffiliate\Core\Resources\Affiliate\AffiliatePayoutCollection;
use WPAffiliate\Core\Resources\Affiliate\AffiliateSalesCollection;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\AffiliateCoupon;
use WPAffiliate\Core\Models\CommissionEarning;
use WPAffiliate\Core\Models\Customer;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Order;
use WPAffiliate\Core\Models\Payout;
use WPAffiliate\Core\Models\Program;

class AccountController
{
    /*
     * La pestaña de Mi cuenta (menu, endpoint y plantillas) vive ahora en
     * App\Front\Rewards. Aqui quedan las consultas que usa la API.
     */

    public static function getSectionFile($section)
    {

        $fileName = 'affiliate-detail.php';
        switch ($section) {
            case 'overview':
                $fileName = 'affiliate-overview.php';
                break;

            case 'sales':
                $fileName = 'affiliate-sales.php';
                break;

            case 'commissions':
                $fileName = 'affiliate-commissions.php';
                break;

            case 'payouts':
                $fileName = 'affiliate-payouts.php';
                break;
        }

        return $fileName;
    }

    public static function getData($section, $affiliate, $selected_currency)
    {
        $data = [];
        switch ($section) {
            case 'overview':
                $data = static::getOverviewData($affiliate, $selected_currency);
                break;

            case 'sales':
                $data = static::getSalesData($affiliate, $selected_currency);
                break;

            case 'commissions':
                $data = static::getCommissionsData($affiliate, $selected_currency);
                break;

            case 'payouts':
                $data = static::getPayoutsData($affiliate, $selected_currency);
                break;
        }

        return $data;
    }

    public static function getSalesData($affiliate, $selectedCurrency)
    {
        try {
            $affiliateId = $affiliate->id;

            $affiliate = Affiliate::find($affiliateId);

            $member = Member::query()->find($affiliate->member_id);

            $rwpCurrency = $selectedCurrency ? $selectedCurrency : get_woocommerce_currency();

            [$perPage, $currentPage] = static::getPaginationQueryParams();

            $orderTable = Order::getTableName();
            $customerTable = Customer::getTableName();
            $memberTable = Member::getTableName();
            $programTable = Program::getTableName();

            $query = Order::query()
                ->select("$orderTable.id as order_id, $orderTable.currency as currency, $orderTable.woo_order_id as woo_order_id, $orderTable.order_status as order_status, $orderTable.medium as medium, $customerTable.id as customer_id, $memberTable.first_name as customer_first_name, 
                    $memberTable.last_name as customer_last_name, $memberTable.email as customer_email, $orderTable.recurring_parent_id as recurring_parent_id, $orderTable.total_amount total_amount, $orderTable.created_at as ordered_at, $programTable.title as program_name, $programTable.id as program_id")
                ->leftJoin($customerTable, "$customerTable.id = $orderTable.customer_id")
                ->leftJoin($memberTable, "$memberTable.id = $customerTable.member_id")
                ->leftJoin($programTable, "$orderTable.program_id = $programTable.id")
                ->where("$orderTable.affiliate_id = %d", [$affiliateId])
                ->where("$orderTable.currency = %s", [$rwpCurrency])
                ->orderBy("$orderTable.id", "DESC");

            $totalCount = $query->count();

            $data = $query
                ->limit($perPage)
                ->offset(($currentPage - 1) * $perPage)
                ->get();

            $data = AffiliateSalesCollection::collection([$data, $affiliate, $member, $totalCount, $perPage, $currentPage], false);

            return $data;
        } catch (Exception | Error $exception) {
            PluginHelper::logError('Error Occurred While Processing', [__CLASS__, __FUNCTION__], $exception);
            return [];
        }
    }

    public static function getCommissionsData($affiliate, $selectedCurrency)
    {
        try {
            $affiliateId = $affiliate->id;

            $rwpCurrency = $selectedCurrency ? $selectedCurrency : get_woocommerce_currency();

            $affiliate = Affiliate::find($affiliateId);

            $orderTable = Order::getTableName();
            $customerTable = Customer::getTableName();
            $memberTable = Member::getTableName();
            $commissionEarningTable = CommissionEarning::getTableName();

            [$perPage, $currentPage] = static::getPaginationQueryParams();

            $query = CommissionEarning::query()
                ->select("$commissionEarningTable.id as commission_id, $commissionEarningTable.commission_currency as currency, $commissionEarningTable.type as commission_type, $orderTable.id as order_id, $orderTable.woo_order_id as woo_order_id, $customerTable.id as customer_id, $memberTable.first_name as customer_first_name, 
                    $memberTable.last_name as customer_last_name, {$memberTable}.email as customer_email, $orderTable.total_amount as order_amount, $orderTable.recurring_parent_id as recurring_parent_id, $commissionEarningTable.commission_amount as commission_amount, $commissionEarningTable.status as commission_status, $commissionEarningTable.date_created as commission_created_at, $orderTable.ordered_at as ordered_at")
                ->leftJoin($orderTable, "$orderTable.id = $commissionEarningTable.order_id")
                ->leftJoin($customerTable, "$customerTable.id = $orderTable.customer_id")
                ->leftJoin($memberTable, "$memberTable.id = $customerTable.member_id")
                ->where("$commissionEarningTable.affiliate_id = %d", [$affiliate->id])
                ->where("$commissionEarningTable.commission_currency = %s", [$rwpCurrency])
                ->where("$commissionEarningTable.show_commission = %d", [1])
                ->groupBy("{$commissionEarningTable}.id")
                ->orderBy("$commissionEarningTable.id", "DESC");


            $totalCount = $query->count();


            $data = $query
                ->limit($perPage)
                ->offset(($currentPage - 1) * $perPage)
                ->get();

            return AffiliateCommissionCollection::collection([$data, $totalCount, $perPage, $currentPage], false);
        } catch (Exception | Error $exception) {
            PluginHelper::logError('Error Occurred While Processing', [__CLASS__, __FUNCTION__], $exception);
            return [];
        }
    }

    public static function getPayoutsData($affiliate, $selectedCurrency)
    {
        try {
            $affiliateId = $affiliate->id;
            [$perPage, $currentPage] = static::getPaginationQueryParams();
            $rwpCurrency = $selectedCurrency ? $selectedCurrency : get_woocommerce_currency();

            $affiliate = Affiliate::find($affiliateId);
            $payoutTable = Payout::getTableName();
            $couponPayoutTable = CouponPayout::getTableName();

            $query = Payout::query()
                ->select("amount, currency, {$payoutTable}.created_at as created_at, affiliate_note, admin_note, payment_source, status, revert_reason, {$payoutTable}.deleted_at as deleted_at,
                    {$couponPayoutTable}.coupon_code
                    ")
                ->leftJoin("{$couponPayoutTable}", "{$couponPayoutTable}.payout_id = {$payoutTable}.id")
                ->where("affiliate_id = %d", [$affiliateId])
                ->where("currency = %s", [$rwpCurrency])
                ->orderBy("$payoutTable.id", "DESC");

            $totalCount = $query->count();

            $data = $query
                ->limit($perPage)
                ->offset(($currentPage - 1) * $perPage)
                ->get();

            return AffiliatePayoutCollection::collection([$data, $affiliate, $totalCount, $perPage, $currentPage], false);
        } catch (Exception | Error $exception) {
            PluginHelper::logError('Error Occurred While Processing', [__CLASS__, __FUNCTION__], $exception);
            return [];
        }
    }

    public static function getOverviewData($affiliate, $selectedCurrency)
    {

        $rwpCurrency = $selectedCurrency ? $selectedCurrency : get_woocommerce_currency();
        $payout = Payout::query()->select('sum(amount) as total_paid, currency')
            ->where("affiliate_id = %d", [$affiliate->id])
            ->where("status NOT IN (%s, %s)", ['failed', 'pending'])
            ->where("currency = %s", [$rwpCurrency])
            ->where("deleted_at is null")
            ->first();

        $commission = CommissionEarning::query()->select("
                            SUM(CASE WHEN status = 'approved' THEN commission_amount ELSE 0 END) as earned_commission,
                            commission_currency as currency
                            ")
            ->where("affiliate_id = %d", [$affiliate->id])
            ->where("commission_currency = %s", [$rwpCurrency])
            ->first();

        $currency = WC::getWcCurrencySymbol();

        $affiliate_coupons = AffiliateCoupon::query()
            ->where("affiliate_id = %d", [$affiliate->id])
            ->where("deleted_at is null")
            ->get();

        $program = Program::query()->find($affiliate->program_id);

        $overview = [
            'total_paid' => $payout->total_paid,
            'total_paid_formatted_amount' => Functions::formatAmount($payout->total_paid, $rwpCurrency),
            'total_earnings' => $commission->earned_commission ?? 0 . ' ',
            'total_earnings_formatted_amount' => Functions::formatAmount($commission->earned_commission ?? 0, $rwpCurrency),
            'commission_balance' => $commissionBalance = $commission->earned_commission - $payout->total_paid,
            'commission_balance_formatted_amount' => Functions::formatAmount($commissionBalance, $rwpCurrency),
            'affiliate_coupons' => $affiliate_coupons ?? [],
            'program' => $program ?? new \stdClass(),
        ];

        return $overview;
    }

    public static function getPaginationData($data)
    {
        if (!isset($data['total']) || !isset($data['per_page']) || !isset($data['current_page'])) {
            return [];
        }

        $total_pages = $data['total_pages'];
        $current_page = $data['current_page'];
        $per_page = $data['per_page'];
        $total = $data['total'];

        $pages = [];

        foreach (range(1, $total_pages) as $index) {
            $link = static::addQueryParamInCurrentURL([
                'current_page' => $index,
                'per_page' => $per_page
            ]);
            $pages[] = ['index' => $index, 'link' => $link];
        }

        return [
            'show_pagination' => $per_page < $total,
            'pages' => $pages,
            'total_pages' => $total_pages,
            'total' => $total,
            'current_page' => $current_page,
            'per_page' => $data['per_page'],
            'previous_page' => ($current_page - 1) ? [
                'index' => $current_page - 1,
                'link' => static::addQueryParamInCurrentURL([
                    'current_page' => $current_page - 1,
                    'per_page' => $per_page
                ])
            ] : null,
            'next_page' => ($current_page) != $total_pages ? [
                'index' => $current_page + 1,
                'link' => static::addQueryParamInCurrentURL([
                    'current_page' => $current_page + 1,
                    'per_page' => $per_page
                ])
            ] : null,
        ];
    }

    public static function addQueryParamInCurrentURL($array)
    {

        $url = WordpressHelper::getCurrentURL();

        $parsedUrl = wp_parse_url($url);

        $queryParams = [];

        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryParams);

            $queryParams = array_merge($queryParams, $array);
        }

        // Rebuild the query string
        return "{$parsedUrl['path']}?" . http_build_query($queryParams);
    }

    private static function getPaginationQueryParams()
    {
        $request = Route::getRequestObject();

        $perPage = $request->get('per_page', 5) ?? 5;

        $currentPage = $request->get('current_page', 1) ?? 1;

        return [$perPage, $currentPage];
    }
}
