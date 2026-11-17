<?php
/**
 * Datos de cobro del afiliado.
 *
 * @var object $affiliate
 * @var object $member
 * @var array  $payable     Saldo a cobrar por divisa (solo > 0).
 * @var int    $requestedAt Fecha de la solicitud de pago abierta (0 si no hay).
 */

use WPAffiliate\App\Front\Rewards;
use WPAffiliate\App\Helpers\Functions;

defined('ABSPATH') or exit;

$payable = isset($payable) ? (array)$payable : [];
$requestedAt = isset($requestedAt) ? (int)$requestedAt : 0;
$amounts = [];

foreach ($payable as $currency => $amount) {
    $amounts[] = Functions::formatMoney($amount, $currency);
}
?>
<div class="rewards-panel__payout">
    <div class="rewards-panel__payout-info">
        <span class="rewards-panel__label"><?php esc_html_e('Saldo disponible para cobrar', 'wp-affiliate'); ?></span>
        <strong><?php echo $amounts ? esc_html(implode(' + ', $amounts)) : esc_html(Functions::formatMoney(0, get_woocommerce_currency())); ?></strong>
        <?php if ($requestedAt) : ?>
            <span class="rewards-panel__muted">
                <?php
                /* translators: %s: fecha */
                printf(esc_html__('Pago solicitado el %s. Te avisaremos por email cuando lo hagamos.', 'wp-affiliate'), esc_html(wp_date(get_option('date_format'), $requestedAt)));
                ?>
            </span>
        <?php elseif (!$amounts) : ?>
            <span class="rewards-panel__muted"><?php esc_html_e('Cuando tengas comisiones aprobadas podrás pedir el pago desde aquí.', 'wp-affiliate'); ?></span>
        <?php endif; ?>
    </div>

    <?php if ($amounts && !$requestedAt) : ?>
        <form method="post" action="<?php echo esc_url(Rewards::url(['view' => 'details'])); ?>"
              data-rewards-confirm="<?php echo esc_attr(sprintf(
                  /* translators: %s: importe */
                  __('Vamos a avisar a la tienda de que quieres cobrar %s. ¿Continuar?', 'wp-affiliate'),
                  implode(' + ', $amounts)
              )); ?>">
            <?php wp_nonce_field('wpaff_rewards_payout'); ?>
            <input type="hidden" name="wpaff_rewards_action" value="request_payout">
            <button type="submit" class="woocommerce-Button button rewards-panel__button">
                <?php esc_html_e('Solicitar pago', 'wp-affiliate'); ?>
            </button>
        </form>
    <?php elseif ($requestedAt) : ?>
        <span class="rewards-panel__status is-pending"><?php esc_html_e('Solicitado', 'wp-affiliate'); ?></span>
    <?php endif; ?>
</div>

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
