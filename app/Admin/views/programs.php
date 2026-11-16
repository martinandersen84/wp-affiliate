<?php

/**
 * @var array $programs
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Data;
use WPAffiliate\App\Admin\Helper;

$rateTypes = [
    'fixed'                => __('Importe fijo', 'wp-affiliate'),
    'percentage_per_sale'  => __('Porcentaje por venta', 'wp-affiliate'),
    'tier_based'           => __('Por tramos', 'wp-affiliate'),
    'rule_based'           => __('Por reglas', 'wp-affiliate'),
];
?>

<table class="wp-list-table widefat fixed striped">
    <thead>
        <tr>
            <th class="wpaff-col-id"><?php esc_html_e('ID', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Programa', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Tipo de comisión', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
            <th class="wpaff-num"><?php esc_html_e('Afiliados', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Vigencia', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Acciones', 'wp-affiliate'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($programs)) : ?>
            <tr>
                <td colspan="7"><?php esc_html_e('No hay programas creados.', 'wp-affiliate'); ?></td>
            </tr>
        <?php else : ?>
            <?php foreach ($programs as $program) : ?>
                <?php $deps = Data::programDependencies($program->id); ?>
                <tr>
                    <td><?php echo esc_html($program->id); ?></td>
                    <td>
                        <strong><?php echo esc_html($program->title); ?></strong>
                        <?php if ($program->is_default) : ?>
                            <span class="wpaff-badge wpaff-badge--info"><?php esc_html_e('Por defecto', 'wp-affiliate'); ?></span>
                        <?php endif; ?>
                        <?php if ($program->description) : ?>
                            <div class="wpaff-muted"><?php echo esc_html(wp_trim_words($program->description, 18)); ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html($rateTypes[$program->rate_type] ?? ($program->rate_type ?: '—')); ?></td>
                    <td><?php echo wp_kses_post(Helper::statusBadge($program->status)); ?></td>
                    <td class="wpaff-num"><?php echo esc_html(number_format_i18n($program->affiliates_count)); ?></td>
                    <td>
                        <?php
                        if ($program->start_date || $program->end_date) {
                            printf(
                                '%s → %s',
                                esc_html($program->start_date ? Helper::formatDate($program->start_date, false, false) : '—'),
                                esc_html($program->end_date ? Helper::formatDate($program->end_date, false, false) : '—')
                            );
                        } else {
                            esc_html_e('Sin límite', 'wp-affiliate');
                        }
                        ?>
                    </td>
                    <td class="wpaff-row-actions">
                        <a href="<?php echo esc_url(Helper::url('programs', ['action' => 'edit', 'id' => $program->id])); ?>"><?php esc_html_e('Editar', 'wp-affiliate'); ?></a>
                        <span class="wpaff-sep" aria-hidden="true">|</span>
                        <?php if ($deps['total'] > 0) : ?>
                            <span class="wpaff-muted" title="<?php echo esc_attr(sprintf(
                                __('%1$d afiliados, %2$d comisiones, %3$d pedidos', 'wp-affiliate'),
                                $deps['affiliates'],
                                $deps['commissions'],
                                $deps['orders']
                            )); ?>">
                                <?php esc_html_e('En uso — no se puede borrar', 'wp-affiliate'); ?>
                            </span>
                        <?php else : ?>
                            <form method="post" class="wpaff-inline-form">
                                <?php wp_nonce_field('wpaff_delete_program'); ?>
                                <input type="hidden" name="wpaff_action" value="delete_program">
                                <input type="hidden" name="program_id" value="<?php echo esc_attr($program->id); ?>">
                                <button type="submit" class="button-link wpaff-link-action wpaff-link-action--danger"
                                        onclick="return confirm('<?php echo esc_js(__('¿Borrar este programa definitivamente? Esta acción no se puede deshacer.', 'wp-affiliate')); ?>');">
                                    <?php esc_html_e('Borrar definitivamente', 'wp-affiliate'); ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<p class="description">
    <?php esc_html_e('El borrado definitivo solo está disponible para programas sin afiliados, comisiones ni pedidos asociados. Los programas en uso se pueden archivar, pero no eliminar, para no romper el histórico.', 'wp-affiliate'); ?>
</p>
