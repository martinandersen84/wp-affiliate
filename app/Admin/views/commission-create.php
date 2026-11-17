<?php

/**
 * @var array  $affiliates
 * @var array  $programs
 * @var string $defaultCurrency
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;
?>

<p>
    <a href="<?php echo esc_url(Helper::url('commissions')); ?>">&larr; <?php esc_html_e('Volver al listado', 'wp-affiliate'); ?></a>
</p>

<form method="post" class="wpaff-form">
    <?php wp_nonce_field('wpaff_commission_create'); ?>
    <input type="hidden" name="wpaff_action" value="create_commission">

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="affiliate_id"><?php esc_html_e('Afiliado', 'wp-affiliate'); ?></label></th>
            <td>
                <select name="affiliate_id" id="affiliate_id" required class="regular-text">
                    <option value=""><?php esc_html_e('— Selecciona —', 'wp-affiliate'); ?></option>
                    <?php foreach ($affiliates as $affiliate) : ?>
                        <option value="<?php echo esc_attr($affiliate->id); ?>">
                            <?php echo esc_html(trim($affiliate->first_name . ' ' . $affiliate->last_name) ?: $affiliate->email); ?>
                            <?php echo $affiliate->referral_code ? ' — ' . esc_html($affiliate->referral_code) : ''; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="program_id"><?php esc_html_e('Programa', 'wp-affiliate'); ?></label></th>
            <td>
                <select name="program_id" id="program_id" required class="regular-text">
                    <option value=""><?php esc_html_e('— Selecciona —', 'wp-affiliate'); ?></option>
                    <?php foreach ($programs as $program) : ?>
                        <option value="<?php echo esc_attr($program->id); ?>"><?php echo esc_html($program->title); ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="commission_amount"><?php esc_html_e('Importe', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="commission_amount" id="commission_amount" class="small-text" required>
                <input type="text" name="currency" value="<?php echo esc_attr($defaultCurrency); ?>" class="small-text">
                <p class="description"><?php esc_html_e('Usa punto o coma como separador decimal.', 'wp-affiliate'); ?></p>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="wc_order_id"><?php esc_html_e('Pedido de WooCommerce', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="number" name="wc_order_id" id="wc_order_id" class="small-text" min="0">
                <p class="description">
                    <?php esc_html_e('Opcional. Si el pedido aún no está registrado en el plugin, se registrará automáticamente.', 'wp-affiliate'); ?>
                </p>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="status"><?php esc_html_e('Estado', 'wp-affiliate'); ?></label></th>
            <td>
                <select name="status" id="status">
                    <option value="pending"><?php esc_html_e('Pendiente', 'wp-affiliate'); ?></option>
                    <option value="approved"><?php esc_html_e('Aprobada', 'wp-affiliate'); ?></option>
                    <option value="rejected"><?php esc_html_e('Rechazada', 'wp-affiliate'); ?></option>
                </select>
                <p class="description">
                    <?php esc_html_e('Si la creas aprobada, el importe se suma al saldo del afiliado inmediatamente.', 'wp-affiliate'); ?>
                </p>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="affiliate_note"><?php esc_html_e('Nota para el afiliado', 'wp-affiliate'); ?></label></th>
            <td>
                <textarea name="affiliate_note" id="affiliate_note" rows="2" class="large-text"></textarea>
                <p class="description"><?php esc_html_e('Opcional. El afiliado la ve junto a esta comisión en su panel.', 'wp-affiliate'); ?></p>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="reason"><?php esc_html_e('Nota interna', 'wp-affiliate'); ?></label></th>
            <td>
                <textarea name="reason" id="reason" rows="3" class="large-text"></textarea>
                <p class="description"><?php esc_html_e('Solo la ves tú.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
    </table>

    <?php submit_button(__('Crear comisión', 'wp-affiliate')); ?>
</form>
