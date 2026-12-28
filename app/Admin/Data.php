<?php

namespace WPAffiliate\App\Admin;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Services\Database;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\AffiliateCoupon;
use WPAffiliate\Core\Models\CommissionEarning;
use WPAffiliate\Core\Models\CommissionTier;
use WPAffiliate\Core\Models\CustomerDiscount;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Order;
use WPAffiliate\Core\Models\Payout;
use WPAffiliate\Core\Models\Program;
use WPAffiliate\Core\Models\Transaction;
use WPAffiliate\Core\Models\Visit;
use WPAffiliate\Pro\Models\Rules;
use WPAffiliate\Pro\Models\RulesMeta;

/**
 * Consultas de lectura para las pantallas del panel.
 */
class Data
{
    /* ------------------------------------------------------------------ */
    /* Dashboard                                                          */
    /* ------------------------------------------------------------------ */

    public static function dashboardSummary()
    {
        $currency = Functions::getSelectedCurrency();

        $commissionTbl = CommissionEarning::getTableName();
        $orderTbl      = Order::getTableName();
        $affiliateTbl  = Affiliate::getTableName();
        $payoutTbl     = Payout::getTableName();

        $pending = CommissionEarning::query()
            ->select("COALESCE(SUM(commission_amount), 0) as total, COUNT(*) as num")
            ->where("status = %s", [CommissionEarning::PENDING])
            ->where("commission_currency = %s", [$currency])
            ->first();

        $approved = CommissionEarning::query()
            ->select("COALESCE(SUM(commission_amount), 0) as total, COUNT(*) as num")
            ->where("status = %s", [CommissionEarning::APPROVED])
            ->where("commission_currency = %s", [$currency])
            ->first();

        $sales = Order::query()
            ->select("COALESCE(SUM(total_amount), 0) as total, COUNT(*) as num")
            ->where("currency = %s", [$currency])
            ->first();

        $affiliates = Affiliate::query()
            ->select("COUNT(*) as num, SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved")
            ->first();

        $paid = Payout::query()
            ->select("COALESCE(SUM(amount), 0) as total, COUNT(*) as num")
            ->where("status = %s", ['success'])
            ->where("currency = %s", [$currency])
            ->first();

        $visits = Visit::query()->select("COUNT(*) as num")->first();

        // Saldo por pagar: creditos menos debitos de todo el sistema.
        $balance = Transaction::query()
            ->select("COALESCE(SUM(CASE WHEN type = 'credit' THEN amount END), 0) - COALESCE(SUM(CASE WHEN type = 'debit' THEN amount END), 0) as total")
            ->where("currency = %s", [$currency])
            ->first();

        return [
            'currency'            => $currency,
            'pending_amount'      => (float)($pending->total ?? 0),
            'pending_count'       => (int)($pending->num ?? 0),
            'approved_amount'     => (float)($approved->total ?? 0),
            'approved_count'      => (int)($approved->num ?? 0),
            'sales_amount'        => (float)($sales->total ?? 0),
            'sales_count'         => (int)($sales->num ?? 0),
            'affiliates_total'    => (int)($affiliates->num ?? 0),
            'affiliates_approved' => (int)($affiliates->approved ?? 0),
            'paid_amount'         => (float)($paid->total ?? 0),
            'paid_count'          => (int)($paid->num ?? 0),
            'visits'              => (int)($visits->num ?? 0),
            'unpaid_balance'      => (float)($balance->total ?? 0),
        ];
    }

    /**
     * Afiliados con mas comisiones aprobadas.
     */
    /**
     * Cifras de actividad reciente para el escritorio.
     */
    public static function recentActivity()
    {
        global $wpdb;

        $currency = Functions::getSelectedCurrency();
        $orders = Order::getTableName();
        $payouts = Payout::getTableName();
        $since = gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS);
        $yearStart = wp_date('Y') . '-01-01 00:00:00';

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $sales = $wpdb->get_row($wpdb->prepare(
            "SELECT COALESCE(SUM(total_amount), 0) AS total, COUNT(*) AS num FROM `{$orders}`
             WHERE currency = %s AND ordered_at >= %s AND order_status NOT IN ('cancelled', 'refunded', 'failed', 'trash')",
            $currency,
            $since
        ));

