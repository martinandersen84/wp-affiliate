<?php

namespace WPAffiliate\App\Front;

use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\Affiliate;

defined('ABSPATH') or exit;

/**
 * Pestaña «Recompensas» en Mi cuenta de WooCommerce.
 *
 * Se registra como un endpoint nativo de WooCommerce (titulo, menu, URL y
 * plantilla), con marcado de WooCommerce para que herede el estilo del tema.
 * Las plantillas se pueden sobrescribir desde el tema en
 * {tema}/wp-affiliate/rewards/*.php
 */
class Rewards
{
    /**
     * Identificador interno del endpoint (clave de WooCommerce y clase CSS del menu).
     */
    const KEY = 'rewards';

    /**
     * Slug que usaba el plugin original; se redirige al nuevo.
     */
    const LEGACY_SLUG = 'wp-affiliate';
    const LEGACY_KEY = 'rewards-legacy';

    const PER_PAGE = 10;

    public static function init()
    {
        add_filter('woocommerce_get_query_vars', [__CLASS__, 'queryVars']);
        add_filter('woocommerce_account_menu_items', [__CLASS__, 'menuItems'], 20);
        add_filter('woocommerce_endpoint_' . self::KEY . '_title', [__CLASS__, 'label']);
        add_action('woocommerce_account_' . self::KEY . '_endpoint', [__CLASS__, 'render']);
        add_action('init', [__CLASS__, 'maybeFlushRewrites'], 99);
        add_action('template_redirect', [__CLASS__, 'handleRequest']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue']);
    }

    /* ------------------------------------------------------------------ */
    /* Configuracion                                                      */
    /* ------------------------------------------------------------------ */

    public static function slug()
    {
        $slug = sanitize_title((string)Settings::get('account_settings.endpoint', ''));

        return apply_filters('wpaff_affiliate_get_endpoint_name', $slug ?: 'recompensas');
    }

    public static function label()
    {
        $label = trim((string)Settings::get('account_settings.label', ''));

        return apply_filters('wpaff_rewards_label', $label ?: __('Recompensas', 'wp-affiliate'));
    }

    public static function url($args = [])
    {
        $url = wc_get_account_endpoint_url(self::KEY);

        return $args ? add_query_arg($args, $url) : $url;
    }

    public static function queryVars($vars)
    {
        $vars[self::KEY] = self::slug();

        if (self::slug() !== self::LEGACY_SLUG) {
            $vars[self::LEGACY_KEY] = self::LEGACY_SLUG;
        }

        return $vars;
    }

    /**
     * Las reglas de reescritura solo se regeneran cuando cambia el slug.
     */
    public static function maybeFlushRewrites()
    {
        $signature = self::slug() . '|' . WPAFF_VERSION;

        if (get_option('wpaff_rewards_rewrite') !== $signature) {
            flush_rewrite_rules(false);
            update_option('wpaff_rewards_rewrite', $signature, true);
        }
    }

    /* ------------------------------------------------------------------ */
    /* Menu de Mi cuenta                                                  */
    /* ------------------------------------------------------------------ */

    public static function menuItems($items)
    {
        unset($items[self::LEGACY_KEY]);

        $affiliate = RewardsData::currentAffiliate();

        if (!$affiliate || $affiliate->status === 'rejected') {
            unset($items[self::KEY]);

            return $items;
        }

        $new = [];
        $inserted = false;

        foreach ($items as $key => $label) {
            if ($key === 'customer-logout' && !$inserted) {
                $new[self::KEY] = self::label();
                $inserted = true;
            }

            $new[$key] = $label;
        }

        if (!$inserted) {
            $new[self::KEY] = self::label();
        }

        return $new;
    }

    /* ------------------------------------------------------------------ */
    /* Peticiones                                                         */
    /* ------------------------------------------------------------------ */

    public static function handleRequest()
    {
        global $wp;

        if (!is_user_logged_in()) {
            return;
        }

        // Enlaces antiguos (/mi-cuenta/wp-affiliate/) a la nueva pestaña.
        if (isset($wp->query_vars[self::LEGACY_KEY])) {
            wp_safe_redirect(self::url(), 301);
            exit;
        }

        if (!isset($wp->query_vars[self::KEY])) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- se verifica abajo
        if (empty($_POST['wpaff_rewards_action'])) {
            return;
        }

        $affiliate = RewardsData::currentAffiliate();

        if (!$affiliate || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), 'wpaff_rewards_details')) {
            wc_add_notice(__('No se han podido guardar los cambios. Vuelve a intentarlo.', 'wp-affiliate'), 'error');
            wp_safe_redirect(self::url(['view' => 'details']));
            exit;
        }

        $email = sanitize_email(wp_unslash($_POST['payment_email'] ?? ''));

        if (!empty($_POST['payment_email']) && !is_email($email)) {
            wc_add_notice(__('Introduce un email válido para recibir los pagos.', 'wp-affiliate'), 'error');
            wp_safe_redirect(self::url(['view' => 'details']));
            exit;
        }

        Affiliate::query()->update(
            ['payment_email' => $email ?: null],
            ['id' => (int)$affiliate->id]
        );

