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
     * Buscador de productos y variaciones de WooCommerce (varios).
     */
    public static function productSelect($name, array $ids, $id = '')
    {
        printf(
            '<select name="%s" %s class="wc-product-search wpaff-list-select" multiple data-placeholder="%s" data-action="woocommerce_json_search_products_and_variations" aria-label="%s">',
            esc_attr($name),
            $id ? 'id="' . esc_attr($id) . '"' : '',
            esc_attr__('Busca un producto…', 'wp-affiliate'),
            esc_attr__('Productos', 'wp-affiliate')
        );

        foreach ($ids as $productId) {
            $product = wc_get_product($productId);

            // Uno borrado se sigue mostrando: si no, se quitaria al guardar sin avisar.
            printf(
                '<option value="%d" selected>%s</option>',
                (int)$productId,
                esc_html($product ? wp_strip_all_tags($product->get_formatted_name()) : sprintf(__('Producto #%d (no existe)', 'wp-affiliate'), $productId))
            );
        }

        echo '</select>';
    }

    /**
     * Selector de categorias de producto (varias).
     */
    public static function categorySelect($name, array $ids, $id = '')
    {
        static $terms = null;

        if ($terms === null) {
            $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name', 'fields' => 'id=>name']);
            $terms = is_array($terms) ? $terms : [];
        }

        printf(
            '<select name="%s" %s class="wc-enhanced-select wpaff-list-select" multiple data-placeholder="%s" aria-label="%s">',
            esc_attr($name),
            $id ? 'id="' . esc_attr($id) . '"' : '',
            esc_attr__('Elige categorías…', 'wp-affiliate'),
            esc_attr__('Categorías', 'wp-affiliate')
        );

        $missing = array_diff($ids, array_keys($terms));

        foreach ($terms + array_fill_keys($missing, '') as $termId => $label) {
            printf(
                '<option value="%d" %s>%s</option>',
                (int)$termId,
                selected(in_array((int)$termId, $ids, true), true, false),
                esc_html($label !== '' ? $label : sprintf(__('Categoría #%d (no existe)', 'wp-affiliate'), $termId))
            );
        }

        echo '</select>';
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

    /**
     * Selector de divisa para las pantallas con importes agregados.
     * Solo aparece si hay movimientos en mas de una divisa.
     */
    public static function currencySwitcher($page, array $args = [])
    {
        $currencies = Data::currenciesInUse();

        if (count($currencies) < 2) {
            return '';
        }

        $current = Functions::getSelectedCurrency();
        $links = [];

        foreach ($currencies as $code) {
            $links[] = sprintf(
                '<a href="%s" class="wpaff-currency__item%s"%s>%s</a>',
                esc_url(self::url($page, array_merge($args, ['wpaff_currency' => $code]))),
                $code === $current ? ' is-active' : '',
                $code === $current ? ' aria-current="true"' : '',
                esc_html($code)
            );
        }

        return '<span class="wpaff-currency" role="group" aria-label="' . esc_attr__('Divisa', 'wp-affiliate') . '">' . implode('', $links) . '</span>';
    }

    public static function formatMoney($amount, $currency = null)
    {
        $currency = $currency ?: Functions::getSelectedCurrency();

        return Functions::formatMoney($amount, $currency);
    }

    /**
     * @param string $value  Fecha de la base de datos.
     * @param bool   $isUtc  Las fechas del plugin se guardan en UTC; false para
     *                       fechas ya en hora local (p. ej. inicio de programa).
     * @param bool   $withTime
     */
    public static function formatDate($value, $isUtc = true, $withTime = true)
    {
        if (empty($value) || strpos((string)$value, '0000-00-00') === 0) {
            return '—';
        }

        $format = get_option('date_format') . ($withTime ? ' ' . get_option('time_format', 'H:i') : '');

        try {
            $tz = $isUtc ? new \DateTimeZone('UTC') : wp_timezone();
            $date = new \DateTimeImmutable((string)$value, $tz);
        } catch (\Exception $e) {
            return (string)$value;
        }

        return wp_date($format, $date->getTimestamp());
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
