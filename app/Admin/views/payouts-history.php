<?php

/**
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $perPage
 * @var string $source
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;

$sources = [
    ''       => __('Todos los métodos', 'wp-affiliate'),
    'manual' => __('Manual', 'wp-affiliate'),
    'wallet' => __('Wallet', 'wp-affiliate'),
    'coupon' => __('Cupón', 'wp-affiliate'),
];
?>

<form method="get" class="wpaff-filters">
    <input type="hidden" name="page" value="<?php echo esc_attr(WPAFF_PLUGIN_SLUG . '-payouts'); ?>">
    <input type="hidden" name="tab" value="history">

    <p class="search-box">
        <select name="source">
            <?php foreach ($sources as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($source, $value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php submit_button(__('Filtrar', 'wp-affiliate'), '', '', false); ?>
    </p>
</form>

<table class="wp-list-table widefat fixed striped">
    <thead>
        <tr>
            <th class="wpaff-col-id"><?php esc_html_e('ID', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Afiliado', 'wp-affiliate'); ?></th>
            <th class="wpaff-num"><?php esc_html_e('Importe', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Método', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Nota interna', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Fecha', 'wp-affiliate'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)) : ?>
            <tr>
                <td colspan="7"><?php esc_html_e('Todavía no se ha registrado ningún pago.', 'wp-affiliate'); ?></td>
            </tr>
        <?php else : ?>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td><?php echo esc_html($row->id); ?></td>
                    <td>
                        <?php if ($row->affiliate_id) : ?>
                            <a href="<?php echo esc_url(Helper::url('affiliates', ['id' => $row->affiliate_id])); ?>">
                                <?php echo esc_html(trim($row->first_name . ' ' . $row->last_name) ?: $row->email); ?>
                            </a>
                        <?php else : ?>
                            &mdash;
                        <?php endif; ?>
                    </td>
                    <td class="wpaff-num">
                        <strong><?php echo esc_html(Helper::formatMoney($row->amount, $row->currency)); ?></strong>
                    </td>
                    <td><?php echo esc_html($sources[$row->payment_source] ?? $row->payment_source); ?></td>
                    <td><?php echo wp_kses_post(Helper::statusBadge($row->status)); ?></td>
                    <td><?php echo esc_html($row->admin_note ?: '—'); ?></td>
                    <td><?php echo esc_html(Helper::formatDate($row->paid_at)); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php Helper::pagination($total, $page, $perPage); ?>
