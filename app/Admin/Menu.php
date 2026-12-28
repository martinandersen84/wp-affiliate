<?php

namespace WPAffiliate\App\Admin;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\CommissionEarning;
use WPAffiliate\Core\Models\Program;

/**
 * Panel de administracion en PHP nativo.
 */
class Menu
{
    const PER_PAGE = 30;

    /**
     * Paginas del plugin: slug corto => [titulo de menu, callback de render].
     */
    private static function pages()
    {
        return [
            ''             => [__('Escritorio', 'wp-affiliate'), 'renderDashboard'],
            'affiliates'   => [__('Afiliados', 'wp-affiliate'), 'renderAffiliates'],
            'commissions'  => [__('Comisiones', 'wp-affiliate'), 'renderCommissions'],
            'orders'       => [__('Pedidos', 'wp-affiliate'), 'renderOrders'],
            'payouts'      => [__('Pagos', 'wp-affiliate'), 'renderPayouts'],
            'programs'     => [__('Programas', 'wp-affiliate'), 'renderPrograms'],
            'settings'     => [__('Ajustes', 'wp-affiliate'), 'renderSettings'],
        ];
    }

    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'registerMenu']);
        add_action('admin_init', [__CLASS__, 'handlePost']);
        // Despues de WooCommerce, que registra selectWoo y sus estilos.
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue'], 20);
    }

    public static function registerMenu()
    {
        $slug = WPAFF_PLUGIN_SLUG;
        $cap = Helper::CAPABILITY;

        add_menu_page(
            __('WP Affiliate', 'wp-affiliate'),
            __('WP Affiliate', 'wp-affiliate'),
            $cap,
            $slug,
            [__CLASS__, 'renderDashboard'],
            'dashicons-money-alt',
            56
        );

        foreach (self::pages() as $key => [$title, $callback]) {
            add_submenu_page(
                $slug,
                $title,
                $title,
                $cap,
                $key ? $slug . '-' . $key : $slug,
                [__CLASS__, $callback]
            );
        }

        // La pantalla de migracion solo aparece si hay datos del plugin anterior.
        if (Migrator::hasLegacyData()) {
            add_submenu_page(
                $slug,
                __('Migrar datos', 'wp-affiliate'),
                __('Migrar datos', 'wp-affiliate'),
                $cap,
                $slug . '-migration',
                [__CLASS__, 'renderMigration']
            );
        }
    }

    public static function renderMigration()
    {
        self::open(__('Migrar datos del plugin anterior', 'wp-affiliate'));

        $doneAt = get_option(Migrator::DONE_OPTION, '');

        self::view('migration', [
            'preview' => Migrator::preview(),
            'done'    => Migrator::isDone() && $doneAt !== 'dismissed',
            'doneAt'  => $doneAt,
        ]);

        self::close();
    }

    public static function enqueue($hook)
    {
        if (strpos($hook, WPAFF_PLUGIN_SLUG) === false) {
            return;
        }

        wp_enqueue_style(
            'wp-affiliate-admin',
            WPAFF_PLUGIN_URL . 'resources/admin/css/admin.css',
            [],
            WPAFF_VERSION
        );

        if (strpos($hook, 'programs') !== false) {
            wp_enqueue_script(
                'wp-affiliate-program',
                WPAFF_PLUGIN_URL . 'resources/admin/js/program.js',
                ['jquery', 'wc-enhanced-select'],
                WPAFF_VERSION,
                true
            );
        }

        // Selectores multiples con etiquetas: se usa el selectWoo de WooCommerce.
        if ((strpos($hook, 'settings') !== false || strpos($hook, 'programs') !== false) && wp_script_is('wc-enhanced-select', 'registered')) {
            wp_enqueue_script('wc-enhanced-select');
            wp_enqueue_style('woocommerce_admin_styles');
        }
    }

    /* ------------------------------------------------------------------ */
    /* Render                                                             */
    /* ------------------------------------------------------------------ */

    private static function open($title, $actions = '')
    {
        Helper::checkCap();

        echo '<div class="wrap wpaff-wrap">';
        echo '<h1 class="wp-heading-inline">' . esc_html($title) . '</h1>';

        if ($actions) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML construido internamente
            echo $actions;
        }

        echo '<hr class="wp-header-end">';

        Helper::renderNotices();
    }

    private static function close()
    {
        echo '</div>';
    }

    private static function view($name, array $vars = [])
    {
        extract($vars, EXTR_SKIP);

        include WPAFF_PLUGIN_PATH . 'app/Admin/views/' . $name . '.php';
    }

    public static function renderDashboard()
    {
        self::open(__('WP Affiliate', 'wp-affiliate'), Helper::currencySwitcher(''));

        [$pendingPayouts] = Payouts::listPending('', 1, 6);

        self::view('dashboard', [
            'summary'        => Data::dashboardSummary(),
            'activity'       => Data::recentActivity(),
            'reviewQueue'    => Data::reviewQueue(8),
            'pendingPayouts' => $pendingPayouts,
            'topAffiliates'  => Data::topAffiliates(5),
            'recentOrders'   => Data::recentOrders(6),
        ]);

        self::close();
    }

    public static function renderAffiliates()
    {
        $id = (int)Helper::getParam('id', 0);

        if ($id) {
            self::open(__('Ficha de afiliado', 'wp-affiliate'));

            $affiliate = Data::getAffiliate($id);

            if (!$affiliate) {
                echo '<div class="notice notice-error"><p>' . esc_html__('Afiliado no encontrado', 'wp-affiliate') . '</p></div>';
            } else {
                [$commissions] = Commissions::listCommissions(['affiliate_id' => $id], 1, 20);

                self::view('affiliate-detail', [
                    'affiliate'   => $affiliate,
                    'coupons'     => Data::affiliateCoupons($id),
                    'commissions' => $commissions,
                    'balance'     => Helper::getAffiliateBalance($id),
                    'programs'    => Program::query()->select('*')->orderBy('title', 'ASC')->get(),
                    'programId'   => (int)($affiliate->program_id ?: Settings::get('affiliate_settings.general.default_program_id')),
                ]);
            }

            self::close();

            return;
        }

        if (Helper::getParam('action') === 'create') {
            self::renderAffiliateCreate();

            return;
        }

        $actions = sprintf(
            '<a href="%s" class="page-title-action">%s</a>',
            esc_url(Helper::url('affiliates', ['action' => 'create'])),
            esc_html__('Añadir afiliado', 'wp-affiliate')
        );

        self::open(__('Afiliados', 'wp-affiliate'), $actions . Helper::currencySwitcher('affiliates'));

        $filters = [
            'status' => Helper::getParam('status'),
            'search' => Helper::getParam('s'),
        ];

        $page = Helper::currentPageNumber();

        [$rows, $total, $currency] = Data::listAffiliates($filters, $page, self::PER_PAGE);

        self::view('affiliates', [
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'perPage'  => self::PER_PAGE,
            'filters'  => $filters,
            'counts'   => Data::affiliateStatusCounts(),
            'currency' => $currency,
        ]);

        self::close();
    }

    private static function renderAffiliateCreate()
    {
        self::open(__('Añadir afiliado', 'wp-affiliate'));

        // Tras un error se vuelve al formulario con lo que se habia escrito.
        $key = self::affiliateFormKey();
        $values = get_transient($key);
        delete_transient($key);

        self::view('affiliate-create', [
            'values'    => is_array($values) ? $values : [
                'first_name'    => '',
                'last_name'     => '',
                'email'         => '',
                'phone_number'  => '',
                'country'       => '',
                'referral_code' => '',
                'program_id'    => (int)Settings::get('affiliate_settings.general.default_program_id'),
                'create_user'   => true,
                'send_email'    => true,
            ],
            'programs'  => Program::query()->select('*')->orderBy('title', 'ASC')->get(),
            'countries' => WC()->countries->get_countries(),
        ]);

        self::close();
    }

    private static function affiliateFormKey()
    {
        return 'wpaff_affiliate_form_' . get_current_user_id();
    }

    public static function renderCommissions()
    {
        $action = Helper::getParam('action');

        if ($action === 'create') {
            self::open(__('Crear comisión', 'wp-affiliate'));

            self::view('commission-create', [
                'affiliates'      => Helper::getAllAffiliates(),
                'programs'        => Program::query()->select('*')->orderBy('title', 'ASC')->get(),
                'defaultCurrency' => Functions::getSelectedCurrency(),
            ]);

            self::close();

            return;
        }

        if ($action === 'edit') {
            self::open(__('Editar comisión', 'wp-affiliate'));

            $commission = Commissions::getById((int)Helper::getParam('id', 0));

            if (!$commission) {
                echo '<div class="notice notice-error"><p>' . esc_html__('Comisión no encontrada', 'wp-affiliate') . '</p></div>';
            } else {
                self::view('commission-edit', ['commission' => $commission]);
            }

            self::close();

            return;
        }

        $actions = sprintf(
            '<a href="%s" class="page-title-action">%s</a>',
            esc_url(Helper::url('commissions', ['action' => 'create'])),
            esc_html__('Crear comisión', 'wp-affiliate')
        );

        self::open(__('Comisiones', 'wp-affiliate'), $actions);

        $filters = [
            'status'       => Helper::getParam('status'),
            'affiliate_id' => Helper::getParam('affiliate_id'),
            'search'       => Helper::getParam('s'),
        ];

        $page = Helper::currentPageNumber();

        [$rows, $total] = Commissions::listCommissions($filters, $page, self::PER_PAGE);

        self::view('commissions', [
            'rows'       => $rows,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => self::PER_PAGE,
            'filters'    => $filters,
            'counts'     => Commissions::countsByStatus(),
            'affiliates' => Helper::getAllAffiliates(),
        ]);

        self::close();
    }

    public static function renderOrders()
    {
        self::open(__('Pedidos con afiliado', 'wp-affiliate'));

        $filters = [
            'affiliate_id' => Helper::getParam('affiliate_id'),
            'medium'       => Helper::getParam('medium'),
            'search'       => Helper::getParam('s'),
        ];

        $page = Helper::currentPageNumber();

        [$rows, $total] = Data::listOrders($filters, $page, self::PER_PAGE);

        self::view('orders', [
            'rows'       => $rows,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => self::PER_PAGE,
            'filters'    => $filters,
            'affiliates' => Helper::getAllAffiliates(),
        ]);

        self::close();
    }

    public static function renderPayouts()
    {
        $tab = Helper::getParam('tab', 'pending');

        self::open(__('Pagos', 'wp-affiliate'), $tab === 'pending' ? Helper::currencySwitcher('payouts') : '');

        $tabs = [
            'pending' => __('Saldos pendientes', 'wp-affiliate'),
            'history' => __('Historial', 'wp-affiliate'),
        ];

        echo '<h2 class="nav-tab-wrapper">';

        foreach ($tabs as $key => $label) {
            printf(
                '<a href="%s" class="nav-tab%s">%s</a>',
                esc_url(Helper::url('payouts', ['tab' => $key])),
                $tab === $key ? ' nav-tab-active' : '',
                esc_html($label)
            );
        }

        echo '</h2>';

        $page = Helper::currentPageNumber();

        if ($tab === 'history') {
            [$rows, $total] = Payouts::listHistory($page, self::PER_PAGE, Helper::getParam('source'));

            self::view('payouts-history', [
                'rows'    => $rows,
                'total'   => $total,
                'page'    => $page,
                'perPage' => self::PER_PAGE,
                'source'  => Helper::getParam('source'),
            ]);
        } else {
            [$rows, $total, $currency] = Payouts::listPending(Helper::getParam('s'), $page, self::PER_PAGE);

            self::view('payouts-pending', [
                'rows'     => $rows,
                'total'    => $total,
                'page'     => $page,
                'perPage'  => self::PER_PAGE,
                'currency' => $currency,
                'search'   => Helper::getParam('s'),
            ]);
        }

        self::close();
    }

    public static function renderPrograms()
    {
        $action = Helper::getParam('action');

        if ($action === 'create' || $action === 'edit') {
            $program = $action === 'edit' ? Program::query()->find((int)Helper::getParam('id', 0)) : null;

            if ($program || $action === 'create') {
                self::renderProgramForm($program);

                return;
            }
        }

        $actions = sprintf(
            '<a href="%s" class="page-title-action">%s</a>',
            esc_url(Helper::url('programs', ['action' => 'create'])),
            esc_html__('Añadir programa', 'wp-affiliate')
        );

        self::open(__('Programas', 'wp-affiliate'), $actions);

        self::view('programs', [
            'programs' => Data::listPrograms(),
        ]);

        self::close();
    }

    private static function renderProgramForm($program)
    {
        self::open($program ? sprintf(__('Programa: %s', 'wp-affiliate'), $program->title) : __('Añadir programa', 'wp-affiliate'));

        // Tras un error se vuelve al formulario con lo que se habia escrito.
        $programId = $program ? (int)$program->id : 0;
        $key = self::programFormKey($programId);
        $values = get_transient($key);
        delete_transient($key);

        self::view('program-edit', [
            'programId'      => $programId,
            'values'         => is_array($values) ? $values : Programs::values($program),
            'affiliates'     => Helper::getAllAffiliates(),
            'affiliateCount' => $program ? Programs::affiliatesWithCoupon($programId) : 0,
        ]);

        self::close();
    }

    private static function programFormKey($programId)
    {
        return 'wpaff_program_form_' . get_current_user_id() . '_' . (int)$programId;
    }

    public static function renderSettings()
    {
        self::open(__('Ajustes', 'wp-affiliate'));

        self::view('settings', [
            'settings' => Settings::fetchSettings(),
            'programs' => Program::query()->select('*')->orderBy('title', 'ASC')->get(),
            'pages'    => get_pages(['number' => 200]),
            'statuses' => function_exists('wc_get_order_statuses') ? wc_get_order_statuses() : [],
        ]);

        self::close();
    }

    /* ------------------------------------------------------------------ */
    /* POST handlers                                                      */
    /* ------------------------------------------------------------------ */

    public static function handlePost()
    {
        if (empty($_POST['wpaff_action'])) {
            return;
        }

        Helper::checkCap();

        $action = sanitize_text_field(wp_unslash($_POST['wpaff_action']));

        $handlers = [
            'create_affiliate'     => 'handleCreateAffiliate',
            'review_affiliate'     => 'handleReviewAffiliate',
            'change_program'       => 'handleChangeProgram',
            'record_manual_payout' => 'handleRecordPayout',
            'create_commission'    => 'handleCreateCommission',
            'update_commission'    => 'handleUpdateCommission',
            'bulk_commissions'     => 'handleBulkCommissions',
            'delete_program'       => 'handleDeleteProgram',
            'save_program'         => 'handleSaveProgram',
            'save_settings'        => 'handleSaveSettings',
            'run_migration'        => 'handleRunMigration',
        ];

        if (isset($handlers[$action])) {
            call_user_func([__CLASS__, $handlers[$action]]);
        }
    }

    private static function post($key, $default = '')
    {
        return isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : $default;
    }

    private static function postText($key, $default = '')
    {
        return isset($_POST[$key]) ? sanitize_textarea_field(wp_unslash($_POST[$key])) : $default;
    }

    private static function postAmount($key)
    {
        $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : '0';

        return (float)str_replace(',', '.', $raw);
    }

    private static function redirect($page, $args = [])
    {
        wp_safe_redirect(Helper::url($page, $args));
        exit;
    }

    /**
     * Vuelve a la pantalla desde la que se lanzo la accion (p. ej. el
     * escritorio) si el formulario lo indica; si no, a la pagina por defecto.
     */
    private static function redirectBack($page, $args = [])
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- el nonce ya se ha comprobado en el handler
        $return = isset($_POST['wpaff_return']) ? esc_url_raw(wp_unslash($_POST['wpaff_return'])) : '';
        $return = $return ? wp_validate_redirect($return, '') : '';

        if ($return && strpos($return, admin_url()) === 0) {
            wp_safe_redirect($return);
            exit;
        }

        self::redirect($page, $args);
    }

    private static function handleCreateAffiliate()
    {
        Helper::checkNonce('wpaff_affiliate_create');

        $data = [
            'first_name'    => self::post('first_name'),
            'last_name'     => self::post('last_name'),
            'email'         => self::post('email'),
            'phone_number'  => self::post('phone_number'),
            'country'       => self::post('country'),
            'referral_code' => self::post('referral_code'),
            'program_id'    => (int)self::post('program_id', 0),
            'create_user'   => !empty($_POST['create_user']),
            'send_email'    => !empty($_POST['send_email']),
        ];

        [$ok, $id, $msg] = Affiliates::create($data);

        Helper::notice($msg, $ok ? 'success' : 'error');

        if (!$ok) {
            set_transient(self::affiliateFormKey(), $data, 5 * MINUTE_IN_SECONDS);
        }

        self::redirect('affiliates', $ok ? ['id' => $id] : ['action' => 'create']);
    }

    private static function handleReviewAffiliate()
    {
        Helper::checkNonce('wpaff_affiliate_review');

        $id = (int)self::post('affiliate_id', 0);

        [$ok, $msg] = self::post('decision') === 'approve'
            ? Affiliates::approve($id, (int)self::post('program_id', 0))
            : Affiliates::reject($id);

        Helper::notice($msg, $ok ? 'success' : 'error');

        self::redirect('affiliates', ['id' => $id]);
    }

    private static function handleChangeProgram()
    {
        Helper::checkNonce('wpaff_change_program');

        $id = (int)self::post('affiliate_id', 0);

        [$ok, $msg] = Affiliates::changeProgram($id, (int)self::post('program_id', 0));

        Helper::notice($msg, $ok ? 'success' : 'error');

        self::redirect('affiliates', ['id' => $id]);
    }

    private static function handleRecordPayout()
    {
        Helper::checkNonce('wpaff_payout');

        [$ok, $id, $msg] = Payouts::recordManual([
            'affiliate_id'   => (int)self::post('affiliate_id', 0),
            'amount'         => self::postAmount('amount'),
            'admin_note'     => self::postText('admin_note'),
            'affiliate_note' => self::postText('affiliate_note'),
            'currency'       => self::post('currency'),
            'send_email'     => !empty($_POST['send_email']),
        ]);

        Helper::notice($msg, $ok ? 'success' : 'error');

        self::redirectBack('payouts', ['tab' => $ok ? 'history' : 'pending']);
    }

    private static function handleCreateCommission()
    {
        Helper::checkNonce('wpaff_commission_create');

        [$ok, $id, $msg] = Commissions::create([
            'affiliate_id'      => (int)self::post('affiliate_id', 0),
            'program_id'        => (int)self::post('program_id', 0),
            'commission_amount' => self::postAmount('commission_amount'),
            'currency'          => self::post('currency'),
            'wc_order_id'       => (int)self::post('wc_order_id', 0),
            'reason'            => self::postText('reason'),
            'affiliate_note'    => self::postText('affiliate_note'),
            'status'            => self::post('status', CommissionEarning::PENDING),
        ]);

        Helper::notice($msg, $ok ? 'success' : 'error');

        self::redirect('commissions', $ok ? [] : ['action' => 'create']);
    }

    private static function handleUpdateCommission()
    {
        Helper::checkNonce('wpaff_commission_update');

        $id = (int)self::post('commission_id', 0);

        [$ok, $msg] = Commissions::update($id, [
            'commission_amount' => self::postAmount('commission_amount'),
            'status'            => self::post('status'),
            'reason'            => self::postText('reason'),
            'affiliate_note'    => self::postText('affiliate_note'),
        ]);

        Helper::notice($msg, $ok ? 'success' : 'error');

        self::redirect('commissions', $ok ? [] : ['action' => 'edit', 'id' => $id]);
    }

    /**
     * Aprobar / rechazar / volver a pendiente en bloque desde el listado.
     */
    private static function handleBulkCommissions()
    {
        Helper::checkNonce('wpaff_commissions_bulk');

        $status = self::post('bulk_status');
        $ids = isset($_POST['commission_ids']) ? array_map('intval', (array)wp_unslash($_POST['commission_ids'])) : [];

        if (empty($ids)) {
            Helper::notice(__('No has seleccionado ninguna comisión', 'wp-affiliate'), 'error');

            self::redirect('commissions');
        }

        if (!in_array($status, Commissions::validStatuses(), true)) {
            Helper::notice(__('Acción no válida', 'wp-affiliate'), 'error');

            self::redirect('commissions');
        }

        [$ok, $msg] = Commissions::bulkChangeStatus($ids, $status);

        Helper::notice($msg, $ok ? 'success' : 'error');

        self::redirectBack('commissions');
    }

    private static function handleSaveProgram()
    {
        Helper::checkNonce('wpaff_save_program');

        $programId = (int)self::post('program_id', 0);
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce comprobado arriba; se sanea en valuesFromPost
        $values = Programs::valuesFromPost($_POST);

        [$ok, $id, $msg] = Programs::save($programId, $values);

        Helper::notice($msg, $ok ? 'success' : 'error');

        if (!$ok) {
            set_transient(self::programFormKey($programId), $values, 5 * MINUTE_IN_SECONDS);

            self::redirect('programs', $programId ? ['action' => 'edit', 'id' => $programId] : ['action' => 'create']);
        }

        self::redirect('programs', ['action' => 'edit', 'id' => $id]);
    }

    private static function handleDeleteProgram()
    {
        Helper::checkNonce('wpaff_delete_program');

        [$ok, $msg] = Data::deleteProgramPermanently((int)self::post('program_id', 0));

        Helper::notice($msg, $ok ? 'success' : 'error');

        self::redirect('programs');
    }

    private static function handleSaveSettings()
    {
        Helper::checkNonce('wpaff_settings');

        [$ok, $msg] = SettingsForm::save($_POST);

        Helper::notice($msg, $ok ? 'success' : 'error');

        self::redirect('settings');
    }

    private static function handleRunMigration()
    {
        Helper::checkNonce('wpaff_migrate');

        [$ok, $msg, $log] = Migrator::run(!empty($_POST['overwrite']));

        if (!empty($log)) {
            $msg .= ' — ' . implode(' · ', $log);
        }

        Helper::notice($msg, $ok ? 'success' : 'error');

        self::redirect('migration');
    }
}
