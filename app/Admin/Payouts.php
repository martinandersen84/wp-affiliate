<?php

namespace WPAffiliate\App\Admin;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\WC;
use WPAffiliate\App\Services\Database;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Payout;
use WPAffiliate\Core\Models\Transaction;

/**
 * Pagos a afiliados.
 */
class Payouts
{
    /**
     * Registra un pago manual ya realizado (transferencia, Bizum, etc.),
     * descuenta el importe del balance y avisa al afiliado.
     */
    public static function recordManual(array $data)
    {
        Database::beginTransaction();

        try {
            $affiliateId = (int)$data['affiliate_id'];
            $amount      = (float)$data['amount'];
            $adminNote   = $data['admin_note'] ?? '';
            $affNote     = $data['affiliate_note'] ?? '';
            $currency    = $data['currency'] ?: Functions::getSelectedCurrency();
            $sendEmail   = !empty($data['send_email']);

            $affiliate = Affiliate::query()->find($affiliateId);

            if (!$affiliate) {
                throw new \Exception(__('Afiliado no encontrado', 'wp-affiliate'));
            }

            if ($amount <= 0) {
                throw new \Exception(__('El importe debe ser mayor que 0', 'wp-affiliate'));
            }

            $balance = Helper::getAffiliateBalance($affiliateId, $currency);

            if ($amount > $balance + 0.001) {
                throw new \Exception(sprintf(
                    __('El importe (%1$s) supera el saldo pendiente del afiliado (%2$s)', 'wp-affiliate'),
                    Helper::formatMoney($amount, $currency),
                    Helper::formatMoney($balance, $currency)
                ));
            }

            Payout::query()->create([
                'amount'         => $amount,
                'payment_source' => 'manual',
                'affiliate_note' => $affNote,
                'admin_note'     => $adminNote,
                'currency'       => $currency,
                'paid_at'        => Functions::currentUTCTime(),
                'affiliate_id'   => $affiliateId,
                'status'         => 'success',
                'paid_by'        => get_current_user_id(),
                'created_at'     => Functions::currentUTCTime(),
                'updated_at'     => Functions::currentUTCTime(),
            ]);

            $payoutId = Payout::query()->lastInsertedId();

            Transaction::query()->create([
                'affiliate_id'         => $affiliateId,
                'type'                 => Transaction::DEBIT,
                'currency'             => $currency,
                'amount'               => $amount,
                'system_note'          => "Manual Payout #{$payoutId}",
                'transactionable_id'   => $payoutId,
                'transactionable_type' => 'payout',
                'created_at'           => Functions::currentUTCTime(),
            ]);

            if ($sendEmail && Settings::get('email_settings.affiliate_emails.payment_processed')) {
                self::sendPaymentEmail($affiliate, $amount, $affNote);
            }

            Database::commit();

            return [true, $payoutId, __('Pago manual registrado correctamente', 'wp-affiliate')];
        } catch (\Throwable $e) {
            Database::rollBack();

            return [false, null, $e->getMessage()];
        }
    }

    private static function sendPaymentEmail($affiliate, $amount, $affNote)
    {
        $member = Member::query()->find($affiliate->member_id);

        if (!$member) {
            return;
        }

        do_action('wpaff_payment_processed_email', [
            'first_name'             => $member->first_name,
            'last_name'              => $member->last_name,
            'email'                  => $member->email,
            'referral_code'          => $affiliate->referral_code,
            'referral_link'          => Affiliate::getReferralCodeURL($affiliate),
            'amount'                 => $amount,
            'currency'               => WC::getWcCurrencySymbol(),
            'payment_source'         => 'Manual',
            'coupon_code'            => null,
            'payout_date'            => Functions::utcToWPTime(Functions::currentUTCTime()),
            'payout_affiliate_notes' => $affNote,
        ]);
    }

    /**
     * Afiliados con saldo pendiente de pago.
     */
    public static function listPending($search = '', $page = 1, $perPage = 30)
    {
        $affTbl = Affiliate::getTableName();
        $memTbl = Member::getTableName();
        $txTbl  = Transaction::getTableName();

        $currency = Functions::getSelectedCurrency();

        $query = Affiliate::query()
            ->select("{$affTbl}.id as affiliate_id, {$memTbl}.first_name, {$memTbl}.last_name, {$memTbl}.email,
                {$affTbl}.payment_email,
                (COALESCE(SUM(CASE WHEN {$txTbl}.type='credit' THEN {$txTbl}.amount END),0)
                 - COALESCE(SUM(CASE WHEN {$txTbl}.type='debit' THEN {$txTbl}.amount END),0)) as balance")
            ->leftJoin("{$memTbl}", "{$memTbl}.id = {$affTbl}.member_id")
            ->leftJoin("{$txTbl}", "{$txTbl}.affiliate_id = {$affTbl}.id AND {$txTbl}.currency = '" . esc_sql($currency) . "'")
            ->groupBy("{$affTbl}.id")
            ->having("balance > 0")
            ->orderBy('balance', 'DESC');

        if ($search) {
            $s = '%' . $search . '%';
            $query->where("({$memTbl}.first_name LIKE %s OR {$memTbl}.last_name LIKE %s OR {$memTbl}.email LIKE %s)", [$s, $s, $s]);
        }

        $total = $query->count();
        $rows = $query->limit($perPage)->offset(($page - 1) * $perPage)->get();

        return [$rows, $total, $currency];
    }

    /**
     * Historial de pagos.
     */
    public static function listHistory($page = 1, $perPage = 30, $source = '')
    {
        $payTbl = Payout::getTableName();
        $affTbl = Affiliate::getTableName();
        $memTbl = Member::getTableName();

        $query = Payout::query()
            ->select("{$payTbl}.*, {$memTbl}.first_name, {$memTbl}.last_name, {$memTbl}.email")
            ->leftJoin("{$affTbl}", "{$affTbl}.id = {$payTbl}.affiliate_id")
            ->leftJoin("{$memTbl}", "{$memTbl}.id = {$affTbl}.member_id")
            ->orderBy("{$payTbl}.id", 'DESC');

        if ($source) {
            $query->where("{$payTbl}.payment_source = %s", [$source]);
        }

        $total = $query->count();
        $rows = $query->limit($perPage)->offset(($page - 1) * $perPage)->get();

        return [$rows, $total];
    }
}
