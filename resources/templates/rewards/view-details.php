<?php
/**
 * Cobro del saldo: pasarlo al wallet, pedirlo por PayPal y email de PayPal.
 *
 * @var object     $affiliate
 * @var object     $member
 * @var array      $payable     Saldo a cobrar por divisa (solo > 0).
 * @var int        $requestedAt Fecha de la solicitud de pago abierta (0 si no hay).
 * @var array|null $wallet      amount y currency si se puede pasar el saldo al wallet.
 * @var bool       $editEmail   Abrir el formulario del email de PayPal.
 */

use WPAffiliate\App\Front\Rewards;
use WPAffiliate\App\Helpers\Functions;

defined('ABSPATH') or exit;

$payable = isset($payable) ? (array)$payable : [];
$requestedAt = isset($requestedAt) ? (int)$requestedAt : 0;
$wallet = isset($wallet) && is_array($wallet) ? $wallet : null;
$editEmail = !empty($editEmail);

$amounts = [];

foreach ($payable as $currency => $amount) {
    $amounts[] = Functions::formatMoney($amount, $currency);
}

$walletAmount = $wallet ? (float)$wallet['amount'] : 0;
$walletText = $wallet ? Functions::formatMoney($walletAmount, $wallet['currency']) : '';
$otherCurrencies = $wallet ? array_diff(array_keys($payable), [$wallet['currency']]) : [];
$paypalEmail = $affiliate->payment_email ?: $member->email;
?>
<div class="rewards-panel__payout">
    <div class="rewards-panel__payout-info">
        <span class="rewards-panel__label"><?php esc_html_e('Saldo disponible para cobrar', 'wp-affiliate'); ?></span>
        <strong><?php echo $amounts ? esc_html(implode(' + ', $amounts)) : esc_html(Functions::formatMoney(0, get_woocommerce_currency())); ?></strong>
        <?php if (!$amounts) : ?>
            <span class="rewards-panel__muted"><?php esc_html_e('Cuando tengas comisiones aprobadas podrás cobrarlas desde aquí.', 'wp-affiliate'); ?></span>
        <?php endif; ?>
    </div>

    <?php if ($amounts) : ?>
        <div class="rewards-panel__payout-options">
            <?php if ($walletAmount > 0 && $requestedAt) : ?>
                <div class="rewards-panel__option">
                    <span class="rewards-panel__muted">
                        <?php esc_html_e('Has solicitado el pago por PayPal. Cuando lo hagamos podrás pasar al wallet el saldo que te quede.', 'wp-affiliate'); ?>
                    </span>
                </div>
            <?php elseif ($walletAmount > 0) : ?>
                <div class="rewards-panel__option">
                    <form method="post" action="<?php echo esc_url(Rewards::url(['view' => 'details'])); ?>"
                          data-rewards-confirm="<?php echo esc_attr(sprintf(
                              /* translators: %s: importe */
                              __('Vamos a pasar %s a tu wallet. Podrás usarlo al momento en tus compras, pero ya no se podrá cobrar por PayPal. ¿Continuar?', 'wp-affiliate'),
                              $walletText
                          )); ?>">
                        <?php wp_nonce_field('wpaff_rewards_wallet'); ?>
                        <input type="hidden" name="wpaff_rewards_action" value="wallet_transfer">
                        <button type="submit" class="woocommerce-Button button alt rewards-panel__button">
                            <?php esc_html_e('Pasar a mi wallet', 'wp-affiliate'); ?>
                        </button>
                    </form>
                    <span class="rewards-panel__muted">
                        <?php
                        /* translators: %s: importe */
                        echo esc_html(sprintf(__('%s al momento, para gastar en la tienda.', 'wp-affiliate'), $walletText));
                        ?>
                    </span>
                </div>
            <?php endif; ?>

            <div class="rewards-panel__option">
                <?php if ($requestedAt) : ?>
                    <span class="rewards-panel__status is-pending"><?php esc_html_e('Pago por PayPal solicitado', 'wp-affiliate'); ?></span>
                    <span class="rewards-panel__muted">
                        <?php
                        /* translators: %s: fecha */
                        printf(esc_html__('El %s. Te avisaremos por email cuando lo hagamos.', 'wp-affiliate'), esc_html(wp_date(get_option('date_format'), $requestedAt)));
                        ?>
                    </span>
                <?php else : ?>
                    <form method="post" action="<?php echo esc_url(Rewards::url(['view' => 'details'])); ?>"
                          data-rewards-confirm="<?php echo esc_attr(sprintf(
                              /* translators: 1: importe, 2: email */
                              __('Vamos a avisar a la tienda de que quieres cobrar %1$s por PayPal en %2$s. ¿Continuar?', 'wp-affiliate'),
                              implode(' + ', $amounts),
                              $paypalEmail
                          )); ?>">
                        <?php wp_nonce_field('wpaff_rewards_payout'); ?>
                        <input type="hidden" name="wpaff_rewards_action" value="request_payout">
                        <button type="submit" class="woocommerce-Button button rewards-panel__button">
                            <?php esc_html_e('Solicitar pago por PayPal', 'wp-affiliate'); ?>
                        </button>
                    </form>
                    <span class="rewards-panel__muted"><?php esc_html_e('Lo hacemos a mano en unos días.', 'wp-affiliate'); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($otherCurrencies) : ?>
            <p class="rewards-panel__muted rewards-panel__payout-note">
                <?php
                /* translators: %s: monedas */
                echo esc_html(sprintf(__('El saldo en %s solo se puede cobrar por PayPal.', 'wp-affiliate'), implode(', ', $otherCurrencies)));
                ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="rewards-panel__item rewards-panel__paypal">
    <span class="rewards-panel__label" id="rewards-paypal-label"><?php esc_html_e('Email de PayPal', 'wp-affiliate'); ?></span>
    <div class="rewards-panel__value">
        <span class="rewards-panel__chip" aria-labelledby="rewards-paypal-label"><?php echo esc_html($paypalEmail); ?></span>
    </div>
    <?php if (!$affiliate->payment_email) : ?>
        <span class="rewards-panel__muted"><?php esc_html_e('Es el email de tu cuenta. Cámbialo si tu PayPal usa otro.', 'wp-affiliate'); ?></span>
    <?php endif; ?>

    <details class="rewards-panel__customize"<?php echo $editEmail ? ' open' : ''; ?>>
        <summary>
            <?php echo Rewards::icon('edit'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG interno ?>
            <span><?php esc_html_e('Cambiar email de PayPal', 'wp-affiliate'); ?></span>
        </summary>

        <form method="post" class="rewards-panel__code-form" action="<?php echo esc_url(Rewards::url(['view' => 'details'])); ?>">
            <label for="rewards-payment-email" class="screen-reader-text"><?php esc_html_e('Email de PayPal', 'wp-affiliate'); ?></label>
            <div class="rewards-panel__code-row">
                <input type="email" class="woocommerce-Input woocommerce-Input--email input-text" name="payment_email" id="rewards-payment-email"
                       value="<?php echo esc_attr($affiliate->payment_email ?: ''); ?>"
                       placeholder="<?php echo esc_attr($member->email); ?>" autocomplete="email">
                <?php wp_nonce_field('wpaff_rewards_details'); ?>
                <input type="hidden" name="wpaff_rewards_action" value="save_details">
                <button type="submit" class="button"><?php esc_html_e('Guardar email', 'wp-affiliate'); ?></button>
            </div>
            <p class="rewards-panel__muted"><?php esc_html_e('Te enviamos ahí los pagos por PayPal y los avisos de pago. Déjalo vacío para usar el email de tu cuenta.', 'wp-affiliate'); ?></p>
        </form>
    </details>
</div>
