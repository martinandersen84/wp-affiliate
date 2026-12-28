<?php

/**
 * Alta manual de un afiliado.
 *
 * @var array $values    Lo escrito antes, si el alta ha fallado.
 * @var array $programs
 * @var array $countries
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;
use WPAffiliate\App\Services\ReferralCodes;
?>

<p>
    <a href="<?php echo esc_url(Helper::url('affiliates')); ?>">&larr; <?php esc_html_e('Volver a afiliados', 'wp-affiliate'); ?></a>
</p>

<form method="post" class="wpaff-form">
    <?php wp_nonce_field('wpaff_affiliate_create'); ?>
    <input type="hidden" name="wpaff_action" value="create_affiliate">

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="first_name"><?php esc_html_e('Nombre', 'wp-affiliate'); ?></label></th>
            <td><input type="text" name="first_name" id="first_name" class="regular-text" required value="<?php echo esc_attr($values['first_name']); ?>"></td>
        </tr>
        <tr>
            <th scope="row"><label for="last_name"><?php esc_html_e('Apellidos', 'wp-affiliate'); ?></label></th>
            <td><input type="text" name="last_name" id="last_name" class="regular-text" value="<?php echo esc_attr($values['last_name']); ?>"></td>
        </tr>
        <tr>
            <th scope="row"><label for="email"><?php esc_html_e('Email', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="email" name="email" id="email" class="regular-text" required value="<?php echo esc_attr($values['email']); ?>">
                <p class="description"><?php esc_html_e('Si ya tiene cuenta en la tienda, usa el email de esa cuenta.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="program_id"><?php esc_html_e('Programa', 'wp-affiliate'); ?></label></th>
            <td>
                <select name="program_id" id="program_id" required>
                    <option value=""><?php esc_html_e('— Selecciona —', 'wp-affiliate'); ?></option>
                    <?php foreach ($programs as $program) : ?>
                        <option value="<?php echo esc_attr($program->id); ?>" <?php selected((int)$values['program_id'], (int)$program->id); ?>><?php echo esc_html($program->title); ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="referral_code"><?php esc_html_e('Código', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="referral_code" id="referral_code" class="regular-text code" autocomplete="off"
                       maxlength="<?php echo esc_attr(ReferralCodes::MAX_LENGTH); ?>" value="<?php echo esc_attr($values['referral_code']); ?>">
                <p class="description">
                    <?php
                    printf(
                        esc_html__('Opcional: entre %1$d y %2$d letras sin tilde, números o guiones. Si lo dejas vacío, se genera uno.', 'wp-affiliate'),
                        (int)ReferralCodes::MIN_LENGTH,
                        (int)ReferralCodes::MAX_LENGTH
                    );
                    ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="phone_number"><?php esc_html_e('Teléfono', 'wp-affiliate'); ?></label></th>
            <td><input type="tel" name="phone_number" id="phone_number" class="regular-text" value="<?php echo esc_attr($values['phone_number']); ?>"></td>
        </tr>
        <tr>
            <th scope="row"><label for="country"><?php esc_html_e('País', 'wp-affiliate'); ?></label></th>
            <td>
                <select name="country" id="country">
                    <option value=""><?php esc_html_e('— Sin indicar —', 'wp-affiliate'); ?></option>
                    <?php foreach ($countries as $key => $label) : ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($values['country'], $key); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Al crearlo', 'wp-affiliate'); ?></th>
            <td>
                <label class="wpaff-checkbox-block">
                    <input type="checkbox" name="create_user" value="1" <?php checked($values['create_user']); ?>>
                    <?php esc_html_e('Crear su cuenta en la tienda si no la tiene', 'wp-affiliate'); ?>
                </label>
                <p class="description"><?php esc_html_e('La necesita para entrar en su panel. WooCommerce le envía su email de cuenta nueva, con el enlace para elegir contraseña.', 'wp-affiliate'); ?></p>
                <br>
                <label class="wpaff-checkbox-block">
                    <input type="checkbox" name="send_email" value="1" <?php checked($values['send_email']); ?>>
                    <?php esc_html_e('Enviarle el email de afiliado aprobado, con su código, su enlace y el acceso a su panel', 'wp-affiliate'); ?>
                </label>
            </td>
        </tr>
    </table>

    <?php submit_button(__('Añadir afiliado', 'wp-affiliate')); ?>
</form>
