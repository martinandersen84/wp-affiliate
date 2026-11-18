<?php
/**
 * Email a la tienda (texto): un afiliado solicita el pago de su saldo.
 *
 * @var string   $email_heading
 * @var string   $additional_content
 * @var string   $affiliate_name
 * @var string   $account_email
 * @var string   $payment_email
 * @var string[] $amounts
 * @var string   $payouts_url
 */

defined('ABSPATH') or exit;

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html(wp_strip_all_tags($email_heading)) . "\n";
echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

/* translators: 1: nombre del afiliado, 2: importe(s) */
printf(esc_html__('%1$s quiere cobrar por PayPal su saldo pendiente: %2$s.', 'wp-affiliate'), esc_html($affiliate_name), esc_html(implode(' + ', $amounts)));
echo "\n\n";

echo esc_html__('Afiliado', 'wp-affiliate') . ': ' . esc_html($affiliate_name) . "\n";
echo esc_html__('Email de la cuenta', 'wp-affiliate') . ': ' . esc_html($account_email) . "\n";
echo esc_html__('Email de PayPal', 'wp-affiliate') . ': ' . esc_html($payment_email) . "\n";
echo esc_html__('Saldo pendiente', 'wp-affiliate') . ': ' . esc_html(implode(' + ', $amounts)) . "\n\n";

echo esc_html__('Registrar el pago en WP Affiliate', 'wp-affiliate') . ': ' . esc_url_raw($payouts_url) . "\n\n";

if ($additional_content) {
    echo esc_html(wp_strip_all_tags(wptexturize($additional_content))) . "\n\n";
}

echo "----------------------------------------\n\n";
echo wp_kses_post(apply_filters('woocommerce_email_footer_text', get_option('woocommerce_email_footer_text')));
