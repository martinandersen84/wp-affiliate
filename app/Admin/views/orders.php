<?php

/**
 * @var array $rows
 * @var int   $total
 * @var int   $page
 * @var int   $perPage
 * @var array $filters
 * @var array $affiliates
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;

$mediums = [
    ''          => __('Todos los orígenes', 'wp-affiliate'),
    'link'      => __('Enlace', 'wp-affiliate'),
    'coupon'    => __('Cupón', 'wp-affiliate'),
    'recurring' => __('Recurrente', 'wp-affiliate'),
    'manual'    => __('Manual', 'wp-affiliate'),
];
?>

<form method="get" class="wpaff-filters">
    <input type="hidden" name="page" value="<?php echo esc_attr(WPAFF_PLUGIN_SLUG . '-orders'); ?>">

    <p class="search-box">
        <select name="affiliate_id">
            <option value=""><?php esc_html_e('Todos los afiliados', 'wp-affiliate'); ?></option>
            <?php foreach ($affiliates as $affiliate) : ?>
                <option value="<?php echo esc_attr($affiliate->id); ?>" <?php selected((string)$filters['affiliate_id'], (string)$affiliate->id); ?>>
                    <?php echo esc_html(trim($affiliate->first_name . ' ' . $affiliate->last_name) ?: $affiliate->email); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="medium">
            <?php foreach ($mediums as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($filters['medium'], $value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="search" name="s" value="<?php echo esc_attr($filters['search']); ?>"
               placeholder="<?php esc_attr_e('Nº de pedido o afiliado', 'wp-affiliate'); ?>">

        <?php submit_button(__('Filtrar', 'wp-affiliate'), '', '', false); ?>
    </p>
</form>

<table class="wp-list-table widefat fixed striped">
    <thead>
        <tr>
            <th><?php esc_html_e('Pedido', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Afiliado', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Origen', 'wp-affiliate'); ?></th>
            <th class="wpaff-num"><?php esc_html_e('Total', 'wp-affiliate'); ?></th>
            <th class="wpaff-num"><?php esc_html_e('Base comisionable', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Fecha', 'wp-affiliate'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)) : ?>
            <tr>
                <td colspan="7"><?php esc_html_e('No hay pedidos que coincidan con el filtro.', 'wp-affiliate'); ?></td>
            </tr>
        <?php else : ?>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td>
                        <a href="<?php echo esc_url(admin_url('post.php?post=' . $row->woo_order_id . '&action=edit')); ?>">
                            <strong>#<?php echo esc_html($row->woo_order_id); ?></strong>
                        </a>
                    </td>
                    <td>
                        <?php if ($row->affiliate_id) : ?>
                            <a href="<?php echo esc_url(Helper::url('affiliates', ['id' => $row->affiliate_id])); ?>">
                                <?php echo esc_html(trim($row->first_name . ' ' . $row->last_name) ?: $row->email); ?>
                            </a>
                        <?php else : ?>
                            &mdash;
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html($mediums[$row->medium] ?? $row->medium); ?></td>
                    <td class="wpaff-num"><?php echo esc_html(Helper::formatMoney($row->total_amount, $row->currency)); ?></td>
                    <td class="wpaff-num"><?php echo esc_html(Helper::formatMoney($row->calculated_total_amount, $row->currency)); ?></td>
                    <td><span class="wpaff-order-status wpaff-order-status--<?php echo esc_attr($row->order_status); ?>"><?php echo esc_html(function_exists('wc_get_order_status_name') ? wc_get_order_status_name($row->order_status) : $row->order_status); ?></span></td>
                    <td><?php echo esc_html(Helper::formatDate($row->ordered_at)); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php Helper::pagination($total, $page, $perPage); ?>
