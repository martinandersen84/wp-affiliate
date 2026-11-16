<?php
/**
 * Pagos recibidos.
 *
 * @var array $rows
 * @var int   $total
 * @var int   $page
 * @var int   $perPage
 * @var string $view
 */

use WPAffiliate\App\Front\Rewards;
use WPAffiliate\App\Helpers\Functions;

defined('ABSPATH') or exit;

if (empty($rows)) : ?>
    <div class="woocommerce-info woocommerce-message woocommerce-message--info">
        <?php esc_html_e('Todavía no has recibido pagos. Tu saldo se paga cuando las comisiones están aprobadas.', 'wp-affiliate'); ?>
    </div>
    <?php return;
endif; ?>

<table class="woocommerce-table shop_table shop_table_responsive rewards-panel__table">
    <thead>
        <tr>
            <th scope="col"><?php esc_html_e('Fecha', 'wp-affiliate'); ?></th>
            <th scope="col"><?php esc_html_e('Importe', 'wp-affiliate'); ?></th>
            <th scope="col"><?php esc_html_e('Método', 'wp-affiliate'); ?></th>
            <th scope="col"><?php esc_html_e('Nota', 'wp-affiliate'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $row) : ?>
            <tr>
                <td data-title="<?php esc_attr_e('Fecha', 'wp-affiliate'); ?>"><?php echo esc_html(Rewards::date($row->paid_at ?: $row->created_at)); ?></td>
                <td data-title="<?php esc_attr_e('Importe', 'wp-affiliate'); ?>"><strong><?php echo esc_html(Functions::formatMoney($row->amount, $row->currency)); ?></strong></td>
                <td data-title="<?php esc_attr_e('Método', 'wp-affiliate'); ?>"><?php echo esc_html(Rewards::sourceLabel($row->payment_source)); ?></td>
                <td data-title="<?php esc_attr_e('Nota', 'wp-affiliate'); ?>"><?php echo $row->affiliate_note ? esc_html($row->affiliate_note) : '—'; ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php echo Rewards::pagination($total, $page, $perPage, $view); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
