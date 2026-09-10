<?php

/**
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $perPage
 * @var string $currency
 * @var string $search
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;
?>

<form method="get" class="wpaff-filters">
    <input type="hidden" name="page" value="<?php echo esc_attr(WPAFF_PLUGIN_SLUG . '-payouts'); ?>">
    <input type="hidden" name="tab" value="pending">

    <p class="search-box">
        <input type="search" name="s" value="<?php echo esc_attr($search); ?>"
               placeholder="<?php esc_attr_e('Nombre o email', 'wp-affiliate'); ?>">
        <?php submit_button(__('Buscar', 'wp-affiliate'), '', '', false); ?>
    </p>
</form>

<p class="description">
    <?php esc_html_e('Afiliados con comisiones aprobadas todavía sin pagar. Registra el pago cuando lo hayas hecho por tu medio habitual (transferencia, Bizum, PayPal…).', 'wp-affiliate'); ?>
</p>

<table class="wp-list-table widefat fixed striped">
    <thead>
        <tr>
            <th><?php esc_html_e('Afiliado', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Email de pago', 'wp-affiliate'); ?></th>
            <th class="wpaff-num"><?php esc_html_e('Saldo', 'wp-affiliate'); ?></th>
            <th class="wpaff-col-action"><?php esc_html_e('Registrar pago', 'wp-affiliate'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)) : ?>
            <tr>
                <td colspan="4"><?php esc_html_e('No hay saldos pendientes de pago.', 'wp-affiliate'); ?></td>
            </tr>
        <?php else : ?>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td>
                        <a href="<?php echo esc_url(Helper::url('affiliates', ['id' => $row->affiliate_id])); ?>">
                            <strong><?php echo esc_html(trim($row->first_name . ' ' . $row->last_name) ?: $row->email); ?></strong>
                        </a>
                        <div class="wpaff-muted"><?php echo esc_html($row->email); ?></div>
                    </td>
                    <td><?php echo esc_html($row->payment_email ?: '—'); ?></td>
                    <td class="wpaff-num">
                        <strong><?php echo esc_html(Helper::formatMoney($row->balance, $currency)); ?></strong>
                    </td>
                    <td>
                        <form method="post" class="wpaff-payout-form">
                            <?php wp_nonce_field('wpaff_payout'); ?>
                            <input type="hidden" name="wpaff_action" value="record_manual_payout">
                            <input type="hidden" name="affiliate_id" value="<?php echo esc_attr($row->affiliate_id); ?>">
                            <input type="hidden" name="currency" value="<?php echo esc_attr($currency); ?>">

                            <input type="text" name="amount" class="small-text"
                                   value="<?php echo esc_attr(number_format((float)$row->balance, 2, '.', '')); ?>"
                                   aria-label="<?php esc_attr_e('Importe', 'wp-affiliate'); ?>">

                            <input type="text" name="admin_note" class="regular-text"
                                   placeholder="<?php esc_attr_e('Nota interna', 'wp-affiliate'); ?>"
                                   aria-label="<?php esc_attr_e('Nota interna', 'wp-affiliate'); ?>">

                            <label class="wpaff-inline-label">
                                <input type="checkbox" name="send_email" value="1" checked>
                                <?php esc_html_e('Avisar', 'wp-affiliate'); ?>
                            </label>

                            <button type="submit" class="button button-primary"
                                    onclick="return confirm('<?php echo esc_js(__('¿Registrar este pago? Se descontará del saldo del afiliado.', 'wp-affiliate')); ?>');">
                                <?php esc_html_e('Registrar', 'wp-affiliate'); ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php Helper::pagination($total, $page, $perPage); ?>
