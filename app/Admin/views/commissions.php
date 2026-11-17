<?php

/**
 * @var array $rows
 * @var int   $total
 * @var int   $page
 * @var int   $perPage
 * @var array $filters
 * @var array $counts
 * @var array $affiliates
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;

$statusTabs = [
    ''         => __('Todas', 'wp-affiliate'),
    'pending'  => __('Pendientes', 'wp-affiliate'),
    'approved' => __('Aprobadas', 'wp-affiliate'),
    'rejected' => __('Rechazadas', 'wp-affiliate'),
];
?>

<ul class="subsubsub">
    <?php $i = 0; foreach ($statusTabs as $key => $label) : $i++; ?>
        <li>
            <a href="<?php echo esc_url(Helper::url('commissions', $key ? ['status' => $key] : [])); ?>"
               class="<?php echo $filters['status'] === $key ? 'current' : ''; ?>">
                <?php echo esc_html($label); ?>
                <span class="count">(<?php echo esc_html(number_format_i18n($counts[$key] ?? 0)); ?>)</span>
            </a>
            <?php echo $i < count($statusTabs) ? ' |' : ''; ?>
        </li>
    <?php endforeach; ?>
</ul>

<form method="get" class="wpaff-filters">
    <input type="hidden" name="page" value="<?php echo esc_attr(WPAFF_PLUGIN_SLUG . '-commissions'); ?>">
    <?php if ($filters['status']) : ?>
        <input type="hidden" name="status" value="<?php echo esc_attr($filters['status']); ?>">
    <?php endif; ?>

    <p class="search-box">
        <select name="affiliate_id">
            <option value=""><?php esc_html_e('Todos los afiliados', 'wp-affiliate'); ?></option>
            <?php foreach ($affiliates as $affiliate) : ?>
                <option value="<?php echo esc_attr($affiliate->id); ?>" <?php selected((string)$filters['affiliate_id'], (string)$affiliate->id); ?>>
                    <?php echo esc_html(trim($affiliate->first_name . ' ' . $affiliate->last_name) ?: $affiliate->email); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="search" name="s" value="<?php echo esc_attr($filters['search']); ?>"
               placeholder="<?php esc_attr_e('Buscar afiliado o pedido', 'wp-affiliate'); ?>">

        <?php submit_button(__('Filtrar', 'wp-affiliate'), '', '', false); ?>
    </p>
</form>

<form method="post">
    <?php wp_nonce_field('wpaff_commissions_bulk'); ?>
    <input type="hidden" name="wpaff_action" value="bulk_commissions">

    <div class="tablenav top">
        <div class="alignleft actions bulkactions">
            <select name="bulk_status">
                <option value=""><?php esc_html_e('Acciones en lote', 'wp-affiliate'); ?></option>
                <option value="approved"><?php esc_html_e('Aprobar', 'wp-affiliate'); ?></option>
                <option value="rejected"><?php esc_html_e('Rechazar', 'wp-affiliate'); ?></option>
                <option value="pending"><?php esc_html_e('Marcar como pendiente', 'wp-affiliate'); ?></option>
            </select>
            <?php submit_button(__('Aplicar', 'wp-affiliate'), 'action', '', false); ?>
        </div>
    </div>

    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <td class="manage-column column-cb check-column">
                    <input type="checkbox" onclick="jQuery('.wpaff-check').prop('checked', this.checked);">
                </td>
                <th class="wpaff-col-id"><?php esc_html_e('ID', 'wp-affiliate'); ?></th>
                <th><?php esc_html_e('Pedido', 'wp-affiliate'); ?></th>
                <th><?php esc_html_e('Afiliado', 'wp-affiliate'); ?></th>
                <th><?php esc_html_e('Programa', 'wp-affiliate'); ?></th>
                <th class="wpaff-num"><?php esc_html_e('Comisión', 'wp-affiliate'); ?></th>
                <th><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
                <th><?php esc_html_e('Fecha', 'wp-affiliate'); ?></th>
                <th><?php esc_html_e('Acciones', 'wp-affiliate'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)) : ?>
                <tr>
                    <td colspan="9"><?php esc_html_e('No hay comisiones que coincidan con el filtro.', 'wp-affiliate'); ?></td>
                </tr>
            <?php else : ?>
                <?php foreach ($rows as $row) : ?>
                    <tr>
                        <th scope="row" class="check-column">
                            <input type="checkbox" class="wpaff-check" name="commission_ids[]" value="<?php echo esc_attr($row->id); ?>">
                        </th>
                        <td><?php echo esc_html($row->id); ?></td>
                        <td>
                            <?php if (!empty($row->woo_order_id)) : ?>
                                <a href="<?php echo esc_url(admin_url('post.php?post=' . $row->woo_order_id . '&action=edit')); ?>">
                                    #<?php echo esc_html($row->woo_order_id); ?>
                                </a>
                            <?php else : ?>
                                <span class="wpaff-muted"><?php esc_html_e('Manual', 'wp-affiliate'); ?></span>
                            <?php endif; ?>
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
                        <td><?php echo esc_html($row->program_name ?: '—'); ?></td>
                        <td class="wpaff-num">
                            <strong><?php echo esc_html(Helper::formatMoney($row->commission_amount, $row->commission_currency)); ?></strong>
                        </td>
                        <td>
                            <?php echo wp_kses_post(Helper::statusBadge($row->status)); ?>
                            <?php if (!empty($row->affiliate_note)) : ?>
                                <div class="wpaff-note" title="<?php esc_attr_e('Nota visible para el afiliado', 'wp-affiliate'); ?>">
                                    <span class="dashicons dashicons-format-chat" aria-hidden="true"></span>
                                    <?php echo esc_html($row->affiliate_note); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html(Helper::formatDate($row->date_created)); ?></td>
                        <td class="wpaff-row-actions">
                            <a href="<?php echo esc_url(Helper::url('commissions', ['action' => 'edit', 'id' => $row->id])); ?>">
                                <?php esc_html_e('Editar', 'wp-affiliate'); ?>
                            </a>
                            <?php if ($row->status !== 'approved') : ?>
                                | <button type="submit" class="button-link wpaff-link-action"
                                          name="single_action" value="approve:<?php echo esc_attr($row->id); ?>"
                                          onclick="return wpaffSingle(this, 'approved');">
                                    <?php esc_html_e('Aprobar', 'wp-affiliate'); ?>
                                </button>
                            <?php endif; ?>
                            <?php if ($row->status !== 'rejected') : ?>
                                | <button type="submit" class="button-link wpaff-link-action wpaff-link-action--danger"
                                          name="single_action" value="reject:<?php echo esc_attr($row->id); ?>"
                                          onclick="return wpaffSingle(this, 'rejected');">
                                    <?php esc_html_e('Rechazar', 'wp-affiliate'); ?>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php Helper::pagination($total, $page, $perPage); ?>
</form>

<script>
    // Las acciones por fila reutilizan el envio en lote: marcan solo esa comision.
    function wpaffSingle(button, status) {
        var form = button.form;
        var id = button.value.split(':')[1];

        form.querySelectorAll('.wpaff-check').forEach(function (checkbox) {
            checkbox.checked = (checkbox.value === id);
        });

        form.querySelector('[name="bulk_status"]').value = status;

        return true;
    }
</script>
