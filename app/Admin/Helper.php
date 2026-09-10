<?php

namespace WPAffiliate\App\Admin;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Transaction;

class Helper
{
    const CAPABILITY = 'manage_woocommerce';

    public static function checkCap()
    {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(__('No tienes permisos para acceder a esta página.', 'wp-affiliate'));
        }
    }

    public static function checkNonce($action)
    {
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], $action)) {
            wp_die(__('Verificación de seguridad fallida.', 'wp-affiliate'));
        }
    }

    public static function notice($message, $type = 'success')
    {
        set_transient('wpaff_notice_' . get_current_user_id(), [
            'message' => $message,
            'type'    => $type,
        ], 30);
    }

    public static function renderNotices()
    {
        $key = 'wpaff_notice_' . get_current_user_id();
        $notice = get_transient($key);

        if (!$notice) {
            return;
        }

        delete_transient($key);

        $class = $notice['type'] === 'error' ? 'notice-error' : 'notice-success';

        printf(
            '<div class="notice %s is-dismissible"><p>%s</p></div>',
            esc_attr($class),
            esc_html($notice['message'])
        );
    }

    /**
     * Saldo disponible del afiliado: creditos menos debitos.
     */
    public static function getAffiliateBalance($affiliateId, $currency = null)
    {
        $currency = $currency ?: Functions::getSelectedCurrency();

        $row = Transaction::query()
            ->select("COALESCE(SUM(CASE WHEN type = 'credit' THEN amount END), 0) - COALESCE(SUM(CASE WHEN type = 'debit' THEN amount END), 0) as balance")
            ->where("affiliate_id = %d", [$affiliateId])
            ->where("currency = %s", [$currency])
            ->first();

        return $row ? (float)$row->balance : 0.0;
    }

    public static function getAffiliateLabel($affiliateId)
    {
        $affiliate = Affiliate::query()->find($affiliateId);

        if (!$affiliate) {
            return '#' . $affiliateId;
        }

        $member = Member::query()->find($affiliate->member_id);

        if (!$member) {
            return '#' . $affiliateId;
        }

        $name = trim($member->first_name . ' ' . $member->last_name);

        return $name ? sprintf('%s (%s)', $name, $member->email) : $member->email;
    }

    public static function getAllAffiliates()
    {
        $affiliateTable = Affiliate::getTableName();
        $memberTable = Member::getTableName();

        return Affiliate::query()
            ->select("{$affiliateTable}.id, {$affiliateTable}.referral_code, {$memberTable}.first_name, {$memberTable}.last_name, {$memberTable}.email")
            ->leftJoin("{$memberTable}", "{$memberTable}.id = {$affiliateTable}.member_id")
            ->orderBy("{$memberTable}.first_name", 'ASC')
            ->get();
    }

    /**
     * URL de una pagina del plugin.
     */
    public static function url($page = '', $args = [])
    {
        $slug = $page ? WPAFF_PLUGIN_SLUG . '-' . $page : WPAFF_PLUGIN_SLUG;
        $url = admin_url('admin.php?page=' . $slug);

        if (!empty($args)) {
            $url = add_query_arg($args, $url);
        }

        return $url;
    }

    public static function formatMoney($amount, $currency = null)
    {
        $currency = $currency ?: Functions::getSelectedCurrency();

        if (function_exists('wc_price')) {
            return wp_strip_all_tags(wc_price($amount, ['currency' => $currency]));
        }

        return number_format((float)$amount, 2) . ' ' . $currency;
    }

    public static function formatDate($value)
    {
        if (empty($value) || $value === '0000-00-00 00:00:00') {
            return '—';
        }

        $timestamp = strtotime($value);

        if (!$timestamp) {
            return esc_html($value);
        }

        return date_i18n(get_option('date_format') . ' H:i', $timestamp);
    }

    /**
     * Etiqueta HTML de estado con color.
     */
    public static function statusBadge($status)
    {
        $labels = [
            'pending'   => __('Pendiente', 'wp-affiliate'),
            'approved'  => __('Aprobada', 'wp-affiliate'),
            'rejected'  => __('Rechazada', 'wp-affiliate'),
            'active'    => __('Activo', 'wp-affiliate'),
            'inactive'  => __('Inactivo', 'wp-affiliate'),
            'draft'     => __('Borrador', 'wp-affiliate'),
            'published' => __('Publicado', 'wp-affiliate'),
            'success'   => __('Completado', 'wp-affiliate'),
            'failed'    => __('Fallido', 'wp-affiliate'),
        ];

        $label = $labels[$status] ?? ucfirst((string)$status);

        return sprintf(
            '<span class="wpaff-badge wpaff-badge--%s">%s</span>',
            esc_attr($status),
            esc_html($label)
        );
    }

    /**
     * Paginacion estandar de WordPress.
     */
    public static function pagination($total, $page, $perPage)
    {
        if ($total <= $perPage) {
            return;
        }

        $totalPages = (int)ceil($total / $perPage);

        echo '<div class="tablenav bottom"><div class="tablenav-pages">';

        printf(
            '<span class="displaying-num">%s</span>',
            esc_html(sprintf(_n('%s elemento', '%s elementos', $total, 'wp-affiliate'), number_format_i18n($total)))
        );

        echo paginate_links([
            'base'      => add_query_arg('paged', '%#%'),
            'format'    => '',
            'prev_text' => '&laquo;',
            'next_text' => '&raquo;',
            'total'     => $totalPages,
            'current'   => $page,
            'type'      => 'plain',
        ]);

        echo '</div></div>';
    }

    /**
     * Lee un parametro GET saneado.
     */
    public static function getParam($key, $default = '')
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return isset($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : $default;
    }

    public static function currentPageNumber()
    {
        return max(1, (int)self::getParam('paged', 1));
    }
}