        wc_add_notice(__('Datos de cobro guardados.', 'wp-affiliate'));
        wp_safe_redirect(self::url(['view' => 'details']));
        exit;
    }

    public static function enqueue()
    {
        if (!function_exists('is_wc_endpoint_url') || !is_wc_endpoint_url(self::KEY)) {
            return;
        }

        wp_enqueue_style('wpaff-rewards', WPAFF_PLUGIN_URL . 'resources/css/rewards.css', [], WPAFF_VERSION);
        wp_enqueue_script('wpaff-rewards', WPAFF_PLUGIN_URL . 'resources/scripts/rewards.js', [], WPAFF_VERSION, true);
        wp_localize_script('wpaff-rewards', 'wpaffRewards', [
            'copied' => __('Copiado', 'wp-affiliate'),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Render                                                             */
    /* ------------------------------------------------------------------ */

    public static function views()
    {
        return apply_filters('wpaff_rewards_views', [
            'activity' => __('Actividad', 'wp-affiliate'),
            'payouts'   => __('Pagos', 'wp-affiliate'),
            'details'   => __('Datos de cobro', 'wp-affiliate'),
        ]);
    }

    public static function render()
    {
        $affiliate = RewardsData::currentAffiliate();

        if (!$affiliate) {
            return;
        }

        $base = [
            'affiliate' => $affiliate,
            'member'    => $affiliate->member,
            'label'     => self::label(),
        ];

        if ($affiliate->status !== 'approved') {
            self::template('pending.php', $base);

            return;
        }

        $views = self::views();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $view = isset($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : 'activity';
        $view = isset($views[$view]) ? $view : 'activity';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['pg']) ? max(1, (int)$_GET['pg']) : 1;

        $coupons = RewardsData::coupons($affiliate->id);

        $vars = $base + [
            'summary'      => RewardsData::summary($affiliate->id),
            'coupons'      => $coupons,
            'terms'        => RewardsData::terms($affiliate, $coupons),
            'referralLink' => Affiliate::getReferralCodeURL($affiliate),
            'views'        => $views,
            'view'         => $view,
            'page'         => $page,
            'perPage'      => self::PER_PAGE,
            'rows'         => [],
            'total'        => 0,
        ];

        if ($view === 'activity') {
            [$vars['rows'], $vars['total']] = RewardsData::activity($affiliate->id, $page, self::PER_PAGE);
        } elseif ($view === 'payouts') {
            [$vars['rows'], $vars['total']] = RewardsData::payouts($affiliate->id, $page, self::PER_PAGE);
        }

        self::template('dashboard.php', $vars);
    }

    public static function template($name, array $vars)
    {
        wc_get_template(
            'rewards/' . $name,
            $vars,
            WPAFF_TEMPLATE_OVERRIDE_DIR_PATH,
            WPAFF_PLUGIN_PATH . 'resources/templates/'
        );
    }

    /* ------------------------------------------------------------------ */
    /* Utilidades para las plantillas                                     */
    /* ------------------------------------------------------------------ */

    public static function statusLabel($status)
    {
        $labels = [
            'pending'  => __('Pendiente', 'wp-affiliate'),
            'approved' => __('Aprobada', 'wp-affiliate'),
            'rejected' => __('Anulada', 'wp-affiliate'),
            'success'  => __('Pagado', 'wp-affiliate'),
            'failed'   => __('Fallido', 'wp-affiliate'),
        ];

        return $labels[$status] ?? ucfirst((string)$status);
    }

    public static function sourceLabel($source)
    {
        $labels = [
            'manual'  => __('Transferencia', 'wp-affiliate'),
            'offline' => __('Transferencia', 'wp-affiliate'),
            'coupon'  => __('Cupón', 'wp-affiliate'),
        ];

        return $labels[$source] ?? ucfirst((string)$source);
    }

    public static function date($value)
    {
        if (empty($value) || strpos((string)$value, '0000-00-00') === 0) {
            return '—';
        }

        try {
            $date = new \DateTimeImmutable((string)$value, new \DateTimeZone('UTC'));
        } catch (\Exception $e) {
            return (string)$value;
        }

        return wp_date(get_option('date_format'), $date->getTimestamp());
    }

    public static function pagination($total, $page, $perPage, $view)
    {
        $pages = (int)ceil($total / max(1, $perPage));

        if ($pages < 2) {
            return '';
        }

        $html = '<nav class="woocommerce-pagination rewards-panel__pagination" aria-label="' . esc_attr__('Paginación', 'wp-affiliate') . '">';

        if ($page > 1) {
            $html .= sprintf(
                '<a class="woocommerce-button button" href="%s">%s</a>',
                esc_url(self::url(['view' => $view, 'pg' => $page - 1])),
                esc_html__('Anteriores', 'wp-affiliate')
            );
        }

        $html .= '<span class="rewards-panel__muted">' . esc_html(sprintf(__('Página %1$d de %2$d', 'wp-affiliate'), $page, $pages)) . '</span>';

        if ($page < $pages) {
            $html .= sprintf(
                '<a class="woocommerce-button button" href="%s">%s</a>',
                esc_url(self::url(['view' => $view, 'pg' => $page + 1])),
                esc_html__('Siguientes', 'wp-affiliate')
            );
        }

        return $html . '</nav>';
    }
}
