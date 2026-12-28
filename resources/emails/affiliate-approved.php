<?php

/**
 * Email de afiliado aprobado. Los {{shortcodes}} se sustituyen, ya escapados, en
 * AffiliateApprovedEmail::trigger().
 *
 * @var array $data
 */

defined("ABSPATH") or exit;

$dashboard = '<a href="{{affiliate_dashboard}}">' . esc_html__('Affiliate Dashboard', 'wp-affiliate') . '</a>';

$rows = [
    esc_html__("Hey {{affiliate_name}}", 'wp-affiliate') . ',',
    esc_html__("Good news - your affiliate application is approved! Let's make this quick", 'wp-affiliate') . ':',
    esc_html__('Your affiliate code', 'wp-affiliate') . ': <strong>{{referral_code}}</strong>',
    esc_html__('Your affiliate link', 'wp-affiliate') . ': <a href="{{referral_link}}">{{referral_link}}</a>',
];

if (!empty($data['program_description'])) {
    $rows[] = esc_html__('What your code offers', 'wp-affiliate') . ': {{program_description}}';
}

$rows[] = esc_html__('Dashboard', 'wp-affiliate') . ': ' . esc_html__("Check your", 'wp-affiliate') . ' ' . $dashboard . ' ' . esc_html__('for links and earnings', 'wp-affiliate') . '.';

if (empty($data['has_account'])) {
    $rows[] = esc_html__('To open it, create an account in our store with this email address', 'wp-affiliate') . ': {{email}}';
}

$rows[] = esc_html__("Earnings", 'wp-affiliate') . ': ' . esc_html__("See your commission details at your ", 'wp-affiliate') . $dashboard;
$rows[] = esc_html__('Questions', 'wp-affiliate') . '?: ' . esc_html__("Just reply to this email. We're here to help", 'wp-affiliate');
$rows[] = esc_html__("Excited to see what we'll achieve together! Welcome aboard!", 'wp-affiliate');
$rows[] = esc_html__('Cheers', 'wp-affiliate') . ',<br>' . esc_html__('Team', 'wp-affiliate') . ' {{store_name}}';
?>
<!doctype html>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <title><?php echo esc_html__("Congratulations! Your Affiliate Application Has Been Approved", 'wp-affiliate'); ?></title>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>

<body style="background-color:#ffffff;word-spacing:normal;">
    <table align="center" border="0" cellpadding="0" cellspacing="0" role="presentation" style="width:100%;max-width:600px;margin:0 auto;padding:20px 0;">
        <tbody>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td align="left" style="padding:8px 25px;font-family:Ubuntu, Helvetica, Arial, sans-serif;font-size:14px;line-height:1.5;text-align:left;word-break:break-word;">
                        <?php echo wp_kses_post($row); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>

</html>
