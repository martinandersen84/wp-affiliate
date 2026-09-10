<?php
defined("ABSPATH") or exit;
?>

<div id="wpaff-registration-block">
    <form action="" method="POST" id="wpaff-registration-form">
        <input type="hidden" id="g-recaptcha-response" name="g-recaptcha-response">
        <div class="wpaff-settings-tabcontent">
            <div class="wpaff-personal-info-section  wpaff-each-section">
                <input type="hidden" name="_wp_nonce_key" value="<?php echo esc_attr($nonce['_wp_nonce_key']) ?>">
                <input type="hidden" name="_wp_nonce" value="<?php echo esc_attr($nonce['_wp_nonce']) ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr($actionName) ?>"
                    id="wp_relay_action_name">

                <div class="wpaff-two-columns">
                    <div class="wpaff-field-section">
                        <label class="wpaff-text-color" class="wpaff-text-color"
                            for="aff_first_name"><?php echo esc_attr__('First Name', 'wp-affiliate') ?><span
                                class="wpaff-mandatory-field">*</span></label>
                        <input class="wpaff-input input-text affiliate-field" name="first_name"
                            id="aff_first_name"
                            type="text" placeholder="John" value="<?php echo esc_attr($firstName) ?>">
                        <p class="wpaff-text-danger"></p>
                    </div>
                    <div class="wpaff-field-section">
                        <label class="wpaff-text-color"
                            for="aff_last_name"><?php echo esc_attr__('Last Name', 'wp-affiliate') ?><span
                                class="wpaff-mandatory-field">*</span></label>
                        <input class="wpaff-input input-text affiliate-field" id="aff_last_name"
                            name="last_name"
                            type="text"
                            placeholder="Doe" value="<?php echo esc_attr($lastName) ?>">
                        <p class="wpaff-text-danger"></p>
                    </div>
                </div>
                <div class="wpaff-two-columns">
                    <div class="wpaff-field-section">
                        <label for="aff_email"> <?php echo esc_attr__('Email', 'wp-affiliate') ?> <span
                                class="wpaff-mandatory-field">*</span></label>
                        <input class="wpaff-input input-text affiliate-field" type="email" id="aff_email"
                            name="email"
                            placeholder="johndoe@example.com" value="<?php echo esc_attr($email) ?>">
                        <p class="wpaff-text-danger"></p>
                    </div>

                    <div class="wpaff-field-section">
                        <label for="aff_phone_number"><?php echo esc_attr__('Phone Number', 'wp-affiliate') ?> <span
                                class="wpaff-mandatory-field">*</span></label>
                        <input class="wpaff-input input-text affiliate-field" name="phone_number"
                            id="aff_phone_number"
                            type="text" placeholder="9876543210">
                        <p class="wpaff-text-danger"></p>
                    </div>
                </div>
            </div>

            <div class="wpaff-shipping-info-section wpaff-each-section">
                <div class="wpaff-address-section wpaff-field-section">
                    <label for="aff_address"><?php echo esc_attr__('Address', 'wp-affiliate') ?> <span
                            class="wpaff-mandatory-field">*</span></label>
                    <input class="wpaff-input input-text affiliate-field" name="address" id="aff_address"
                        type="text"
                        placeholder=<?php echo esc_attr__('Address', 'wp-affiliate') ?>>
                    <p class="wpaff-text-danger"></p>
                </div>

                <div class="wpaff-two-columns">
                    <div class="wpaff-field-section">
                        <label for="aff_city"><?php echo esc_attr__('City', 'wp-affiliate') ?> <span
                                class="wpaff-mandatory-field">*</span></label>
                        <input class="wpaff-input input-text affiliate-field" name="city" id="aff_city"
                            type="text"
                            placeholder=<?php echo esc_attr__('City', 'wp-affiliate') ?>>
                        <p class="wpaff-text-danger"></p>
                    </div>

                    <div class="wpaff-field-section">
                        <label for="aff_zip_code"><?php echo esc_attr__('Zip Code', 'wp-affiliate') ?> <span
                                class="wpaff-mandatory-field">*</span></label>
                        <input class="wpaff-input input-text affiliate-field" id="aff_zip_code"
                            name="zip_code"
                            type="text"
                            placeholder=<?php echo esc_attr__('Zip Code', 'wp-affiliate') ?>>
                        <p class="wpaff-text-danger"></p>
                    </div>
                </div>

                <div class="wpaff-two-columns">
                    <div class="wpaff-country-section wpaff-field-section">
                        <label for="aff_country"><?php echo esc_attr__('Country', 'wp-affiliate') ?> <span
                                class="wpaff-mandatory-field">*</span></label>
                        <select class="affiliate-field" name="country" id="aff_country">
                            <option value="">Select Option</option>
                            <?php foreach ($countries as $value => $label) { ?>
                                <option value="<?php echo esc_attr($value) ?>" <?php echo $default_country_code == $value ? 'selected' : '' ?>><?php echo esc_html($label) ?></option>
                            <?php } ?>
                        </select>
                        <p class="wpaff-text-danger"></p>
                    </div>


                    <div class="wpaff-field-section">
                        <label for="aff_state"><?php echo esc_attr__('State', 'wp-affiliate') ?></label>
                        <select class="affiliate-field" name="state" id="aff_state">
                            <option value="">Select Option</option>
                            <?php foreach (\WPAffiliate\App\Helpers\WC::getStates($default_country_code ?? '') ?? [] as $value => $label) { ?>
                                <option value="<?php echo esc_attr($value) ?>">
                                    <?php echo esc_html($label) ?>
                                </option>
                            <?php } ?>
                        </select>
                        <p class="wpaff-text-danger"></p>
                    </div>
                </div>
            </div>

            <div class="wpaff-social-links-section wpaff-each-section">
                <div>
                    <span class="wpaff-text-color"><?php echo esc_attr__('Social Links', 'wp-affiliate') ?></span>
                </div>

                <div class="wpaff-two-columns">
                    <div class="wpaff-field-section">
                        <label for="aff_facebook_url"><?php echo esc_attr__('Facebook', 'wp-affiliate') ?></label>
                        <input class="wpaff-input input-text affiliate-field" id="aff_facebook_url"
                            name="facebook_url"
                            type="url" placeholder="https://www.facebook.com/">
                        <p class="wpaff-text-danger"></p>
                    </div>

                    <div class="wpaff-field-section">
                        <label for="aff_youtube_url"><?php echo esc_attr__('Youtube', 'wp-affiliate') ?></label>
                        <input class="wpaff-input input-text affiliate-field" id="aff_youtube_url"
                            name="youtube_url"
                            type="url" placeholder="https://www.youtube.com/">
                        <p class="wpaff-text-danger"></p>
                    </div>
                </div>


                <div class="wpaff-two-columns">
                    <div class="wpaff-field-section">
                        <label class="wpaff-text-color"
                            for="aff_tiktok_url"><?php echo esc_attr__('Tiktok', 'wp-affiliate') ?></label>
                        <input class="wpaff-input input-text affiliate-field" id="aff_tiktok_url"
                            name="tiktok_url"
                            type="url" placeholder="https://www.johndoe.com/">
                        <p class="wpaff-text-danger"></p>
                    </div>

                    <div class="wpaff-field-section">
                        <label class="wpaff-text-color"
                            for="aff_twitter_url"><?php echo esc_attr__('Twitter', 'wp-affiliate') ?></label>
                        <input class="wpaff-input input-text affiliate-field" id="aff_twitter_url"
                            name="twitter_url"
                            type="url" placeholder="https://www.twitter.com/">
                        <p class="wpaff-text-danger"></p>
                    </div>
                </div>

                <div class="wpaff-two-columns">
                    <div class="wpaff-field-section">
                        <label class="wpaff-text-color"
                            for="aff_instagram_url"><?php echo esc_attr__('Instagram', 'wp-affiliate') ?></label>
                        <input class="wpaff-input input-text affiliate-field" id="aff_instagram_url"
                            name="instagram_url"
                            type="url" placeholder="https://www.instagram.com/">
                        <p class="wpaff-text-danger"></p>
                    </div>

                    <div class="wpaff-field-section">
                        <label class="wpaff-text-color"
                            for="aff_website_url"><?php echo esc_attr__('Website', 'wp-affiliate') ?></label>
                        <input class="wpaff-input input-text affiliate-field" id="aff_website_url"
                            name="website_url"
                            type="url" placeholder="https://www.johndoe.com/">
                        <p class="wpaff-text-danger"></p>
                    </div>
                </div>
                <div class="wpaff-linkedin-section wpaff-field-section">
                    <label for="linkedin_url"><?php echo esc_attr__('Linkedin', 'wp-affiliate') ?></label>
                    <input class="wpaff-input input-text affiliate-field" name="linkedin_url"
                        id="aff_linkedin_url"
                        type="url" placeholder="https://www.linkedin.com/in/johndoe/">
                    <p class="wpaff-text-danger"></p>
                </div>

                <?php
                do_action('wpaff_wpaff-store-front-custom-fields');
                ?>
            </div>

            <div class="wpaff-save-button wpaff-each-section">
                <button class="wpaff-reg-btn wp-element-button wp-block-button__link" type="submit"
                    id="wpaff-reg-btn">
                    <span><?php echo esc_attr__('Register', 'wp-affiliate') ?></span>
                </button>
            </div>
        </div>
    </form>
    <div id="confirmation-block" class="hide">
            <?php echo wp_kses_post($affiliate_success_message); ?>
    </div>
</div>
