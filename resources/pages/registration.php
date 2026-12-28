<?php

/**
 * Formulario publico de registro de afiliados.
 *
 * @var string $email
 * @var string $firstName
 * @var string $lastName
 * @var string $default_country_code
 * @var array  $countries
 * @var array  $nonce
 * @var string $actionName
 * @var array  $colors
 * @var string $affiliate_success_message
 */

defined("ABSPATH") or exit;

// El boton lleva los colores de Ajustes > Datos de la tienda: los del tema
// podian dejarlo en blanco sobre gris claro.
$buttonBg = sanitize_hex_color($colors['primary_color'] ?? '') ?: '#000000';
$buttonText = sanitize_hex_color($colors['secondary_color'] ?? '') ?: '#ffffff';
?>

<div id="wpaff-registration-block" style="--wpaff-btn-bg: <?php echo esc_attr($buttonBg); ?>; --wpaff-btn-text: <?php echo esc_attr($buttonText); ?>;">
    <form action="" method="POST" id="wpaff-registration-form" novalidate>
        <input type="hidden" id="g-recaptcha-response" name="g-recaptcha-response">
        <input type="hidden" name="_wp_nonce_key" value="<?php echo esc_attr($nonce['_wp_nonce_key']); ?>">
        <input type="hidden" name="_wp_nonce" value="<?php echo esc_attr($nonce['_wp_nonce']); ?>">
        <input type="hidden" name="action" value="<?php echo esc_attr($actionName); ?>" id="wp_relay_action_name">

        <div class="wpaff-two-columns">
            <div class="wpaff-field-section">
                <label for="aff_first_name"><?php esc_html_e('Nombre', 'wp-affiliate'); ?> <span class="wpaff-mandatory-field">*</span></label>
                <input class="wpaff-input input-text affiliate-field" name="first_name" id="aff_first_name" type="text"
                       autocomplete="given-name" value="<?php echo esc_attr($firstName); ?>">
                <p class="wpaff-text-danger" role="alert"></p>
            </div>

            <div class="wpaff-field-section">
                <label for="aff_last_name"><?php esc_html_e('Apellidos', 'wp-affiliate'); ?> <span class="wpaff-mandatory-field">*</span></label>
                <input class="wpaff-input input-text affiliate-field" name="last_name" id="aff_last_name" type="text"
                       autocomplete="family-name" value="<?php echo esc_attr($lastName); ?>">
                <p class="wpaff-text-danger" role="alert"></p>
            </div>
        </div>

        <div class="wpaff-two-columns">
            <div class="wpaff-field-section">
                <label for="aff_email"><?php esc_html_e('Email', 'wp-affiliate'); ?> <span class="wpaff-mandatory-field">*</span></label>
                <input class="wpaff-input input-text affiliate-field" name="email" id="aff_email" type="email"
                       autocomplete="email" value="<?php echo esc_attr($email); ?>">
                <p class="wpaff-text-danger" role="alert"></p>
            </div>

            <div class="wpaff-field-section">
                <label for="aff_phone_number"><?php esc_html_e('Teléfono', 'wp-affiliate'); ?> <span class="wpaff-mandatory-field">*</span></label>
                <input class="wpaff-input input-text affiliate-field" name="phone_number" id="aff_phone_number" type="tel"
                       autocomplete="tel">
                <p class="wpaff-text-danger" role="alert"></p>
            </div>
        </div>

        <div class="wpaff-field-section">
            <label for="aff_country"><?php esc_html_e('País', 'wp-affiliate'); ?> <span class="wpaff-mandatory-field">*</span></label>
            <select class="affiliate-field" name="country" id="aff_country" autocomplete="country">
                <option value=""><?php esc_html_e('Elige tu país', 'wp-affiliate'); ?></option>
                <?php foreach ($countries as $value => $label) : ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($default_country_code, $value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="wpaff-text-danger" role="alert"></p>
        </div>

        <div class="wpaff-field-section">
            <label for="aff_social_links"><?php esc_html_e('Redes sociales o web', 'wp-affiliate'); ?> <span class="wpaff-optional"><?php esc_html_e('(opcional)', 'wp-affiliate'); ?></span></label>
            <ul class="wpaff-social-list" id="wpaff-social-list" hidden></ul>
            <div class="wpaff-social-row">
                <?php // Sin name: lo que se envia es la lista de enlaces añadidos. ?>
                <input class="wpaff-input input-text affiliate-field" id="aff_social_links" type="text" inputmode="url"
                       autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="instagram.com/tu_usuario">
                <button type="button" class="wpaff-social-add" id="wpaff-social-add"><span aria-hidden="true">+</span> <?php esc_html_e('Añadir', 'wp-affiliate'); ?></button>
            </div>
            <p class="wpaff-text-danger" role="alert"></p>
        </div>

        <?php do_action('wpaff_wpaff-store-front-custom-fields'); ?>

        <div class="wpaff-save-button">
            <p class="wpaff-text-danger" id="wpaff-form-message" role="alert"></p>
            <button class="wpaff-reg-btn" type="submit" id="wpaff-reg-btn">
                <span><?php esc_html_e('Registrarme', 'wp-affiliate'); ?></span>
            </button>
        </div>
    </form>

    <div id="confirmation-block" class="hide" role="status" tabindex="-1">
        <?php echo wp_kses_post($affiliate_success_message); ?>
    </div>
</div>
