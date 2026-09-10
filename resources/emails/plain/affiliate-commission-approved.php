<?php
defined("ABSPATH") or exit;

echo esc_html__('Hey', 'wp-affiliate') . ' {{affiliate_name}}' . "\n\n";

echo esc_html__("Hope this message finds you well. We've got some exciting news for you - you've just earned a commission!", 'wp-affiliate') . "\n\n";

echo esc_attr__('Commission', 'wp-affiliate') . ': {{commission_amount}}' . "\n";
echo esc_attr__('Order Id', 'wp-affiliate') . ': #{{woo_order_id}}' . "\n";
echo esc_attr__('Sale Date', 'wp-affiliate') . ': {{sale_date}}' . "\n\n";

echo esc_html__("See more details at", 'wp-affiliate') . ': {{affiliate_dashboard}}' . "\n\n";

echo esc_html__("Your hard work is paying off, and we couldn't be happier to share this success with you. Your commission will be processed and paid out according to our payment schedule, so keep an eye on your account", 'wp-affiliate') . "\n\n";

echo esc_html__("Looking forward to celebrating more wins together. Keep up the fantastic work!", 'wp-affiliate') . "\n\n";

if (isset($commission_type) && $commission_type === 'bonus') {
	echo esc_attr__('This commission has been awarded as a special bonus for this order, recognizing additional criteria or performance achievements', 'wp-affiliate') . "\n\n";
}

echo esc_attr__('Cheers', 'wp-affiliate') . ",\n";
echo esc_attr__('Team', 'wp-affiliate') . "\n";
echo '{{store_name}}' . "\n";
