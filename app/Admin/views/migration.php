<?php

/**
 * @var array  $preview
 * @var bool   $done
 * @var string $doneAt
 */

defined('ABSPATH') or exit;

$totalOldRows = array_sum(array_column($preview, 'old_rows'));
$totalNewRows = array_sum(array_column($preview, 'new_rows'));
?>

<?php if ($done) : ?>
    <div class="notice notice-success inline">
        <p>
            <?php
            printf(
                esc_html__('La migración ya se ejecutó el %s. Puedes volver a lanzarla si necesitas repetirla.', 'wp-affiliate'),
                esc_html($doneAt)
            );
            ?>
        </p>
    </div>
<?php endif; ?>

<p>
    <?php esc_html_e('Copia los datos del plugin anterior (Relay Affiliate / WPRelay Pro) a las tablas de WP Affiliate.', 'wp-affiliate'); ?>
</p>

<div class="notice notice-warning inline">
    <p>
        <strong><?php esc_html_e('Antes de empezar:', 'wp-affiliate'); ?></strong>
        <?php esc_html_e('haz una copia de seguridad de la base de datos y desactiva el plugin antiguo para que los dos no registren la misma venta dos veces.', 'wp-affiliate'); ?>
    </p>
    <p>
        <?php esc_html_e('La migración copia los datos, no los mueve: las tablas del plugin anterior se quedan intactas.', 'wp-affiliate'); ?>
    </p>
</div>

<table class="wp-list-table widefat fixed striped">
    <thead>
        <tr>
            <th><?php esc_html_e('Tabla', 'wp-affiliate'); ?></th>
            <th class="wpaff-num"><?php esc_html_e('Filas en origen', 'wp-affiliate'); ?></th>
            <th class="wpaff-num"><?php esc_html_e('Filas en destino', 'wp-affiliate'); ?></th>
            <th><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($preview as $row) : ?>
            <tr>
                <td><code><?php echo esc_html($row['table']); ?></code></td>
                <td class="wpaff-num"><?php echo $row['old_exists'] ? esc_html(number_format_i18n($row['old_rows'])) : '—'; ?></td>
                <td class="wpaff-num"><?php echo $row['new_exists'] ? esc_html(number_format_i18n($row['new_rows'])) : '—'; ?></td>
                <td>
                    <?php if (!$row['old_exists']) : ?>
                        <span class="wpaff-muted"><?php esc_html_e('No existe en origen', 'wp-affiliate'); ?></span>
                    <?php elseif ((int)$row['old_rows'] === 0 && (int)$row['new_rows'] === 0) : ?>
                        <span class="wpaff-badge"><?php esc_html_e('Vacía', 'wp-affiliate'); ?></span>
                    <?php elseif ($row['new_rows'] > 0) : ?>
                        <span class="wpaff-badge wpaff-badge--info"><?php esc_html_e('Destino con datos', 'wp-affiliate'); ?></span>
                    <?php else : ?>
                        <span class="wpaff-badge wpaff-badge--pending"><?php esc_html_e('Pendiente', 'wp-affiliate'); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th><?php esc_html_e('Total', 'wp-affiliate'); ?></th>
            <th class="wpaff-num"><?php echo esc_html(number_format_i18n($totalOldRows)); ?></th>
            <th class="wpaff-num"><?php echo esc_html(number_format_i18n($totalNewRows)); ?></th>
            <th></th>
        </tr>
    </tfoot>
</table>

<h2><?php esc_html_e('Además se migran', 'wp-affiliate'); ?></h2>

<ul class="ul-disc">
    <li><?php esc_html_e('Los ajustes del plugin (opción rwpa_plugin_settings).', 'wp-affiliate'); ?></li>
    <li><?php esc_html_e('Los metadatos de afiliado en los pedidos, tanto en postmeta como en las tablas HPOS de WooCommerce. Se copian con la clave nueva y se conservan los originales.', 'wp-affiliate'); ?></li>
    <li><?php esc_html_e('Los metadatos de los cupones de afiliado, también por copia.', 'wp-affiliate'); ?></li>
    <li>
        <?php esc_html_e('Las aprobaciones automáticas de comisión encoladas en Action Scheduler. Estas sí se reasignan al hook nuevo, para que no se aprueben dos veces.', 'wp-affiliate'); ?>
    </li>
</ul>

<form method="post" class="wpaff-form">
    <?php wp_nonce_field('wpaff_migrate'); ?>
    <input type="hidden" name="wpaff_action" value="run_migration">

    <?php if ($totalNewRows > 0) : ?>
        <p>
            <label>
                <input type="checkbox" name="overwrite" value="1">
                <?php esc_html_e('Vaciar las tablas de destino antes de copiar (si no, se saltan las que ya tienen datos)', 'wp-affiliate'); ?>
            </label>
        </p>
    <?php endif; ?>

    <p>
        <button type="submit" class="button button-primary"
                onclick="return confirm('<?php echo esc_js(__('¿Ejecutar la migración ahora? Asegúrate de tener una copia de seguridad.', 'wp-affiliate')); ?>');">
            <?php esc_html_e('Ejecutar migración', 'wp-affiliate'); ?>
        </button>
    </p>
</form>
