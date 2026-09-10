<?php

/**
 * @var object $commission
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;
?>

<p>
    <a href="<?php echo esc_url(Helper::url('commissions')); ?>">&larr; <?php esc_html_e('Volver al listado', 'wp-affiliate'); ?></a>
</p>

<form method="post" class="wpaff-form">
    <?php wp_nonce_field('wpaff_commission_update'); ?>
    <input type="hidden" name="wpaff_action" value="update_commission">
    <input type="hidden" name="commission_id" value="<?php echo esc_attr($commission->id); ?>">

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><?php esc_html_e('Comisión', 'wp-affiliate'); ?></th>
            <td>
                <strong>#<?php echo esc_html($commission->id); ?></strong>
                &nbsp;·&nbsp;
                <?php echo esc_html(Helper::getAffiliateLabel($commission->affiliate_id)); ?>
                &nbsp;·&nbsp;
                <?php echo esc_html(Helper::formatDate($commission->date_created)); ?>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="commission_amount"><?php esc_html_e('Importe', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="commission_amount" id="commission_amount" class="small-text"
                       value="<?php echo esc_attr($commission->commission_amount); ?>" required>
                <span class="wpaff-muted"><?php echo esc_html($commission->commission_currency); ?></span>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="status"><?php esc_html_e('Estado', 'wp-affiliate'); ?></label></th>
            <td>
                <select name="status" id="status">
                    <?php
                    $options = [
                        'pending'  => __('Pendiente', 'wp-affiliate'),
                        'approved' => __('Aprobada', 'wp-affiliate'),
                        'rejected' => __('Rechazada', 'wp-affiliate'),
                    ];

                    foreach ($options as $value => $label) :
                        ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected($commission->status, $value); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="description">
                    <?php esc_html_e('Al cambiar el estado o el importe se ajusta automáticamente el saldo del afiliado.', 'wp-affiliate'); ?>
                </p>
            </td>
        </tr>

        <tr>
            <th scope="row"><label for="reason"><?php esc_html_e('Motivo', 'wp-affiliate'); ?></label></th>
            <td>
                <textarea name="reason" id="reason" rows="3" class="large-text"><?php echo esc_textarea($commission->reason); ?></textarea>
            </td>
        </tr>
    </table>

    <?php submit_button(__('Guardar cambios', 'wp-affiliate')); ?>
</form>
