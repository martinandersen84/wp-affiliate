<?php
defined("ABSPATH") or exit;

echo esc_html__("🎉 Great News! A Sale Has Been Made Through Your Referral", 'wp-affiliate') . "\n\n";

echo esc_html__("A new sale has been successfully made using your referral link! Here are the details:", 'wp-affiliate') . "\n\n";

echo esc_html__("Order Id", 'wp-affiliate') . ': {{order_id}}' . "\n";
echo esc_html__("Sale Amount", 'wp-affiliate') . ': {{order_amount}}' . "\n";
echo esc_html__("Customer Name", 'wp-affiliate') . ': {{customer_name}}' . "\n";
echo esc_html__("Customer Email", 'wp-affiliate') . ': {{customer_email}}' . "\n\n";

echo esc_html__("Keep up the amazing work and continue sharing your referral link to maximize your earnings.", 'wp-affiliate') . "\n\n";

echo esc_html__("View Your Dashboard", 'wp-affiliate') . ': {{affiliate_dashboard}}' . "\n\n";

echo esc_html__("Best regards,", 'wp-affiliate') . "\n";
echo '{{store_name}}' . "\n";
