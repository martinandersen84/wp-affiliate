<?php
/**
 * Comisiones del afiliado.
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
        <?php esc_html_e('Aún no hay ventas con tu código. Cuando alguien compre con él, lo verás aquí.', 'wp-affiliate'); ?>
    </div>
    <?php return;
endif; ?>

<table class="woocommerce-table shop_table shop_table_responsive rewards-panel__table">
    <thead>
        <tr>
            <th scope="col"><?php esc_html_e('Fecha', 'wp-affiliate'); ?></th>
            <th scope="col"><?php esc_html_e('Pedido', 'wp-affiliate'); ?></th>
            <th scope="col"><?php esc_html_e('Venta', 'wp-affiliate'); ?></th>
            <th scope="col"><?php esc_html_e('Tu comisión', 'wp-affiliate'); ?></th>
            <th scope="col"><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $row) :
            $base = $row->calculated_total_amount !== null ? $row->calculated_total_amount : $row->total_amount;
            ?>
            <tr>
                <td data-title="<?php esc_attr_e('Fecha', 'wp-affiliate'); ?>"><?php echo esc_html(Rewards::date($row->date_created)); ?></td>
                <td data-title="<?php esc_attr_e('Pedido', 'wp-affiliate'); ?>">
                    <?php echo $row->woo_order_id ? esc_html('#' . $row->woo_order_id) : esc_html__('Ajuste', 'wp-affiliate'); ?>
                </td>
                <td data-title="<?php esc_attr_e('Venta', 'wp-affiliate'); ?>">
                    <?php echo $base !== null ? esc_html(Functions::formatMoney($base, $row->commission_currency)) : '—'; ?>
                </td>
                <td data-title="<?php esc_attr_e('Tu comisión', 'wp-affiliate'); ?>">
                    <strong><?php echo esc_html(Functions::formatMoney($row->commission_amount, $row->commission_currency)); ?></strong>
                </td>
                <td data-title="<?php esc_attr_e('Estado', 'wp-affiliate'); ?>">
                    <span class="rewards-panel__status is-<?php echo esc_attr($row->status); ?>"><?php echo esc_html(Rewards::statusLabel($row->status)); ?></span>
                    <?php if (!empty($row->affiliate_note)) : ?>
                        <span class="rewards-panel__note"><?php echo esc_html($row->affiliate_note); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<p class="rewards-panel__muted"><?php esc_html_e('Las comisiones se aprueban cuando el pedido se completa y pasa el plazo de devolución.', 'wp-affiliate'); ?></p>

<?php echo Rewards::pagination($total, $page, $perPage, $view); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML escapado al construirlo ?>
