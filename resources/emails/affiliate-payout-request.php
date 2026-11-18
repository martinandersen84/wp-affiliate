<?php
/**
 * Email a la tienda: un afiliado solicita el pago de su saldo.
 *
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 * @var string   $affiliate_name
 * @var string   $account_email
 * @var string   $payment_email
 * @var string[] $amounts
 * @var string   $payouts_url
 */

defined('ABSPATH') or exit;

do_action('woocommerce_email_header', $email_heading, $email); ?>

<p>
    <?php
    printf(
        /* translators: 1: nombre del afiliado, 2: importe(s) */
        esc_html__('%1$s quiere cobrar por PayPal su saldo pendiente: %2$s.', 'wp-affiliate'),
        '<strong>' . esc_html($affiliate_name) . '</strong>',
        '<strong>' . esc_html(implode(' + ', $amounts)) . '</strong>'
    );
    ?>
</p>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width: 100%; margin-bottom: 24px;">
    <tbody>
        <tr>
            <th class="td" scope="row" style="text-align: left;"><?php esc_html_e('Afiliado', 'wp-affiliate'); ?></th>
            <td class="td" style="text-align: left;"><?php echo esc_html($affiliate_name); ?></td>
        </tr>
        <tr>
            <th class="td" scope="row" style="text-align: left;"><?php esc_html_e('Email de la cuenta', 'wp-affiliate'); ?></th>
            <td class="td" style="text-align: left;"><?php echo esc_html($account_email); ?></td>
        </tr>
        <tr>
            <th class="td" scope="row" style="text-align: left;"><?php esc_html_e('Email de PayPal', 'wp-affiliate'); ?></th>
            <td class="td" style="text-align: left;"><?php echo esc_html($payment_email); ?></td>
        </tr>
        <tr>
            <th class="td" scope="row" style="text-align: left;"><?php esc_html_e('Saldo pendiente', 'wp-affiliate'); ?></th>
            <td class="td" style="text-align: left;"><strong><?php echo esc_html(implode(' + ', $amounts)); ?></strong></td>
        </tr>
    </tbody>
</table>

<p>
    <a href="<?php echo esc_url($payouts_url); ?>"><?php esc_html_e('Registrar el pago en WP Affiliate', 'wp-affiliate'); ?></a>
</p>

<?php
if ($additional_content) {
    echo wp_kses_post(wpautop(wptexturize($additional_content)));
}

do_action('woocommerce_email_footer', $email);
