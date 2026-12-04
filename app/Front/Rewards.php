<?php

namespace WPAffiliate\App\Front;

use WPAffiliate\App\Services\PayoutRequests;
use WPAffiliate\App\Services\ReferralCodes;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\App\Services\WalletTransfer;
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
     * Direcciones antiguas de la pestaña (WP Affiliate 0.1, WPRelay y la
     * dirección por defecto, que hasta 0.5.0 era la unica que funcionaba); se
     * redirigen a la nueva. Clave interna => slug.
     */
    const LEGACY = [
        'rewards-legacy'         => 'wp-affiliate',
        'rewards-legacy-relay'   => 'relay-affiliate-marketing',
        'rewards-legacy-default' => 'recompensas',
    ];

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
        add_action('wp_head', [__CLASS__, 'menuIconStyle']);
        add_action('wp_footer', [__CLASS__, 'menuIconScript']);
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

    /**
     * Si el afiliado puede elegir su propio codigo desde el panel.
     */
    public static function allowCodeChange()
    {
        return (bool)apply_filters('wpaff_rewards_allow_code_change', Settings::get('account_settings.allow_code_change', true) !== false);
    }

    public static function url($args = [])
    {
        $url = wc_get_account_endpoint_url(self::KEY);

        return $args ? add_query_arg($args, $url) : $url;
    }

    public static function queryVars($vars)
    {
        $vars[self::KEY] = self::slug();

        foreach (self::LEGACY as $key => $slug) {
            if (self::slug() !== $slug) {
                $vars[$key] = $slug;
            }
        }

        return $vars;
    }

    /**
     * Las reglas de reescritura solo se regeneran cuando cambian las direcciones
     * (la nueva o las antiguas que se redirigen) o la version.
     */
    public static function maybeFlushRewrites()
    {
        $signature = md5(self::slug() . '|' . implode(',', self::LEGACY) . '|' . WPAFF_VERSION);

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
        foreach (array_keys(self::LEGACY) as $legacyKey) {
            unset($items[$legacyKey]);
        }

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

        // Enlaces antiguos (/mi-cuenta/wp-affiliate/, /mi-cuenta/relay-affiliate-marketing/).
        foreach (array_keys(self::LEGACY) as $legacyKey) {
            if (isset($wp->query_vars[$legacyKey])) {
                wp_safe_redirect(self::url(), 301);
                exit;
            }
        }

        if (!isset($wp->query_vars[self::KEY])) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- se verifica abajo
        if (empty($_POST['wpaff_rewards_action'])) {
            return;
        }

        $affiliate = RewardsData::currentAffiliate();
        $action = sanitize_key(wp_unslash($_POST['wpaff_rewards_action']));

        if ($action === 'change_code') {
            self::handleCodeChange($affiliate);

            return;
        }

        if ($action === 'request_payout') {
            self::handlePayoutRequest($affiliate);

            return;
        }

        if ($action === 'wallet_transfer') {
            self::handleWalletTransfer($affiliate);

            return;
        }

        if (!$affiliate || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), 'wpaff_rewards_details')) {
            wc_add_notice(__('No se han podido guardar los cambios. Vuelve a intentarlo.', 'wp-affiliate'), 'error');
            wp_safe_redirect(self::url(['view' => 'details']));
            exit;
        }

        $email = sanitize_email(wp_unslash($_POST['payment_email'] ?? ''));

        if (!empty($_POST['payment_email']) && !is_email($email)) {
            wc_add_notice(__('Introduce un email de PayPal válido.', 'wp-affiliate'), 'error');
            wp_safe_redirect(self::url(['view' => 'details', 'edit' => 'email']));
            exit;
        }

        Affiliate::query()->update(
            ['payment_email' => $email ?: null],
            ['id' => (int)$affiliate->id]
        );

        wc_add_notice(__('Email de PayPal guardado.', 'wp-affiliate'));
        wp_safe_redirect(self::url(['view' => 'details']));
        exit;
    }

    private static function handleWalletTransfer($affiliate)
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- se verifica aqui
        $nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? ''));
        $back = self::url(['view' => 'details']);

        if (!$affiliate || $affiliate->status !== 'approved' || !wp_verify_nonce($nonce, 'wpaff_rewards_wallet')) {
            wc_add_notice(__('No se ha podido pasar el saldo al wallet. Vuelve a intentarlo.', 'wp-affiliate'), 'error');
            wp_safe_redirect($back);
            exit;
        }

        [$ok, $message] = WalletTransfer::transfer($affiliate, get_current_user_id());

        if ($ok && ($walletUrl = WalletTransfer::walletUrl())) {
            $message .= ' <a href="' . esc_url($walletUrl) . '" class="button wc-forward">' . esc_html__('Ver mi wallet', 'wp-affiliate') . '</a>';
        }

        wc_add_notice($message, $ok ? 'success' : 'error');
        wp_safe_redirect($back);
        exit;
    }

    private static function handlePayoutRequest($affiliate)
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- se verifica aqui
        $nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? ''));
        $back = self::url(['view' => 'details']);

        if (!$affiliate || $affiliate->status !== 'approved' || !wp_verify_nonce($nonce, 'wpaff_rewards_payout')) {
            wc_add_notice(__('No se ha podido enviar la solicitud. Vuelve a intentarlo.', 'wp-affiliate'), 'error');
            wp_safe_redirect($back);
            exit;
        }

        [$ok, $message] = PayoutRequests::request($affiliate);

        wc_add_notice($message, $ok ? 'success' : 'error');
        wp_safe_redirect($back);
        exit;
    }

    private static function handleCodeChange($affiliate)
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- se verifica aqui
        $nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? ''));
        $back = self::url();

        if (!$affiliate || $affiliate->status !== 'approved' || !self::allowCodeChange() || !wp_verify_nonce($nonce, 'wpaff_rewards_code')) {
            wc_add_notice(__('No se ha podido cambiar el código. Vuelve a intentarlo.', 'wp-affiliate'), 'error');
            wp_safe_redirect($back);
            exit;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $code = sanitize_text_field(wp_unslash($_POST['new_code'] ?? ''));

        [$ok, $message] = ReferralCodes::change($affiliate, $code);

        wc_add_notice($message, $ok ? 'success' : 'error');
        wp_safe_redirect($ok ? $back : add_query_arg('code', 'edit', $back));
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
            'canCustomize' => self::allowCodeChange(),
            'codeCooldown' => ReferralCodes::hoursUntilNextChange($affiliate),
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            'openCustomize' => isset($_GET['code']) && $_GET['code'] === 'edit',
            'views'        => $views,
            'view'         => $view,
            'page'         => $page,
            'perPage'      => self::PER_PAGE,
            'rows'         => [],
            'total'        => 0,
            'payable'      => PayoutRequests::payableBalances($affiliate->id),
            'requestedAt'  => PayoutRequests::openRequestAt($affiliate),
            'wallet'       => WalletTransfer::enabled() ? [
                'amount'   => WalletTransfer::availableAmount($affiliate->id),
                'currency' => WalletTransfer::currency(),
            ] : null,
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            'editEmail'    => isset($_GET['edit']) && $_GET['edit'] === 'email',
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

    /**
     * Iconos SVG en linea (trazo, heredan color y tamaño del texto).
     */
    public static function icon($name)
    {
        $paths = [
            'copy'  => '<rect x="9" y="9" width="12" height="12" rx="2.5"/><path d="M5 15H4.5A1.5 1.5 0 0 1 3 13.5v-9A1.5 1.5 0 0 1 4.5 3h9A1.5 1.5 0 0 1 15 4.5V5"/>',
            'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
            'edit'  => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>',
        ];

        if (!isset($paths[$name])) {
            return '';
        }

        return '<svg class="rewards-panel__svg rewards-panel__svg--' . esc_attr($name) . '" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
    }

    public static function copyButton($target, $label)
    {
        printf(
            '<button type="button" class="rewards-panel__icon-btn" data-rewards-copy="%1$s" aria-label="%2$s" title="%2$s">%3$s%4$s</button>',
            esc_attr($target),
            esc_attr($label),
            self::icon('copy'), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            self::icon('check') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        );
    }

    /**
     * Icono del menu de Mi cuenta.
     *
     * Muchos temas (Uncode, Storefront...) pintan los iconos del menu con
     * ::before y una fuente de iconos tipo Font Awesome. Solo si el tema lo
     * hace se asigna el glifo del regalo; si no, no se toca nada.
     */
    public static function menuIconStyle()
    {
        if (!function_exists('is_account_page') || !is_account_page() || !is_user_logged_in()) {
            return;
        }

        $glyph = apply_filters('wpaff_rewards_menu_icon', '\\f06b');
        $selector = '.rewards-menu-icons .woocommerce-MyAccount-navigation-link--' . self::KEY . ' a::before';

        echo '<style id="wpaff-rewards-menu">' . esc_html($selector) . '{content:"' . esc_html($glyph) . '"}</style>' . "\n";
    }

    public static function menuIconScript()
    {
        if (!function_exists('is_account_page') || !is_account_page() || !is_user_logged_in()) {
            return;
        }

        $key = esc_js(self::KEY);
        ?>
        <script id="wpaff-rewards-menu-js">
            (function () {
                var nav = document.querySelector('.woocommerce-MyAccount-navigation');
                if (!nav || !window.getComputedStyle) { return; }
                var links = nav.querySelectorAll('li:not(.woocommerce-MyAccount-navigation-link--<?php echo $key; // phpcs:ignore ?>) a');
                for (var i = 0; i < links.length; i++) {
                    var c = getComputedStyle(links[i], '::before').content;
                    if (c && c !== 'none' && c !== 'normal' && c !== '""') {
                        document.documentElement.classList.add('rewards-menu-icons');
                        return;
                    }
                }
            })();
        </script>
        <?php
    }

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
            'wallet'  => __('Wallet', 'wp-affiliate'),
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
