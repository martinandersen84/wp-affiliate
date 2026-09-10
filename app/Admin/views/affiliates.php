<?php

/**
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $perPage
 * @var array  $filters
 * @var array  $counts
 * @var string $currency
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;

$statusTabs = [
    ''         => __('Todos', 'wp-affiliate'),
    'approved' => __('Aprobados', 'wp-affiliate'),
    'pending'  => __('Pendientes', 'wp-affiliate'),
    'rejected' => __('Rechazados', 'wp-affiliate'),
];
?>

<ul class="subsubsub">
    <?php $i = 0; foreach ($statusTabs as $key => $label) : $i++; ?>
        <li>
            <a href="<?php echo esc_url(Helper::url('affiliates', $key ? ['status' => $key] : [])); ?>"
               class="<?php echo $filters['status'] === $key ? 'current' : ''; ?>">
                <?php echo esc_html($label); ?>
                <span class="count">(<?php echo esc_html(number_format_i18n($counts[$key] ?? 0)); ?>)</span>
            </a>
            <?php echo $i < count($statusTabs) ? ' |' : ''; ?>
        </li>
    <?php endforeach; ?>
</ul>

<form method="get" class="wpaff-filters">
    <input type="hidden" name="page" value="<?php echo esc_attr(WPAFF_PLUGIN_SLUG . '-affiliates'); ?>">
    <?php if ($filters['status']) : ?>
        <input type="hidden" name="status" value="<?php echo esc_attr($filters['status']); ?>">
    <?php endif; ?>

    <p class="search-box">
        <input type="search" name="s" value="<?php echo esc_attr($filters['search']); ?>"
               placeholder="<?php esc_attr_e('Nombre, email o código', 'wp-affiliate'); ?>">
        <?php submit_button(__('Buscar', 'wp-affiliate'), '', '', false); ?>
    </p>
</form>

<table class="wp-list-table widefat fixed striped">
    <thead>
        <tr>
            <th class="wpaff-col-id"><?php esc_html_e('ID', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Afiliado', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Código', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Programa', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
            <th class="wpaff-num"><?php esc_html_e('Saldo', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Alta', 'wp-affiliate'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)) : ?>
            <tr>
                <td colspan="7"><?php esc_html_e('No hay afiliados que coincidan con el filtro.', 'wp-affiliate'); ?></td>
            </tr>
        <?php else : ?>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td><?php echo esc_html($row->id); ?></td>
                    <td>
                        <a href="<?php echo esc_url(Helper::url('affiliates', ['id' => $row->id])); ?>">
                            <strong><?php echo esc_html(trim($row->first_name . ' ' . $row->last_name) ?: $row->email); ?></strong>
                        </a>
                        <div class="wpaff-muted"><?php echo esc_html($row->email); ?></div>
                    </td>
                    <td><code><?php echo esc_html($row->referral_code ?: '—'); ?></code></td>
                    <td><?php echo esc_html($row->program_name ?: '—'); ?></td>
                    <td><?php echo wp_kses_post(Helper::statusBadge($row->status)); ?></td>
                    <td class="wpaff-num"><?php echo esc_html(Helper::formatMoney($row->balance, $currency)); ?></td>
                    <td><?php echo esc_html(Helper::formatDate($row->date_registered)); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php Helper::pagination($total, $page, $perPage); ?>
