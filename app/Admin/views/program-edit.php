<?php

/**
 * Edicion de un programa: nombre y texto que ven sus afiliados.
 *
 * @var object $program
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;
use WPAffiliate\App\Front\Rewards;
?>

<p><a href="<?php echo esc_url(Helper::url('programs')); ?>">&larr; <?php esc_html_e('Volver a programas', 'wp-affiliate'); ?></a></p>

<form method="post" class="wpaff-form">
    <?php wp_nonce_field('wpaff_update_program'); ?>
    <input type="hidden" name="wpaff_action" value="update_program">
    <input type="hidden" name="program_id" value="<?php echo esc_attr($program->id); ?>">

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="program_title"><?php esc_html_e('Nombre', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="title" id="program_title" class="regular-text" value="<?php echo esc_attr($program->title); ?>" required>
                <p class="description"><?php esc_html_e('Solo lo ves tú.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="program_description"><?php esc_html_e('Texto para el afiliado', 'wp-affiliate'); ?></label></th>
            <td>
                <textarea name="description" id="program_description" class="large-text" rows="4"><?php echo esc_textarea((string)$program->description); ?></textarea>
                <p class="description">
                    <?php
                    printf(
                        esc_html__('Aparece en «Comparte y gana» del panel %s de los afiliados de este programa. Cada programa tiene el suyo. Si lo dejas vacío, se muestra lo que gana el afiliado y el descuento de su código cuando se puede calcular.', 'wp-affiliate'),
                        '<strong>' . esc_html(Rewards::label()) . '</strong>'
                    );
                    ?>
                </p>
                <p class="description"><?php esc_html_e('También va en el email de afiliado aprobado, para explicarle qué ofrece su código.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Nuevos registros', 'wp-affiliate'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="auto_approve" value="1" <?php checked(!empty($program->auto_approve)); ?>>
                    <?php esc_html_e('Aprobar automáticamente', 'wp-affiliate'); ?>
                </label>
                <p class="description"><?php esc_html_e('Si no, cada registro queda pendiente hasta que lo apruebes en su ficha de Afiliados.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
    </table>

    <?php submit_button(__('Guardar programa', 'wp-affiliate')); ?>
</form>