        $paid = $wpdb->get_row($wpdb->prepare(
            "SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS num FROM `{$payouts}`
             WHERE currency = %s AND status = 'success' AND deleted_at IS NULL AND paid_at >= %s",
            $currency,
            get_gmt_from_date($yearStart)
        ));
        // phpcs:enable

        return [
            'sales_30d_amount' => (float)($sales->total ?? 0),
            'sales_30d_count'  => (int)($sales->num ?? 0),
            'paid_year_amount' => (float)($paid->total ?? 0),
            'paid_year_count'  => (int)($paid->num ?? 0),
        ];
    }

    /**
     * Comisiones pendientes de revisar, de cualquier divisa.
     */
    public static function reviewQueue($limit = 8)
    {
        $ce = CommissionEarning::getTableName();
        $aff = Affiliate::getTableName();
        $mem = Member::getTableName();
        $ord = Order::getTableName();

        return CommissionEarning::query()
            ->select("{$ce}.id, {$ce}.commission_amount, {$ce}.commission_currency, {$ce}.date_created, {$ce}.affiliate_id,
                {$mem}.first_name, {$mem}.last_name, {$mem}.email,
                {$ord}.woo_order_id, {$ord}.order_status, {$ord}.calculated_total_amount, {$ord}.total_amount")
            ->leftJoin($aff, "{$aff}.id = {$ce}.affiliate_id")
            ->leftJoin($mem, "{$mem}.id = {$aff}.member_id")
            ->leftJoin($ord, "{$ord}.id = {$ce}.order_id")
            ->where("{$ce}.status = %s", [CommissionEarning::PENDING])
            ->where("{$ce}.deleted_at IS NULL")
            ->orderBy("{$ce}.id", 'ASC')
            ->limit($limit)
            ->get();
    }

    /**
     * Divisas con movimientos: pedidos, comisiones o saldos.
     */
    public static function currenciesInUse()
    {
        global $wpdb;

        static $cache = null;

        if ($cache !== null) {
            return $cache;
        }

        $orders = Order::getTableName();
        $commissions = CommissionEarning::getTableName();
        $transactions = Transaction::getTableName();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nombres de tabla internos
        $list = $wpdb->get_col("SELECT currency FROM `{$orders}` UNION SELECT commission_currency FROM `{$commissions}` UNION SELECT currency FROM `{$transactions}`");

        $list = array_values(array_unique(array_filter(array_map('strtoupper', (array)$list))));

        $default = get_woocommerce_currency();

        if (!in_array($default, $list, true)) {
            array_unshift($list, $default);
        }

        usort($list, function ($a, $b) use ($default) {
            if ($a === $default) return -1;
            if ($b === $default) return 1;
            return strcmp($a, $b);
        });

        $cache = $list;

        return $cache;
    }

    public static function topAffiliates($limit = 5)
    {
        $commissionTbl = CommissionEarning::getTableName();
        $affiliateTbl  = Affiliate::getTableName();
        $memberTbl     = Member::getTableName();

        return CommissionEarning::query()
            ->select("{$affiliateTbl}.id as affiliate_id, {$memberTbl}.first_name, {$memberTbl}.last_name, {$memberTbl}.email,
                COUNT({$commissionTbl}.id) as num,
                COALESCE(SUM({$commissionTbl}.commission_amount), 0) as total")
            ->leftJoin("{$affiliateTbl}", "{$affiliateTbl}.id = {$commissionTbl}.affiliate_id")
            ->leftJoin("{$memberTbl}", "{$memberTbl}.id = {$affiliateTbl}.member_id")
            ->where("{$commissionTbl}.status = %s", [CommissionEarning::APPROVED])
            ->where("{$commissionTbl}.commission_currency = %s", [Functions::getSelectedCurrency()])
            ->groupBy("{$affiliateTbl}.id")
            ->orderBy('total', 'DESC')
            ->limit($limit)
            ->get();
    }

    public static function recentOrders($limit = 8)
    {
        return self::listOrders([], 1, $limit)[0];
    }

    /* ------------------------------------------------------------------ */
    /* Afiliados                                                          */
    /* ------------------------------------------------------------------ */

    public static function listAffiliates($filters = [], $page = 1, $perPage = 30)
    {
        $affTbl     = Affiliate::getTableName();
        $memTbl     = Member::getTableName();
        $programTbl = Program::getTableName();
        $txTbl      = Transaction::getTableName();

        $currency = Functions::getSelectedCurrency();

        $query = Affiliate::query()
            ->select("{$affTbl}.*, {$memTbl}.first_name, {$memTbl}.last_name, {$memTbl}.email,
                {$programTbl}.title as program_name,
                (COALESCE(SUM(CASE WHEN {$txTbl}.type='credit' THEN {$txTbl}.amount END),0)
                 - COALESCE(SUM(CASE WHEN {$txTbl}.type='debit' THEN {$txTbl}.amount END),0)) as balance")
            ->leftJoin("{$memTbl}", "{$memTbl}.id = {$affTbl}.member_id")
            ->leftJoin("{$programTbl}", "{$programTbl}.id = {$affTbl}.program_id")
            ->leftJoin("{$txTbl}", "{$txTbl}.affiliate_id = {$affTbl}.id AND {$txTbl}.currency = '" . esc_sql($currency) . "'")
            ->groupBy("{$affTbl}.id")
            ->orderBy("{$affTbl}.id", 'DESC');

        if (!empty($filters['status'])) {
            $query->where("{$affTbl}.status = %s", [$filters['status']]);
        }

        if (!empty($filters['search'])) {
            $s = '%' . $filters['search'] . '%';
            $query->where(
                "({$memTbl}.first_name LIKE %s OR {$memTbl}.last_name LIKE %s OR {$memTbl}.email LIKE %s OR {$affTbl}.referral_code LIKE %s)",
                [$s, $s, $s, $s]
            );
        }

        $total = $query->count();
        $rows = $query->limit($perPage)->offset(($page - 1) * $perPage)->get();

        return [$rows, $total, $currency];
    }

    public static function affiliateStatusCounts()
    {
        $affTbl = Affiliate::getTableName();

        $rows = Affiliate::query()
            ->select("status, COUNT(*) as total")
            ->groupBy("{$affTbl}.status")
            ->get();

        $counts = ['' => 0];

        foreach ($rows as $row) {
            $counts[$row->status] = (int)$row->total;
            $counts[''] += (int)$row->total;
        }

        return $counts;
    }

    public static function getAffiliate($id)
    {
        $affTbl     = Affiliate::getTableName();
        $memTbl     = Member::getTableName();
        $programTbl = Program::getTableName();

        return Affiliate::query()
            ->select("{$affTbl}.*, {$memTbl}.first_name, {$memTbl}.last_name, {$memTbl}.email, {$programTbl}.title as program_name")
            ->leftJoin("{$memTbl}", "{$memTbl}.id = {$affTbl}.member_id")
            ->leftJoin("{$programTbl}", "{$programTbl}.id = {$affTbl}.program_id")
            ->where("{$affTbl}.id = %d", [(int)$id])
            ->first();
    }

    public static function affiliateCoupons($affiliateId)
    {
        return AffiliateCoupon::query()
            ->where("affiliate_id = %d", [(int)$affiliateId])
            ->get();
    }

    /* ------------------------------------------------------------------ */
    /* Pedidos                                                            */
    /* ------------------------------------------------------------------ */

    public static function listOrders($filters = [], $page = 1, $perPage = 30)
    {
        $orderTbl = Order::getTableName();
        $affTbl   = Affiliate::getTableName();
        $memTbl   = Member::getTableName();

        $query = Order::query()
            ->select("{$orderTbl}.*, {$memTbl}.first_name, {$memTbl}.last_name, {$memTbl}.email")
            ->leftJoin("{$affTbl}", "{$affTbl}.id = {$orderTbl}.affiliate_id")
            ->leftJoin("{$memTbl}", "{$memTbl}.id = {$affTbl}.member_id")
            ->orderBy("{$orderTbl}.id", 'DESC');

        if (!empty($filters['affiliate_id'])) {
            $query->where("{$orderTbl}.affiliate_id = %d", [(int)$filters['affiliate_id']]);
        }

        if (!empty($filters['medium'])) {
            $query->where("{$orderTbl}.medium = %s", [$filters['medium']]);
        }

        if (!empty($filters['search'])) {
            $s = '%' . $filters['search'] . '%';
            $query->where(
                "({$orderTbl}.woo_order_id LIKE %s OR {$memTbl}.first_name LIKE %s OR {$memTbl}.last_name LIKE %s OR {$memTbl}.email LIKE %s)",
                [$s, $s, $s, $s]
            );
        }

        $total = $query->count();
        $rows = $query->limit($perPage)->offset(($page - 1) * $perPage)->get();

        return [$rows, $total];
    }

    /* ------------------------------------------------------------------ */
    /* Programas                                                          */
    /* ------------------------------------------------------------------ */

    public static function listPrograms($includeDeleted = false)
    {
        $programTbl = Program::getTableName();
        $tierTbl    = CommissionTier::getTableName();
        $affTbl     = Affiliate::getTableName();

        $query = Program::query()
            ->select("{$programTbl}.*, {$tierTbl}.rate_type, {$tierTbl}.base_type, {$tierTbl}.rate_json,
                (SELECT COUNT(*) FROM {$affTbl} WHERE {$affTbl}.program_id = {$programTbl}.id) as affiliates_count")
            ->leftJoin("{$tierTbl}", "{$tierTbl}.program_id = {$programTbl}.id")
            ->groupBy("{$programTbl}.id")
            ->orderBy("{$programTbl}.id", 'DESC');

        if (!$includeDeleted) {
            $query->where("{$programTbl}.deleted_at IS NULL");
        }

        return $query->get();
    }

    /**
     * Cuenta lo que depende de un programa, para avisar antes de borrarlo.
     */
    public static function programDependencies($programId)
    {
        $programId = (int)$programId;

        $affiliates = Affiliate::query()->where("program_id = %d", [$programId])->count();
        $commissions = CommissionEarning::query()->where("program_id = %d", [$programId])->count();
        $orders = Order::query()->where("program_id = %d", [$programId])->count();

        return [
            'affiliates'  => (int)$affiliates,
            'commissions' => (int)$commissions,
            'orders'      => (int)$orders,
            'total'       => (int)$affiliates + (int)$commissions + (int)$orders,
        ];
    }

    /**
     * Borrado definitivo de un programa. El modelo solo hace soft delete,
     * asi que aqui se ejecuta el DELETE real junto con su comision, reglas y descuento.
     */
    public static function deleteProgramPermanently($programId)
    {
        global $wpdb;

        $programId = (int)$programId;

        $deps = self::programDependencies($programId);

        if ($deps['total'] > 0) {
            return [false, sprintf(
                __('No se puede borrar: el programa tiene %1$d afiliados, %2$d comisiones y %3$d pedidos asociados.', 'wp-affiliate'),
                $deps['affiliates'],
                $deps['commissions'],
                $deps['orders']
            )];
        }

        $program = Program::query()->find($programId);

        if (!$program) {
            return [false, __('Programa no encontrado', 'wp-affiliate')];
        }

        Database::beginTransaction();

        try {
            $tierTable = CommissionTier::getTableName();
            $programTable = Program::getTableName();

            $wpdb->query($wpdb->prepare("DELETE FROM {$tierTable} WHERE program_id = %d", $programId));
            $wpdb->query($wpdb->prepare('DELETE FROM ' . CustomerDiscount::getTableName() . ' WHERE program_id = %d', $programId));
            $wpdb->query($wpdb->prepare('DELETE FROM ' . RulesMeta::getTableName() . ' WHERE rule_id IN (SELECT id FROM ' . Rules::getTableName() . ' WHERE program_id = %d)', $programId));
            $wpdb->query($wpdb->prepare('DELETE FROM ' . Rules::getTableName() . ' WHERE program_id = %d', $programId));
            $wpdb->query($wpdb->prepare("DELETE FROM {$programTable} WHERE id = %d", $programId));

            Database::commit();

            return [true, __('Programa eliminado definitivamente', 'wp-affiliate')];
        } catch (\Throwable $e) {
            Database::rollBack();

            return [false, $e->getMessage()];
        }
    }
}
