<?php

/**
 * Escritorio: lo que requiere accion arriba, la situacion debajo.
 *
 * @var array $summary
 * @var array $activity
 * @var array $reviewQueue
 * @var array $pendingPayouts
 * @var array $topAffiliates
 * @var array $recentOrders
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;

$currency = $summary['currency'];
$here = Helper::url('', ['wpaff_currency' => $currency]);

$name = function ($row) {
    return trim($row->first_name . ' ' . $row->last_name) ?: $row->email;
};

$orderStatus = function ($status) {
    return function_exists('wc_get_order_status_name') ? wc_get_order_status_name($status) : $status;
};

$cards = [
    [
        'label' => __('Por aprobar', 'wp-affiliate'),
        'value' => Helper::formatMoney($summary['pending_amount'], $currency),
        'meta'  => sprintf(_n('%d comisión', '%d comisiones', $summary['pending_count'], 'wp-affiliate'), $summary['pending_count']),
        'href'  => Helper::url('commissions', ['status' => 'pending']),
        'tone'  => $summary['pending_count'] ? 'warning' : 'neutral',
    ],
    [
        'label' => __('Saldo por pagar', 'wp-affiliate'),
        'value' => Helper::formatMoney($summary['unpaid_balance'], $currency),
        'meta'  => sprintf(_n('%d afiliado', '%d afiliados', count($pendingPayouts), 'wp-affiliate'), count($pendingPayouts)),
        'href'  => Helper::url('payouts', ['wpaff_currency' => $currency]),
        'tone'  => $summary['unpaid_balance'] > 0 ? 'info' : 'neutral',
    ],
    [
        'label' => __('Ventas 30 días', 'wp-affiliate'),
        'value' => Helper::formatMoney($activity['sales_30d_amount'], $currency),
        'meta'  => sprintf(_n('%d pedido con afiliado', '%d pedidos con afiliado', $activity['sales_30d_count'], 'wp-affiliate'), $activity['sales_30d_count']),
        'href'  => Helper::url('orders'),
        'tone'  => 'neutral',
    ],
    [
        'label' => __('Pagado este año', 'wp-affiliate'),
        'value' => Helper::formatMoney($activity['paid_year_amount'], $currency),
        'meta'  => sprintf(_n('%d pago', '%d pagos', $activity['paid_year_count'], 'wp-affiliate'), $activity['paid_year_count']),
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

<div class="wpaff-grid">

    <section class="wpaff-panel">
        <header class="wpaff-panel__head">
            <h2><?php esc_html_e('Para revisar', 'wp-affiliate'); ?></h2>
            <?php if ($reviewQueue) : ?>
                <a href="<?php echo esc_url(Helper::url('commissions', ['status' => 'pending'])); ?>"><?php esc_html_e('Ver todas', 'wp-affiliate'); ?></a>
            <?php endif; ?>
        </header>

        <?php if (empty($reviewQueue)) : ?>
            <p class="wpaff-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e('No hay comisiones pendientes.', 'wp-affiliate'); ?></p>
        <?php else : ?>
            <form method="post" class="wpaff-queue">
                <?php wp_nonce_field('wpaff_commissions_bulk'); ?>
                <input type="hidden" name="wpaff_action" value="bulk_commissions">
                <input type="hidden" name="bulk_status" value="approved">
                <input type="hidden" name="wpaff_return" value="<?php echo esc_url($here); ?>">

                <table class="wpaff-table">
                    <tbody>
                        <?php foreach ($reviewQueue as $row) :
                            $base = $row->calculated_total_amount !== null ? $row->calculated_total_amount : $row->total_amount;
                            ?>
                            <tr>
                                <td>
                                    <input type="hidden" name="all_ids[]" value="<?php echo esc_attr($row->id); ?>">
                                    <a class="wpaff-strong" href="<?php echo esc_url(Helper::url('affiliates', ['id' => $row->affiliate_id])); ?>"><?php echo esc_html($name($row)); ?></a>
                                    <span class="wpaff-muted">
                                        <?php if ($row->woo_order_id) : ?>
                                            <a href="<?php echo esc_url(admin_url('post.php?post=' . (int)$row->woo_order_id . '&action=edit')); ?>">#<?php echo esc_html($row->woo_order_id); ?></a>
                                            · <?php echo esc_html($orderStatus($row->order_status)); ?>
                                            <?php if ($base !== null) : ?>
                                                · <?php echo esc_html(sprintf(__('base %s', 'wp-affiliate'), Helper::formatMoney($base, $row->commission_currency))); ?>
                                            <?php endif; ?>
                                        <?php else : ?>
                                            <?php esc_html_e('Comisión manual', 'wp-affiliate'); ?>
                                        <?php endif; ?>
                                        · <?php echo esc_html(Helper::formatDate($row->date_created, true, false)); ?>
                                    </span>
                                </td>
                                <td class="wpaff-num wpaff-strong"><?php echo esc_html(Helper::formatMoney($row->commission_amount, $row->commission_currency)); ?></td>
                                <td class="wpaff-actions">
                                    <button type="submit" class="button button-small wpaff-icon-button" name="commission_ids[]" value="<?php echo esc_attr($row->id); ?>"
                                            title="<?php esc_attr_e('Aprobar', 'wp-affiliate'); ?>" aria-label="<?php esc_attr_e('Aprobar', 'wp-affiliate'); ?>"
                                            onclick="this.form.bulk_status.value='approved';">
                                        <span class="dashicons dashicons-yes" aria-hidden="true"></span>
                                    </button>
                                    <button type="submit" class="button button-small wpaff-icon-button wpaff-icon-button--danger" name="commission_ids[]" value="<?php echo esc_attr($row->id); ?>"
                                            title="<?php esc_attr_e('Rechazar', 'wp-affiliate'); ?>" aria-label="<?php esc_attr_e('Rechazar', 'wp-affiliate'); ?>"
                                            onclick="this.form.bulk_status.value='rejected';">
                                        <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if (count($reviewQueue) > 1) : ?>
                    <p class="wpaff-panel__foot">
                        <button type="submit" class="button" name="approve_all" value="1"
                                onclick="this.form.bulk_status.value='approved'; this.form.querySelectorAll('[name=&quot;all_ids[]&quot;]').forEach(function(i){i.name='commission_ids[]';});">
                            <?php echo esc_html(sprintf(__('Aprobar las %d', 'wp-affiliate'), count($reviewQueue))); ?>
                        </button>
                    </p>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </section>

    <section class="wpaff-panel">
        <header class="wpaff-panel__head">
            <h2><?php esc_html_e('Pagos pendientes', 'wp-affiliate'); ?></h2>
            <?php if ($pendingPayouts) : ?>
                <a href="<?php echo esc_url(Helper::url('payouts', ['wpaff_currency' => $currency])); ?>"><?php esc_html_e('Ver todos', 'wp-affiliate'); ?></a>
            <?php endif; ?>
        </header>

        <?php if (empty($pendingPayouts)) : ?>
            <p class="wpaff-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e('No hay saldos pendientes de pago.', 'wp-affiliate'); ?></p>
        <?php else : ?>
            <table class="wpaff-table">
                <tbody>
                    <?php foreach ($pendingPayouts as $row) : ?>
                        <tr>
                            <td>
                                <a class="wpaff-strong" href="<?php echo esc_url(Helper::url('affiliates', ['id' => $row->affiliate_id])); ?>"><?php echo esc_html($name($row)); ?></a>
                                <span class="wpaff-muted"><?php echo esc_html($row->payment_email ?: $row->email); ?></span>
                            </td>
                            <td class="wpaff-num wpaff-strong"><?php echo esc_html(Helper::formatMoney($row->balance, $currency)); ?></td>
                            <td class="wpaff-actions">
                                <form method="post">
                                    <?php wp_nonce_field('wpaff_payout'); ?>
                                    <input type="hidden" name="wpaff_action" value="record_manual_payout">
                                    <input type="hidden" name="affiliate_id" value="<?php echo esc_attr($row->affiliate_id); ?>">
                                    <input type="hidden" name="currency" value="<?php echo esc_attr($currency); ?>">
                                    <input type="hidden" name="amount" value="<?php echo esc_attr(number_format((float)$row->balance, 2, '.', '')); ?>">
                                    <input type="hidden" name="send_email" value="1">
                                    <input type="hidden" name="wpaff_return" value="<?php echo esc_url($here); ?>">
                                    <button type="submit" class="button button-small"
                                            onclick="return confirm('<?php echo esc_js(sprintf(__('¿Registrar el pago de %1$s a %2$s? Se avisará al afiliado por email.', 'wp-affiliate'), Helper::formatMoney($row->balance, $currency), $name($row))); ?>');">
                                        <?php esc_html_e('Pagar', 'wp-affiliate'); ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="wpaff-panel__foot wpaff-muted"><?php esc_html_e('«Pagar» registra el pago del saldo completo. Para pagos parciales o con nota, usa la pantalla de Pagos.', 'wp-affiliate'); ?></p>
        <?php endif; ?>
    </section>

    <section class="wpaff-panel">
        <header class="wpaff-panel__head">
            <h2><?php esc_html_e('Últimos pedidos con afiliado', 'wp-affiliate'); ?></h2>
            <a href="<?php echo esc_url(Helper::url('orders')); ?>"><?php esc_html_e('Ver todos', 'wp-affiliate'); ?></a>
        </header>

        <?php if (empty($recentOrders)) : ?>
            <p class="wpaff-empty"><?php esc_html_e('Todavía no hay pedidos con afiliado.', 'wp-affiliate'); ?></p>
        <?php else : ?>
            <table class="wpaff-table">
                <tbody>
                    <?php foreach ($recentOrders as $row) : ?>
                        <tr>
                            <td>
                                <a class="wpaff-strong" href="<?php echo esc_url(admin_url('post.php?post=' . (int)$row->woo_order_id . '&action=edit')); ?>">#<?php echo esc_html($row->woo_order_id); ?></a>
                                <span class="wpaff-muted"><?php echo esc_html($name($row)); ?> · <?php echo esc_html(Helper::formatDate($row->ordered_at, true, false)); ?></span>
                            </td>
                            <td><span class="wpaff-order-status wpaff-order-status--<?php echo esc_attr($row->order_status); ?>"><?php echo esc_html($orderStatus($row->order_status)); ?></span></td>
                            <td class="wpaff-num"><?php echo esc_html(Helper::formatMoney($row->total_amount, $row->currency)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="wpaff-panel">
        <header class="wpaff-panel__head">
            <h2><?php esc_html_e('Afiliados con más comisiones', 'wp-affiliate'); ?></h2>
            <a href="<?php echo esc_url(Helper::url('affiliates')); ?>"><?php echo esc_html(sprintf(__('%1$d afiliados (%2$d aprobados)', 'wp-affiliate'), $summary['affiliates_total'], $summary['affiliates_approved'])); ?></a>
        </header>

        <?php if (empty($topAffiliates)) : ?>
            <p class="wpaff-empty"><?php esc_html_e('Todavía no hay comisiones aprobadas.', 'wp-affiliate'); ?></p>
        <?php else : ?>
            <table class="wpaff-table">
                <tbody>
                    <?php foreach ($topAffiliates as $row) : ?>
                        <tr>
                            <td>
                                <a class="wpaff-strong" href="<?php echo esc_url(Helper::url('affiliates', ['id' => $row->affiliate_id])); ?>"><?php echo esc_html($name($row)); ?></a>
                                <span class="wpaff-muted"><?php echo esc_html(sprintf(_n('%d comisión aprobada', '%d comisiones aprobadas', $row->num, 'wp-affiliate'), $row->num)); ?></span>
                            </td>
                            <td class="wpaff-num wpaff-strong"><?php echo esc_html(Helper::formatMoney($row->total, $currency)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

</div>
