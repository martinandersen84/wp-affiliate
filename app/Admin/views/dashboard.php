<?php

/**
 * @var array $summary
 * @var array $topAffiliates
 * @var array $recentOrders
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;

$cards = [
    [
        'label' => __('Comisiones pendientes', 'wp-affiliate'),
        'value' => Helper::formatMoney($summary['pending_amount'], $summary['currency']),
        'meta'  => sprintf(_n('%d comisión', '%d comisiones', $summary['pending_count'], 'wp-affiliate'), $summary['pending_count']),
        'href'  => Helper::url('commissions', ['status' => 'pending']),
        'tone'  => 'warning',
    ],
    [
        'label' => __('Comisiones aprobadas', 'wp-affiliate'),
        'value' => Helper::formatMoney($summary['approved_amount'], $summary['currency']),
        'meta'  => sprintf(_n('%d comisión', '%d comisiones', $summary['approved_count'], 'wp-affiliate'), $summary['approved_count']),
        'href'  => Helper::url('commissions', ['status' => 'approved']),
        'tone'  => 'success',
    ],
    [
        'label' => __('Saldo por pagar', 'wp-affiliate'),
        'value' => Helper::formatMoney($summary['unpaid_balance'], $summary['currency']),
        'meta'  => __('Aprobado y aún no pagado', 'wp-affiliate'),
        'href'  => Helper::url('payouts'),
        'tone'  => 'info',
    ],
    [
        'label' => __('Ventas con afiliado', 'wp-affiliate'),
        'value' => Helper::formatMoney($summary['sales_amount'], $summary['currency']),
        'meta'  => sprintf(_n('%d pedido', '%d pedidos', $summary['sales_count'], 'wp-affiliate'), $summary['sales_count']),
        'href'  => Helper::url('orders'),
        'tone'  => 'neutral',
    ],
    [
        'label' => __('Afiliados', 'wp-affiliate'),
        'value' => number_format_i18n($summary['affiliates_total']),
        'meta'  => sprintf(__('%d aprobados', 'wp-affiliate'), $summary['affiliates_approved']),
        'href'  => Helper::url('affiliates'),
        'tone'  => 'neutral',
    ],
    [
        'label' => __('Total pagado', 'wp-affiliate'),
        'value' => Helper::formatMoney($summary['paid_amount'], $summary['currency']),
        'meta'  => sprintf(_n('%d pago', '%d pagos', $summary['paid_count'], 'wp-affiliate'), $summary['paid_count']),
        'href'  => Helper::url('payouts', ['tab' => 'history']),
        'tone'  => 'neutral',
    ],
];
?>

<div class="wpaff-cards">
    <?php foreach ($cards as $card) : ?>
        <a class="wpaff-card wpaff-card--<?php echo esc_attr($card['tone']); ?>" href="<?php echo esc_url($card['href']); ?>">
            <span class="wpaff-card__label"><?php echo esc_html($card['label']); ?></span>
            <span class="wpaff-card__value"><?php echo esc_html($card['value']); ?></span>
            <span class="wpaff-card__meta"><?php echo esc_html($card['meta']); ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($summary['pending_count'] > 0) : ?>
    <div class="notice notice-info inline wpaff-inline-notice">
        <p>
            <?php
            printf(
                esc_html__('Tienes %1$s en comisiones pendientes de aprobar.', 'wp-affiliate'),
                '<strong>' . esc_html(Helper::formatMoney($summary['pending_amount'], $summary['currency'])) . '</strong>'
            );
            ?>
            <a href="<?php echo esc_url(Helper::url('commissions', ['status' => 'pending'])); ?>">
                <?php esc_html_e('Revisarlas ahora', 'wp-affiliate'); ?>
            </a>
        </p>
    </div>
<?php endif; ?>

<div class="wpaff-columns">
    <div class="wpaff-column">
        <h2><?php esc_html_e('Afiliados con más comisiones', 'wp-affiliate'); ?></h2>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Afiliado', 'wp-affiliate'); ?></th>
                    <th class="wpaff-num"><?php esc_html_e('Comisiones', 'wp-affiliate'); ?></th>
                    <th class="wpaff-num"><?php esc_html_e('Total', 'wp-affiliate'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topAffiliates)) : ?>
                    <tr>
                        <td colspan="3"><?php esc_html_e('Todavía no hay comisiones aprobadas.', 'wp-affiliate'); ?></td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($topAffiliates as $row) : ?>
                        <tr>
                            <td>
                                <a href="<?php echo esc_url(Helper::url('affiliates', ['id' => $row->affiliate_id])); ?>">
                                    <?php echo esc_html(trim($row->first_name . ' ' . $row->last_name) ?: $row->email); ?>
                                </a>
                            </td>
                            <td class="wpaff-num"><?php echo esc_html(number_format_i18n($row->num)); ?></td>
                            <td class="wpaff-num"><?php echo esc_html(Helper::formatMoney($row->total, $summary['currency'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="wpaff-column">
        <h2><?php esc_html_e('Últimos pedidos', 'wp-affiliate'); ?></h2>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Pedido', 'wp-affiliate'); ?></th>
                    <th><?php esc_html_e('Afiliado', 'wp-affiliate'); ?></th>
                    <th class="wpaff-num"><?php esc_html_e('Importe', 'wp-affiliate'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentOrders)) : ?>
                    <tr>
                        <td colspan="3"><?php esc_html_e('Todavía no hay pedidos con afiliado.', 'wp-affiliate'); ?></td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($recentOrders as $row) : ?>
                        <tr>
                            <td>
                                <a href="<?php echo esc_url(admin_url('post.php?post=' . $row->woo_order_id . '&action=edit')); ?>">
                                    #<?php echo esc_html($row->woo_order_id); ?>
                                </a>
                            </td>
                            <td><?php echo esc_html(trim($row->first_name . ' ' . $row->last_name) ?: $row->email); ?></td>
                            <td class="wpaff-num"><?php echo esc_html(Helper::formatMoney($row->total_amount, $row->currency)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
