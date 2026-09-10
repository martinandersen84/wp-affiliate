<?php
defined("ABSPATH") or exit;

echo esc_html__("Fantastic news! An affiliate sale has just been made on your store.", 'wp-affiliate') . "\n\n";

echo esc_html__("Sale Highlights", 'wp-affiliate') . ":\n";
echo esc_html__("Here are some details", 'wp-affiliate') . ":\n\n";

echo esc_attr__("Sale Amount", 'wp-affiliate') . ": {{order_amount}}\n";
echo esc_attr__("Affiliate", 'wp-affiliate') . ": {{affiliate_name}}\n\n";

echo esc_html__(
	     "This sale not only boosts your revenue but also strengthens your affiliate partnerships. To see more details and track all affiliate sales, check your dashboard.",
	     'wp-affiliate'
     ) . "\n\n";

echo esc_attr__("View Dashboard", 'wp-affiliate') . ": {{affiliate_dashboard}} (" .
     esc_attr__("to the", 'wp-affiliate') . " {{store_name}})\n\n";

echo esc_attr__("Best regards", 'wp-affiliate') . ",\n";
echo "{{store_name}}\n";
