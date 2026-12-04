<?php

namespace WPAffiliate\App\Front;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Services\AffiliateUser;
use WPAffiliate\Core\Models\AffiliateCoupon;
use WPAffiliate\Core\Models\CommissionEarning;
use WPAffiliate\Core\Models\CommissionTier;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Order;
use WPAffiliate\Core\Models\Payout;
use WPAffiliate\Core\Models\Program;
use WPAffiliate\Core\Models\Transaction;

defined('ABSPATH') or exit;

/**
 * Consultas del panel «Recompensas» del cliente.
 *
 * Todas las cifras salen de las mismas tablas que usa la administracion, de
 * modo que el afiliado ve exactamente el saldo que ve el comercio.
 */
class RewardsData
{
    /**
     * Afiliado asociado al usuario conectado (o null).
     */
    public static function currentAffiliate()
    {
        static $cache = [];

        $user = wp_get_current_user();

        if (!$user || !$user->ID) {
            return null;
        }

        if (array_key_exists($user->ID, $cache)) {
            return $cache[$user->ID];
        }

        // Por el usuario vinculado, no por el email: WooCommerce deja cambiar el
        // email de la cuenta sin verificarlo (ver AffiliateUser).
        $affiliate = AffiliateUser::affiliateForUser($user->ID);
        $member = $affiliate ? Member::query()->find((int)$affiliate->member_id) : null;

        if ($affiliate && $member) {
            $affiliate->member = $member;
        } else {
            $affiliate = null;
        }

        $cache[$user->ID] = $affiliate ?: null;

        return $cache[$user->ID];
    }

