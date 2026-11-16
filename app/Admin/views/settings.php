<?php

/**
 * @var array $settings
 * @var array $programs
 * @var array $pages
 * @var array $statuses
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\Updater;

$general   = $settings['general_settings'] ?? [];
$affiliate = $settings['affiliate_settings'] ?? [];
$emails    = $settings['email_settings'] ?? [];
$account   = $settings['account_settings'] ?? [];

$successStatuses = $affiliate['successful_order_status'] ?? ['processing', 'completed'];
$failureStatuses = $affiliate['failure_order_status'] ?? ['cancelled', 'refunded'];

// wc_get_order_statuses devuelve claves con prefijo wc-; el plugin las guarda sin el.
$statusOptions = [];

foreach ($statuses as $key => $label) {
    $statusOptions[preg_replace('/^wc-/', '', $key)] = $label;
}

if (empty($statusOptions)) {
    $statusOptions = [
        'pending'    => __('Pendiente de pago', 'wp-affiliate'),
        'processing' => __('Procesando', 'wp-affiliate'),
        'on-hold'    => __('En espera', 'wp-affiliate'),
        'completed'  => __('Completado', 'wp-affiliate'),
        'cancelled'  => __('Cancelado', 'wp-affiliate'),
        'refunded'   => __('Reembolsado', 'wp-affiliate'),
        'failed'     => __('Fallido', 'wp-affiliate'),
    ];
}

$autoApprove = !empty($affiliate['general']['auto_approve_commission']);
?>

<form method="post" class="wpaff-form">
    <?php wp_nonce_field('wpaff_settings'); ?>
    <input type="hidden" name="wpaff_action" value="save_settings">

    <h2><?php esc_html_e('Comisiones', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><?php esc_html_e('Aprobación automática', 'wp-affiliate'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="auto_approve_commission" value="1" <?php checked($autoApprove); ?>>
                    <?php esc_html_e('Aprobar las comisiones automáticamente', 'wp-affiliate'); ?>
                </label>
                <p class="description">
                    <?php esc_html_e('Si está desactivado, cada comisión se queda en «Pendiente» hasta que la apruebes a mano desde la pantalla de Comisiones.', 'wp-affiliate'); ?>
                </p>
            </td>
        </tr>

        <tr>
            <th scope="row">
                <label for="auto_approve_delay_in_days"><?php esc_html_e('Días de espera', 'wp-affiliate'); ?></label>
            </th>
            <td>
                <input type="number" name="auto_approve_delay_in_days" id="auto_approve_delay_in_days" min="0" class="small-text"
                       value="<?php echo esc_attr($affiliate['general']['auto_approve_delay_in_days'] ?? 0); ?>">
                <p class="description">
                    <?php esc_html_e('Margen antes de aprobar, para cubrir el plazo de devolución. 0 aprueba en cuanto el pedido pasa a un estado válido.', 'wp-affiliate'); ?>
                </p>
            </td>
        </tr>

        <tr>
            <th scope="row"><?php esc_html_e('Base de cálculo', 'wp-affiliate'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="exclude_shipping" value="1"
                        <?php checked(!empty($general['commission_settings']['exclude_shipping'])); ?>>
                    <?php esc_html_e('Excluir gastos de envío', 'wp-affiliate'); ?>
                </label><br>
                <label>
                    <input type="checkbox" name="exclude_taxes" value="1"
                        <?php checked(!empty($general['commission_settings']['exclude_taxes'])); ?>>
                    <?php esc_html_e('Excluir impuestos', 'wp-affiliate'); ?>
                </label>
            </td>
        </tr>

        <tr>
            <th scope="row"><?php esc_html_e('Estados que generan comisión', 'wp-affiliate'); ?></th>
            <td>
                <?php foreach ($statusOptions as $value => $label) : ?>
                    <label class="wpaff-checkbox-inline">
                        <input type="checkbox" name="successful_order_status[]" value="<?php echo esc_attr($value); ?>"
                            <?php checked(in_array($value, $successStatuses, true)); ?>>
                        <?php echo esc_html($label); ?>
                    </label>
                <?php endforeach; ?>
            </td>
        </tr>

        <tr>
            <th scope="row"><?php esc_html_e('Estados que anulan la comisión', 'wp-affiliate'); ?></th>
            <td>
                <?php foreach ($statusOptions as $value => $label) : ?>
                    <label class="wpaff-checkbox-inline">
                        <input type="checkbox" name="failure_order_status[]" value="<?php echo esc_attr($value); ?>"
                            <?php checked(in_array($value, $failureStatuses, true)); ?>>
                        <?php echo esc_html($label); ?>
                    </label>
                <?php endforeach; ?>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Seguimiento', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="cookie_duration"><?php esc_html_e('Duración de la cookie', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="number" name="cookie_duration" id="cookie_duration" min="1" class="small-text"
                       value="<?php echo esc_attr($general['cookie_duration'] ?? 90); ?>">
                <?php esc_html_e('días', 'wp-affiliate'); ?>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="url_variable"><?php esc_html_e('Parámetro de la URL', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="url_variable" id="url_variable" class="regular-text"
                       value="<?php echo esc_attr($affiliate['url_options']['url_variable'] ?? 'affiliate'); ?>">
                <p class="description">
                    <?php
                    printf(
                        esc_html__('Ejemplo: %s', 'wp-affiliate'),
                        '<code>' . esc_html(home_url('/?' . ($affiliate['url_options']['url_variable'] ?? 'affiliate') . '=CODIGO')) . '</code>'
                    );
                    ?>
                </p>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Descuentos', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><?php esc_html_e('Código de afiliado exclusivo', 'wp-affiliate'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="exclusive_coupon" value="1" <?php checked(\WPAffiliate\App\Services\CouponRules::enabled()); ?>>
                    <?php esc_html_e('El código de afiliado no se combina con ningún otro descuento', 'wp-affiliate'); ?>
                </label>
                <p class="description"><?php esc_html_e('Al poner un código de afiliado se quitan los demás cupones, no se admite otro cupón ni otro código de afiliado, y no se aplican el descuento por productos registrados ni las reglas de Discount Rules (ofertas, volumen, creadores...).', 'wp-affiliate'); ?></p>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Panel del cliente', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="account_label"><?php esc_html_e('Nombre de la pestaña', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="account_label" id="account_label" class="regular-text"
                       value="<?php echo esc_attr(\WPAffiliate\App\Front\Rewards::label()); ?>">
                <p class="description"><?php esc_html_e('Así aparece en el menú de Mi cuenta.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="account_endpoint"><?php esc_html_e('Dirección', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="account_endpoint" id="account_endpoint" class="regular-text"
                       value="<?php echo esc_attr(\WPAffiliate\App\Front\Rewards::slug()); ?>">
                <p class="description">
                    <?php
                    printf(
                        esc_html__('El panel queda en %s', 'wp-affiliate'),
                        '<a href="' . esc_url(\WPAffiliate\App\Front\Rewards::url()) . '" target="_blank" rel="noopener"><code>' . esc_html(\WPAffiliate\App\Front\Rewards::url()) . '</code></a>'
                    );
                    ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Código personalizado', 'wp-affiliate'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="account_allow_code_change" value="1" <?php checked(\WPAffiliate\App\Front\Rewards::allowCodeChange()); ?>>
                    <?php esc_html_e('Los afiliados pueden elegir su propio código de descuento desde el panel', 'wp-affiliate'); ?>
                </label>
                <p class="description"><?php esc_html_e('El enlace cambia con el código y el código y el enlace anteriores dejan de funcionar. Un cambio cada 24 horas como máximo.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Registro de afiliados', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><?php esc_html_e('Registro abierto', 'wp-affiliate'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="allow_affiliate_registration" value="1"
                        <?php checked(!empty($affiliate['general']['allow_affiliate_registration'])); ?>>
                    <?php esc_html_e('Permitir que cualquiera se registre como afiliado', 'wp-affiliate'); ?>
                </label>
            </td>
        </tr>

        <tr>
            <th scope="row">
                <label for="affiliate_registration_page_id"><?php esc_html_e('Página de registro', 'wp-affiliate'); ?></label>
            </th>
            <td>
                <select name="affiliate_registration_page_id" id="affiliate_registration_page_id">
                    <option value="0"><?php esc_html_e('— Ninguna —', 'wp-affiliate'); ?></option>
                    <?php foreach ($pages as $wpPage) : ?>
                        <option value="<?php echo esc_attr($wpPage->ID); ?>"
                            <?php selected((int)($affiliate['general']['affiliate_registration_page_id'] ?? 0), $wpPage->ID); ?>>
                            <?php echo esc_html($wpPage->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="description">
                    <?php
                    printf(
                        esc_html__('Inserta el shortcode %s en esa página.', 'wp-affiliate'),
                        '<code>[wpaff_affiliate_go_registration_form]</code>'
                    );
                    ?>
                </p>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="default_program_id"><?php esc_html_e('Programa por defecto', 'wp-affiliate'); ?></label></th>
            <td>
                <select name="default_program_id" id="default_program_id">
                    <option value="0"><?php esc_html_e('— Ninguno —', 'wp-affiliate'); ?></option>
                    <?php foreach ($programs as $program) : ?>
                        <option value="<?php echo esc_attr($program->id); ?>"
                            <?php selected((int)($affiliate['general']['default_program_id'] ?? 0), (int)$program->id); ?>>
                            <?php echo esc_html($program->title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Avisos por email', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><?php esc_html_e('Al afiliado', 'wp-affiliate'); ?></th>
            <td>
                <?php
                $affiliateEmails = [
                    'affiliate_approved'  => __('Su solicitud ha sido aprobada', 'wp-affiliate'),
                    'affiliate_rejected'  => __('Su solicitud ha sido rechazada', 'wp-affiliate'),
                    'commission_approved' => __('Se le ha aprobado una comisión', 'wp-affiliate'),
                    'commission_rejected' => __('Se le ha rechazado una comisión', 'wp-affiliate'),
                    'payment_processed'   => __('Ha recibido un pago', 'wp-affiliate'),
                ];

                foreach ($affiliateEmails as $key => $label) :
                    ?>
                    <label class="wpaff-checkbox-block">
                        <input type="checkbox" name="email_<?php echo esc_attr($key); ?>" value="1"
                            <?php checked(!empty($emails['affiliate_emails'][$key])); ?>>
                        <?php echo esc_html($label); ?>
                    </label>
                <?php endforeach; ?>
            </td>
        </tr>

        <tr>
            <th scope="row"><?php esc_html_e('A la tienda', 'wp-affiliate'); ?></th>
            <td>
                <?php
                $adminEmails = [
                    'affiliate_registered' => __('Nuevo afiliado registrado', 'wp-affiliate'),
                    'affiliate_sale_made'  => __('Venta con afiliado', 'wp-affiliate'),
                ];

                foreach ($adminEmails as $key => $label) :
                    ?>
                    <label class="wpaff-checkbox-block">
                        <input type="checkbox" name="email_admin_<?php echo esc_attr($key); ?>" value="1"
                            <?php checked(!empty($emails['admin_emails'][$key])); ?>>
                        <?php echo esc_html($label); ?>
                    </label>
                <?php endforeach; ?>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Datos de la tienda', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="merchant_name"><?php esc_html_e('Nombre', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="merchant_name" id="merchant_name" class="regular-text"
                       value="<?php echo esc_attr($general['contact_information']['merchant_name'] ?? ''); ?>">
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="merchant_email"><?php esc_html_e('Email de contacto', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="email" name="merchant_email" id="merchant_email" class="regular-text"
                       value="<?php echo esc_attr($general['contact_information']['merchant_email'] ?? ''); ?>">
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="primary_color"><?php esc_html_e('Color principal', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="color" name="primary_color" id="primary_color"
                       value="<?php echo esc_attr($general['color_settings']['primary_color'] ?? '#000000'); ?>">
                <input type="color" name="secondary_color"
                       value="<?php echo esc_attr($general['color_settings']['secondary_color'] ?? '#ffffff'); ?>">
                <p class="description"><?php esc_html_e('Se usan en el panel del afiliado y en los emails.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('reCAPTCHA', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="recaptcha_site_key"><?php esc_html_e('Site key', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="recaptcha_site_key" id="recaptcha_site_key" class="regular-text"
                       value="<?php echo esc_attr($affiliate['recaptcha']['site_key'] ?? ''); ?>">
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="recaptcha_secret_key"><?php esc_html_e('Secret key', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="recaptcha_secret_key" id="recaptcha_secret_key" class="regular-text"
                       value="<?php echo esc_attr($affiliate['recaptcha']['secret_key'] ?? ''); ?>">
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Actualizaciones', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><?php esc_html_e('Versión instalada', 'wp-affiliate'); ?></th>
            <td>
                <strong><?php echo esc_html(WPAFF_VERSION); ?></strong>
                <p class="description">
                    <?php
                    printf(
                        esc_html__('Las actualizaciones se descargan de %s.', 'wp-affiliate'),
                        '<code>' . esc_html(Updater::REPOSITORY) . '</code>'
                    );
                    ?>
                </p>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="github_token"><?php esc_html_e('Token de GitHub', 'wp-affiliate'); ?></label></th>
            <td>
                <?php if (Updater::tokenIsConstant()) : ?>
                    <p>
                        <code><?php echo esc_html(Updater::maskedToken()); ?></code>
                        <span class="wpaff-badge wpaff-badge--approved"><?php esc_html_e('Definido en wp-config.php', 'wp-affiliate'); ?></span>
                    </p>
                    <p class="description">
                        <?php esc_html_e('Al estar en wp-config.php, este campo no se puede editar desde aquí.', 'wp-affiliate'); ?>
                    </p>
                <?php else : ?>
                    <input type="text" name="github_token" id="github_token" class="regular-text" autocomplete="off"
                           value="<?php echo esc_attr(Updater::maskedToken()); ?>">
                    <p class="description">
                        <?php esc_html_e('Obligatorio mientras el repositorio sea privado: sin token, WordPress no verá las actualizaciones. Usa un token de acceso personal con permiso de solo lectura sobre el repositorio.', 'wp-affiliate'); ?>
                    </p>
                <?php endif; ?>

                <?php if (!Updater::getToken()) : ?>
                    <div class="notice notice-warning inline">
                        <p><?php esc_html_e('No hay ningún token configurado. Si el repositorio es privado, las actualizaciones automáticas no funcionarán.', 'wp-affiliate'); ?></p>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <?php submit_button(__('Guardar ajustes', 'wp-affiliate')); ?>
</form>
