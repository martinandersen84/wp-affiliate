<?php
defined("ABSPATH") or exit;

echo esc_html__("Congratulations! Your Affiliate Application Has Been Approved", 'wp-affiliate') . "\n\n";

echo esc_html__("Hey {{affiliate_name}}", 'wp-affiliate') . ",\n\n";

echo esc_html__("Good news - your affiliate application is approved! Let's make this quick", 'wp-affiliate') . ":\n\n";

echo esc_html__('Your affiliate code', 'wp-affiliate') . ": {{referral_code}}\n";
echo esc_html__('Your affiliate link', 'wp-affiliate') . ": {{referral_link}}\n\n";

if (!empty($data['program_description'])) {
    echo esc_html__('What your code offers', 'wp-affiliate') . ": {{program_description}}\n\n";
}

echo esc_html__("Dashboard", 'wp-affiliate') . ": ";
echo esc_html__("Check your", 'wp-affiliate') . " ";
echo esc_html__('Affiliate Dashboard', 'wp-affiliate') . " ({{affiliate_dashboard}}) ";
echo esc_html__('for links and earnings', 'wp-affiliate') . ".\n\n";

if (empty($data['has_account'])) {
    echo esc_html__('To open it, create an account in our store with this email address', 'wp-affiliate') . ": {{email}}\n\n";
}

echo esc_html__("Earnings", 'wp-affiliate') . ": ";
echo esc_html__("See your commission details at your ", 'wp-affiliate');
echo esc_html__('Affiliate Dashboard', 'wp-affiliate') . " ({{affiliate_dashboard}})\n\n";

echo esc_html__('Questions', 'wp-affiliate') . "?: ";
echo esc_html__("Just reply to this email. We're here to help", 'wp-affiliate') . "\n\n";

echo esc_html__("Excited to see what we'll achieve together! Welcome aboard!", 'wp-affiliate') . "\n\n";

echo esc_attr__('Cheers', 'wp-affiliate') . ",\n";
echo esc_attr__('Team', 'wp-affiliate') . " {{store_name}}\n";