    /**
     * Resumen por divisa: saldo, pendiente, ganado y cobrado.
     *
     * @return array<string, array{balance: float, pending: float, earned: float, paid: float}>
     */
    public static function summary($affiliateId)
    {
        global $wpdb;

        $affiliateId = (int)$affiliateId;
        $tx = Transaction::getTableName();
        $ce = CommissionEarning::getTableName();
        $po = Payout::getTableName();

        $out = [];
        $add = function ($currency, $key, $value) use (&$out) {
            $currency = strtoupper((string)$currency);

            if ($currency === '') {
                return;
            }

            if (!isset($out[$currency])) {
                $out[$currency] = ['balance' => 0.0, 'pending' => 0.0, 'earned' => 0.0, 'paid' => 0.0];
            }

            $out[$currency][$key] += (float)$value;
        };

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nombres de tabla internos
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT currency, SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END) AS total
             FROM `{$tx}` WHERE affiliate_id = %d GROUP BY currency",
            $affiliateId
        ));

        foreach ($rows as $row) {
            $add($row->currency, 'balance', $row->total);
        }

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT commission_currency AS currency, status, SUM(commission_amount) AS total
             FROM `{$ce}` WHERE affiliate_id = %d AND show_commission = 1 AND deleted_at IS NULL
             GROUP BY commission_currency, status",
            $affiliateId
        ));

        foreach ($rows as $row) {
            if ($row->status === CommissionEarning::PENDING) {
                $add($row->currency, 'pending', $row->total);
            } elseif ($row->status === CommissionEarning::APPROVED) {
                $add($row->currency, 'earned', $row->total);
            }
        }

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT currency, SUM(amount) AS total FROM `{$po}`
             WHERE affiliate_id = %d AND deleted_at IS NULL AND status NOT IN ('failed', 'pending')
             GROUP BY currency",
            $affiliateId
        ));
        // phpcs:enable

        foreach ($rows as $row) {
            $add($row->currency, 'paid', $row->total);
        }

        $default = strtoupper(get_woocommerce_currency());

        if (!isset($out[$default])) {
            $out = [$default => ['balance' => 0.0, 'pending' => 0.0, 'earned' => 0.0, 'paid' => 0.0]] + $out;
        } else {
            $out = [$default => $out[$default]] + $out;
        }

        // Divisas secundarias sin ningun importe no aportan nada.
        foreach ($out as $code => $values) {
            if ($code !== $default && abs(array_sum($values)) < 0.005) {
                unset($out[$code]);
            }
        }

        return $out;
    }

    /**
     * Comisiones del afiliado, con el pedido que las genero.
     */
    public static function activity($affiliateId, $page = 1, $perPage = 10)
    {
        global $wpdb;

        $ce = CommissionEarning::getTableName();
        $or = Order::getTableName();
        $offset = max(0, ((int)$page - 1) * (int)$perPage);

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $total = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM `{$ce}` WHERE affiliate_id = %d AND show_commission = 1 AND deleted_at IS NULL",
            (int)$affiliateId
        ));

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT c.id, c.commission_amount, c.commission_currency, c.status, c.type, c.date_created,
                    c.affiliate_note, o.woo_order_id, o.total_amount, o.calculated_total_amount, o.medium
             FROM `{$ce}` c
             LEFT JOIN `{$or}` o ON o.id = c.order_id
             WHERE c.affiliate_id = %d AND c.show_commission = 1 AND c.deleted_at IS NULL
             ORDER BY c.id DESC
             LIMIT %d OFFSET %d",
            (int)$affiliateId,
            (int)$perPage,
            $offset
        ));
        // phpcs:enable

        return [$rows, $total];
    }

    /**
     * Pagos recibidos por el afiliado.
     */
    public static function payouts($affiliateId, $page = 1, $perPage = 10)
    {
        global $wpdb;

        $po = Payout::getTableName();
        $offset = max(0, ((int)$page - 1) * (int)$perPage);

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $total = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM `{$po}` WHERE affiliate_id = %d AND deleted_at IS NULL",
            (int)$affiliateId
        ));

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, amount, currency, payment_source, affiliate_note, status, paid_at, created_at
             FROM `{$po}` WHERE affiliate_id = %d AND deleted_at IS NULL
             ORDER BY id DESC LIMIT %d OFFSET %d",
            (int)$affiliateId,
            (int)$perPage,
            $offset
        ));
        // phpcs:enable

        return [$rows, $total];
    }

    /**
     * Cupones activos del afiliado.
     */
    public static function coupons($affiliateId)
    {
        return AffiliateCoupon::query()
            ->where('affiliate_id = %d', [(int)$affiliateId])
            ->where('deleted_at IS NULL')
            ->orderBy('is_primary', 'DESC')
            ->get();
    }

    /**
     * Condiciones del programa en lenguaje llano:
     *  - lo que gana el afiliado por venta
     *  - lo que ahorra el cliente con su codigo
     */
    public static function terms($affiliate, $coupons)
    {
        $terms = ['program' => '', 'earn' => '', 'discount' => '', 'description' => ''];

        $program = $affiliate->program_id ? Program::query()->find((int)$affiliate->program_id) : null;

        if ($program) {
            $terms['program'] = (string)$program->title;

            $tier = CommissionTier::query()
                ->where('program_id = %d', [(int)$program->id])
                ->where('deleted_at IS NULL')
                ->orderBy('id', 'DESC')
                ->first();

            if ($tier && $tier->base_type === 'simple') {
                $rate = Functions::jsonDecode($tier->rate_json);
                $value = is_array($rate) ? ($rate['value'] ?? null) : null;

                if ($value !== null && $value !== '') {
                    if ($tier->rate_type === 'percentage_per_sale') {
                        /* translators: %s: porcentaje */
                        $terms['earn'] = sprintf(__('%s %% de cada venta', 'wp-affiliate'), self::number($value));
                    } elseif ($tier->rate_type === 'fixed') {
                        /* translators: %s: importe */
                        $terms['earn'] = sprintf(__('%s por venta', 'wp-affiliate'), Functions::formatMoney($value));
                    }
                }
            }
        }

        // Programas con reglas o tramos: se muestra la descripcion del programa,
        // que redacta el comercio.
        if ($terms['earn'] === '' && $program && trim((string)$program->description) !== '') {
            $terms['description'] = trim(wp_strip_all_tags((string)$program->description));
        }

        $coupon = !empty($coupons) ? reset($coupons) : null;

        if ($coupon && (float)$coupon->discount_value > 0) {
            if ($coupon->discount_type === 'percent') {
                /* translators: %s: porcentaje */
                $terms['discount'] = sprintf(__('%s %% de descuento', 'wp-affiliate'), self::number($coupon->discount_value));
            } else {
                /* translators: %s: importe */
                $terms['discount'] = sprintf(__('%s de descuento', 'wp-affiliate'), Functions::formatMoney($coupon->discount_value));
            }
        }

        return $terms;
    }

    private static function number($value)
    {
        $value = (float)$value;

        return (floor($value) == $value)
            ? number_format_i18n($value)
            : number_format_i18n($value, 2);
    }
}
