<?php
defined("ABSPATH") or exit;

echo "Hi,\n\n";

echo esc_html__("Great news! You've just received a new affiliate application for your Affiliate Program", 'wp-affiliate') . ".\n\n";

echo esc_html__('Affiliate Details', 'wp-affiliate') . ":\n";
echo esc_html__("Applicant's Name", 'wp-affiliate') . ": {{affiliate_name}}\n";
echo esc_html__("Applicant's Email", 'wp-affiliate') . ": {{affiliate_email}}\n\n";

echo esc_html__("To review the application and see more details, please head over to your affiliate dashboard. You can make a decision on whether to approve or decline the application directly from there.", 'wp-affiliate') . "\n\n";

echo esc_html__("Access Dashboard", 'wp-affiliate') . ": {{admin_dashboard}}\n\n";

echo esc_html__("Best regards", 'wp-affiliate') . ",\n";
echo "{{store_name}}\n";
