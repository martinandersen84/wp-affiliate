<?php
/**
 * Datos de cobro del afiliado.
 *
 * @var object $affiliate
 * @var object $member
 */

use WPAffiliate\App\Front\Rewards;

defined('ABSPATH') or exit;
?>
<form class="woocommerce-EditAccountForm edit-account rewards-panel__form" method="post" action="<?php echo esc_url(Rewards::url(['view' => 'details'])); ?>">
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
        <label for="rewards-payment-email"><?php esc_html_e('Email para recibir los pagos', 'wp-affiliate'); ?></label>
        <input type="email" class="woocommerce-Input woocommerce-Input--email input-text" name="payment_email" id="rewards-payment-email"
               value="<?php echo esc_attr($affiliate->payment_email ?: ''); ?>"
               placeholder="<?php echo esc_attr($member->email); ?>" autocomplete="email">
        <span class="rewards-panel__muted"><?php esc_html_e('Lo usamos para enviarte los pagos (por ejemplo, por PayPal) y avisarte cuando se hagan. Si lo dejas vacío, usamos el email de tu cuenta.', 'wp-affiliate'); ?></span>
    </p>

    <p>
        <?php wp_nonce_field('wpaff_rewards_details'); ?>
        <input type="hidden" name="wpaff_rewards_action" value="save_details">
        <button type="submit" class="woocommerce-Button button"><?php esc_html_e('Guardar', 'wp-affiliate'); ?></button>
    </p>
</form>
