<?php
defined("ABSPATH") or exit;

echo esc_attr__('Hi', 'wp-affiliate') . ' {{affiliate_name}},' . "\n\n";

echo esc_html__("We appreciate your interest in joining our Affiliate Program and the time you've invested in your application", 'wp-affiliate') . ".\n\n";

echo esc_html__("After careful review, we've had to make the tough decision not to proceed with your application at this time. This decision doesn't reflect the quality of your work but rather the fit and alignment with our current program needs and capacities", 'wp-affiliate') . ".\n\n";

echo esc_html__("We encourage you to keep in touch and consider applying again in the future, as our needs and opportunities evolve. Thank you again for considering us, and we wish you the best of luck in your future endeavors. Please don't hesitate to reach out if you have any questions or if there's another way we might collaborate in the future", 'wp-affiliate') . ".\n\n";

echo esc_html__("Warm regards", 'wp-affiliate') . ",\n";
echo esc_attr__('Team', 'wp-affiliate') . " {{store_name}}\n";
