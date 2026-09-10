<?php
defined("ABSPATH") or exit;

echo esc_attr__('Notification', 'wp-affiliate') . ': ' . esc_html__('Rejection of Commission', 'wp-affiliate') . "\n\n";

echo esc_attr__('Dear', 'wp-affiliate') . ' {{affiliate_name}},' . "\n\n";

echo vsprintf(
	     esc_html__("We regret to inform you that your commission has been rejected %s for the order #%s. Upon review, it has been determined that the referral did not meet the eligibility criteria outlined in our affiliate program terms and conditions", 'wp-affiliate'),
	     ['{{commission_amount}}', '{{woo_order_id}}']
     ) . "\n\n";

echo esc_html__("While we value your efforts and contributions as an affiliate, we must adhere to the guidelines and policies established to maintain the integrity of our affiliate program", 'wp-affiliate') . "\n\n";

echo esc_html__("If you have any questions or require further clarification regarding the rejection, please feel free to contact our affiliate support team for assistance", 'wp-affiliate') . "\n\n";

echo esc_html__("Thank you for your understanding and continued participation in our affiliate program", 'wp-affiliate') . "\n\n";

echo esc_attr__("Best regards", 'wp-affiliate') . ",\n";
echo '{{store_name}}' . "\n";
