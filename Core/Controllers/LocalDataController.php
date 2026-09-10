<?php

namespace WPAffiliate\Core\Controllers;

defined("ABSPATH") or exit;

use Error;
use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Helpers\WC;
use WPAffiliate\App\Helpers\WordpressHelper;
use WPAffiliate\App\Route;
use Cartrabbit\Request\Request;
use Cartrabbit\Request\Response;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\Program;

class LocalDataController
{
    public function getLocalData(Request $request)
    {
        $rwpCurrency = Functions::getSelectedCurrency();
        $currentUserData = wp_get_current_user();
        $affiliateSettings = Settings::get('affiliate_settings');
        $default_program_id = $affiliateSettings['general']['default_program_id'] ?? null;

        $default_program_label = '';
        if (!empty($default_program_id)) {
            $default_program = Program::query()->find($default_program_id);
            $default_program_label = $default_program->title ?? '';
        }

        try {
            $localData = [
                'is_pro' => PluginHelper::isPRO(),
                'plugin_name' => WPAFF_PLUGIN_NAME,
                'user' => [
                    'nick_name' => $currentUserData->user_nicename,
                    'email' => $currentUserData->user_email,
                    'url' => $currentUserData->user_url,
                    'is_admin' => $currentUserData->caps['administrator']
                ],
                'nonces' => [
                    'dashboard_nonce' => WordpressHelper::createNonce('dashboard_nonce'),
                    'affiliate_nonce' => WordpressHelper::createNonce('affiliate_nonce'),
                    'program_nonce' => WordpressHelper::createNonce('program_nonce'),
                    'pending_payment_nonce' => WordpressHelper::createNonce('pending_payment_nonce'),
                    'payment_history_nonce' => WordpressHelper::createNonce('payment_history_nonce'),
                    'orders_nonce' => WordpressHelper::createNonce('orders_nonce'),
                    'commissions_nonce' => WordpressHelper::createNonce('commission_nonce'),
                ],
                'common' => [
                    'pagination_limit' => 10,
                    'wlr_apps_nonce' => '', //Woocommerce::create_nonce('wlr_apps_nonce'),
                    'wlr_common_user_nonce' => '',
                    'site_url' => site_url(),
                    'site_icon_url' => get_site_icon_url(),
                    'version' => WPAFF_VERSION,
                    'edit_campaign_url' => admin_url('admin.php?page=wp-loyalty-rules#/edit_earn_campaign'),
                ],
                'home_url' => get_home_url(),
                'admin_url' => admin_url(),
                'ajax_url' => admin_url('admin-ajax.php'),
                'ajax_name' => Route::AJAX_NAME,
                'currencies' => array(
                    'default_currency' => $default_currency = get_woocommerce_currency(),
                    'list_of_currency' => WC::getCurrencyList(),
                    'woo_currency_symbol' => WC::getWooCommerceCurrencySymbol($rwpCurrency),
                    'currency_position' => get_option('woocommerce_currency_pos'),
                ),
                'version' => WPAFF_VERSION,
                'affiliate_registration_url' => static::getRegistrationPageURL(),
                'wp_pages' => static::getWpPages(),
                'paypal_payment_available_for_chosen_currency' => apply_filters('wpaff_paypal_payment_available_for_currency', false, $rwpCurrency),
                'coupon_payment_available_for_chosen_currency' => apply_filters('wpaff_coupon_payment_available_for_currency', false, $rwpCurrency),
                'default_program_id' => $affiliateSettings['general']['default_program_id'] ?? null,
                'default_program' => !empty($default_program_id) ? [
                    'label' => $default_program_label,
                    'value' => $affiliateSettings['general']['default_program_id']
                ] : null,
                'labels' => static::getLabels(),
            ];

            $localize = apply_filters('wpaff_pro_local_data', $localData);

            return Response::success($localize);
        } catch (\Exception | Error $exception) {

            return Response::error(PluginHelper::serverErrorMessage());
        }
    }

    public static function getWpPages()
    {
        $pages = get_pages();

        $data = [];

        foreach ($pages as $index => $page) {
            $data[$index]['value'] = $page->ID;
            $data[$index]['label'] = $page->post_name;
            $data[$index]['page_url'] = get_permalink($page->ID);
        }

        return $data;
    }

    protected static function getRegistrationPageURL()
    {
        $page_id = Settings::get('affiliate_settings.general.affiliate_registration_page_id');

        if (empty($page_id)) return null;

        return get_permalink($page_id);
    }

    public static function getLabels()
    {
        return [
            'search' => __('Search', 'wp-affiliate'),
            'nav_links' => [
                'dashboard' => __('Dashboard', 'wp-affiliate'),
                'manage' => __('Manage', 'wp-affiliate'),
                'affiliates' => __('Affiliates', 'wp-affiliate'),
                'orders' => __('Orders', 'wp-affiliate'),
                'commissions' => __('Commissions', 'wp-affiliate'),
                'payouts' => __('Payouts', 'wp-affiliate'),
                'settings' => __('Settings', 'wp-affiliate'),
            ],
            'dashboard' => [
                'welcome_back' => __('Welcome Back', 'wp-affiliate'),
                'benchmarks' => [
                    'pending_affiliates' => __('Pending Affiliates', 'wp-affiliate'),
                    'total_sales' => __('Total Sales', 'wp-affiliate'),
                    'total_affiliates' => __('Total Affiliates', 'wp-affiliate'),
                    'total_payouts' => __('Total Payouts', 'wp-affiliate'),
                    'view_applicants' => __('View Applicants', 'wp-affiliate'),
                    'view_sales' => __('View Sales', 'wp-affiliate'),
                    'view_affiliates' => __('View Affiliates', 'wp-affiliate'),
                    'view_payouts' => __('View Payouts', 'wp-affiliate'),
                ],
                'recent_activities' => [
                    'recent_activities_title' => __('Recent Activities', 'wp-affiliate'),
                    'orders' => __('Orders', 'wp-affiliate'),
                    'commissions' => __('Commissions', 'wp-affiliate'),
                    'visits' => __('Visits', 'wp-affiliate'),
                    'order_headers' => static::getOrderTableHeaders(),
                    'commission_headers' => static::getCommissionTableHeaders(),
                    'visits_headers' => static::getVisitsTableHeaders(),
                ],
                'assistance' => [
                    'title' => __('Hey, do you need any assistance?', 'wp-affiliate'),
                    'description' => __("If you have questions or need help with WP Affiliate, let us know and we'll be happy to assist.", 'wp-affiliate'),
                    'support_team_button_text' => __('Talk with support team', 'wp-affiliate'),
                    'feature_request_button_text' => __('Feature Requests', 'wp-affiliate'),
                ],
                'spread_links' => [
                    'title' => __('Spread the word about your registration form!', 'wp-affiliate'),
                    'description' => __("Share your registration form link on social media to reach more people and increase participation in your affiliate program.", 'wp-affiliate'),
                ]
            ],
            'create_affiliate' => [
                'add_affiliate_title' => __('Add Affiliate', 'wp-affiliate'),
                'save_affiliate' => __('Save Affiliate', 'wp-affiliate'),
                'program' => __('Program', 'wp-affiliate'),
                'program_select_description' => __('Select one program to associate with this Affiliate.', 'wp-affiliate'),
                'personal_info' => __('Personal Info', 'wp-affiliate'),
                'personal_info_description' => __('Please provide the necessary personal information of the affiliate, including their name and email address.', 'wp-affiliate'),
                'first_name' => __('First Name', 'wp-affiliate'),
                'last_name' => __('Last Name', 'wp-affiliate'),
                'email' => __('Email', 'wp-affiliate'),
                'referral_code' => __('Referral Code', 'wp-affiliate'),
                'referral_code_confirmation_title' => __('Are you sure?', 'wp-affiliate'),
                'referral_code_confirmation_description' => __('Changing the referral code will update the existing one invalid.', 'wp-affiliate'),
                'cancel' => __('Cancel', 'wp-affiliate'),
                'update' => __('Update', 'wp-affiliate'),
                'submit' => __('Submit', 'wp-affiliate'),
                'are_you_sure' => __('Are you sure?', 'wp-affiliate'),
                'referral_exist' => __('The Coupon With Same Code is Already Exists Please Try With Different One.', 'wp-affiliate'),
                'referral_code_not_changed' => __('Referral Code Not changed', 'wp-affiliate'),
                'referral_code_required' => __('Referral Code cannot be empty', 'wp-affiliate'),
                'referral_change_confirmation_description' => __('Changing the referral code will update the existing one invalid.', 'wp-affiliate'),
            ],
            'update_program' => static::getUpdateProgramLabels(),
            'rules' => static::getRulesTranslation(),
            'programs' => [
                'manage' => __('Manage', 'wp-affiliate'),
                'yes' => __('Yes', 'wp-affiliate'),
                'edit' => __('Edit', 'wp-affiliate'),
                'program' => __('Program', 'wp-affiliate'),
                'cancel' => __('Cancel', 'wp-affiliate'),
                'it' => __('it', 'wp-affiliate'),
                'programs' => __('Programs', 'wp-affiliate'),
                'all' => __('All', 'wp-affiliate'),
                'active' => __('Active', 'wp-affiliate'),
                'activate' => __('Activate', 'wp-affiliate'),
                'draft' => __('Draft', 'wp-affiliate'),
                'archive' => __('Archive', 'wp-affiliate'),
                'create_program' => __('Create Program', 'wp-affiliate'),
                'filter_by_status' => __('Filter by Status', 'wp-affiliate'),
                'are_you_sure' => __('Are you sure?', 'wp-affiliate'),
                'program_will_be_drafted' => __('This Program will be Drafted?', 'wp-affiliate'),
                'program_will_be_activated' => __('This Program will be Activated?', 'wp-affiliate'),
                'program_will_be_archived' => __('This Program will be Archived?', 'wp-affiliate'),
                'program_draft_description' => __("If the program is transitioned to a draft status, it may adversely impact the functionality of affiliate links for associated affiliates.", 'wp-affiliate'),
                'program_not_found' => __('The program you are looking for is not found', 'wp-affiliate'),
                'program_not_found_description' => __("Uh oh, your program list is looking a little empty! Looks like the search didn't return any results", 'wp-affiliate'),
                'set_active' => __("Set Active", 'wp-affiliate'),
                'program_headers' => [
                    'name' => __('Program Name', 'wp-affiliate'),
                    'total_revenue' => __('Total Revenue', 'wp-affiliate'),
                    'total_affiliates' => __('Total Affiliates', 'wp-affiliate'),
                    'affiliate_commission' => __('Affiliate Commission', 'wp-affiliate'),
                    'commission_type' => __('Commission Type', 'wp-affiliate'),
                    'customer_discount' => __('Customer Discount', 'wp-affiliate'),
                    'actions' => __('Actions', 'wp-affiliate'),
                    'search' => __('search', 'wp-affiliate'),
                ]
            ],
            'orders' => [
                'all_orders' => __('All Orders', 'wp-affiliate'),
                'filter_by_status' => __('Filter by Status', 'wp-affiliate'),
                'orders_empty' => __('The sale detail you are looking for is not found', 'wp-affiliate'),
                'orders_empty_description' => __("Uh oh, your order list is looking a little empty! Looks like the search didn't return any results.", 'wp-affiliate'),
                'order_headers' => static::getOrderTableHeaders(),
            ],
            'commissions' => [
                'all_commissions' => __('All Commissions', 'wp-affiliate'),
                'filter_by_status' => __('Filter by status', 'wp-affiliate'),
                'commission_empty' => __('The commission detail you are looking for is not found.', 'wp-affiliate'),
                'commission_empty_description' => __("Uh oh, your commission list is looking a little empty! Looks like the search didn't return any results.", 'wp-affiliate'),
                'commission_headers' => static::getCommissionTableHeaders(),
            ],
            'payouts' => [
                'payouts' => __('Payouts', 'wp-affiliate'),
                'pending_payment_title' => __('Pending Payments', 'wp-affiliate'),
                'payment_history_title' => __('Payment History', 'wp-affiliate'),
                'pay' => __('pay', 'wp-affiliate'),
                'apply' => __('Apply', 'wp-affiliate'),
                'pending_payments' => [
                    'pay' => __('pay', 'wp-affiliate'),
                    'pending_payment_not_found' => __('The pending payment you are looking for is not found', 'wp-affiliate'),
                    'pending_payment_not_found_description' => __("Uh oh, pending payment is looking a little empty! Looks like the search didn't return any results.", 'wp-affiliate'),
                    'table_headers' => [
                        'affiliate' => __('Affiliate', 'wp-affiliate'),
                        'billing_email' => __('Billing Email', 'wp-affiliate'),
                        'to_pay' => __('To Pay', 'wp-affiliate'),
                        'actions' => __('Actions', 'wp-affiliate'),
                    ],
                    'no_payouts' => __('No Payouts Yet', 'wp-affiliate'),
                    'no_payouts_description' => __('Uh oh, Your Payouts list is looking a little empty! ', 'wp-affiliate'),
                ],
                'payment_history' => [
                    'revert' => __('Revert', 'wp-affiliate'),
                    'coupon_used' => __('Coupon Used', 'wp-affiliate'),
                    'payment_history_empty_title' => __("The payment history you are looking for is not found", 'wp-affiliate'),
                    'payment_history_empty_description' => __("Uh oh, payment history is looking a little empty! Looks like the search didn't return any results.", 'wp-affiliate'),
                    'revert_model' => [
                        'are_you_sure' => __('Are you sure?', 'wp-affiliate'),
                        'title' => __("This Actions Can't be Undone", 'wp-affiliate'),
                        'description' => __("The Amount will be added back to Affiliate Commission", 'wp-affiliate'),
                        'reverted' => __("Reverted", 'wp-affiliate'),
                        'reason_for_reverting' => __("Reason For Reverting", 'wp-affiliate'),
                        'cancel' => __("Cancel", 'wp-affiliate'),
                        'yes_revert_it' => __("Yes, Revert It", 'wp-affiliate')
                    ],
                    'table_headers' => [
                        'affiliate' => __('Affiliate', 'wp-affiliate'),
                        'amount_paid' => __('Amount Paid', 'wp-affiliate'),
                        'status' => __('Status', 'wp-affiliate'),
                        'payment_details' => __('Payment Details', 'wp-affiliate'),
                        'actions' => __('Actions', 'wp-affiliate')
                    ],
                ],

            ],
            'payment_model' => [
                'payout' => __('Payout', 'wp-affiliate'),
                'cancel' => __('Cancel', 'wp-affiliate'),
                'review_confirm_text' => __('Payout', 'wp-affiliate'),
                'total_amount_to_pay' => __('Total Amount to Pay', 'wp-affiliate'),
                'amount' => __('Amount', 'wp-affiliate'),
                'payment_source' => __('Payment Method', 'wp-affiliate'),
                'admin_notes' => __('Admin Notes', 'wp-affiliate'),
                'affiliate_notes' => __('Affiliate Notes', 'wp-affiliate'),
                'terms_and_condition' => __('I assure that the payout will be transferred to the affiliate account.', 'wp-affiliate'),

                //confirmation
                'confirm_payout_title' => __('Confirm Payout', 'wp-affiliate'),
                'affiliate' => __('Affiliate', 'wp-affiliate'),
                'payout_type' => __('Payout Type', 'wp-affiliate'),
                'total_paying_amount' => __('Total Paying Amount', 'wp-affiliate'),
                'edit_payout' => __('Edit Payout', 'wp-affiliate'),
                'submit_payment' => __('Submit Payment', 'wp-affiliate'),
            ],
            'affiliates' => [
                'affiliates' => __('Affiliates', 'wp-affiliate'),
                'program' => __('Program', 'wp-affiliate'),
                'choose_any_program' => __('Choose Any Program', 'wp-affiliate'),
                'create_wc_account' => __('Create Woocommerce Account', 'wp-affiliate'),
                'are_you_sure' => __('Are you sure?', 'wp-affiliate'),
                'selected_program' => __('Selected Program', 'wp-affiliate'),
                'requested_on' => __('Requested On', 'wp-affiliate'),
                'apply' => __('Apply', 'wp-affiliate'),
                'cancel' => __('Cancel', 'wp-affiliate'),
                'create' => __('Create', 'wp-affiliate'),
                'update' => __('Update', 'wp-affiliate'),
                'create_affiliate' => __('Create Affiliate', 'wp-affiliate'),
                'affiliate_will_be' => __('This Affiliate will be', 'wp-affiliate'),
                'pick_a_program' => __('Pick a program to assign to this affiliate.', 'wp-affiliate'),
                'approved' => __('Approved', 'wp-affiliate'),
                'pay_now' => __('Pay Now', 'wp-affiliate'),
                'change' => __('Change', 'wp-affiliate'),
                'pending' => __('Pending', 'wp-affiliate'),
                'rejected' => __('Rejected', 'wp-affiliate'),
                'no_program_created' => __("No Programs Yet", 'wp-affiliate'),
                'no_program_created_description' => __("Oops, it appears that you haven't created any programs yet", 'wp-affiliate'),
                'no_affiliate_found_title' => __('No Affiliate Entry Found', 'wp-affiliate'),
                'no_affiliate_found_description' => __('The Affiliate detail you are looking for is not found', 'wp-affiliate'),

                'no_affiliates_added' => __('No Affiliates Added Yet', 'wp-affiliate'),
                'no_affiliates_added_description' => __('Uh oh, Your affiliate list is looking a little empty! Time to add some new ones. You can import them or suggest some newbies to join the crew.', 'wp-affiliate'),
                'no_new_applicants' => __("There Are Currently No New Applicants", 'wp-affiliate'),
                'no_new_applicants_description' => __("Applicants Under your affiliation appear here for review. Sharing the link can help increase the number of applications", 'wp-affiliate'),
                'no_affiliates_rejected' => __('No Affiliates Have Been Rejected', 'wp-affiliate'),
                'no_affiliates_rejected_description' => __('Affiliates that have been rejected will be visible here', 'wp-affiliate'),
                'tabs' => [
                    'sales' => __('Sales', 'wp-affiliate'),
                    'commissions' => __('Commissions', 'wp-affiliate'),
                    'transactions' => __('Transactions', 'wp-affiliate'),
                    'payouts' => __('Payouts', 'wp-affiliate'),
                    'coupons' => __('Coupons', 'wp-affiliate'),
                    'profile' => __('Profile', 'wp-affiliate'),
                ],
                'affiliate_sales' => [
                    'all_orders' => __('All Orders', 'wp-affiliate'),
                    'order' => __('Order', 'wp-affiliate'),
                    'date' => __('Date', 'wp-affiliate'),
                    'customer' => __('Customer', 'wp-affiliate'),
                    'medium' => __('Medium', 'wp-affiliate'),
                    'total_amount' => __('Total Amount', 'wp-affiliate'),
                    'program' => __('Program', 'wp-affiliate'),
                    'status' => __('Status', 'wp-affiliate'),
                    'orders_empty' => __('The sale detail you are looking for is not found', 'wp-affiliate'),
                    'orders_empty_description' => __("Uh oh, your order list is looking a little empty! Looks like the search didn't return any results.", 'wp-affiliate'),
                    'no_sales_yet' => __('No Sales Yet', 'wp-affiliate'),
                    'no_sales_yet_description' => __('Oops, it appears that this affiliate has yet to make any sales.', 'wp-affiliate'),

                    //cards
                    'overview' => __('Overview', 'wp-affiliate'),
                    'no_of_sales' => __('No of Sales', 'wp-affiliate'),
                    'total_referrals' => __('Total Referrals', 'wp-affiliate'),
                    'total_revenue' => __('Total Revenue', 'wp-affiliate'),
                    'commission_earned' => __('Commission Earned', 'wp-affiliate'),
                ],

                'affiliate_commissions' => [
                    'all_commissions' => __('All Commissions', 'wp-affiliate'),
                    'order' => __('Order', 'wp-affiliate'),
                    'date' => __('Date', 'wp-affiliate'),
                    'customer' => __('Customer', 'wp-affiliate'),
                    'commission' => __('Commission', 'wp-affiliate'),
                    'type' => __('Type', 'wp-affiliate'),
                    'status' => __('Status', 'wp-affiliate'),
                    'commission_not_found_title' => __('The commission detail you are looking for is not found', 'wp-affiliate'),
                    'commission_not_found_description' => __("Uh oh, your commission detail list is looking a little empty! Looks like the search didn't return any results.", 'wp-affiliate'),
                    'no_commission_yet' => __('No Commission Yet', 'wp-affiliate'),
                    'no_commission_yet_description' => __('Oops, it appears that this affiliate has yet to make any sales.', 'wp-affiliate'),

                    //cards
                    'overview' => __('Overview', 'wp-affiliate'),
                    'no_of_sales' => __('No of Sales', 'wp-affiliate'),
                    'total_referrals' => __('Total Referrals', 'wp-affiliate'),
                    'total_revenue' => __('Total Revenue', 'wp-affiliate'),
                    'commission_earned' => __('Commission Earned', 'wp-affiliate'),
                ],

                'affiliate_payouts' => [
                    'all_payouts' => __('All Payouts', 'wp-affiliate'),
                    'date' => __('Date', 'wp-affiliate'),
                    'amount' => __('Amount', 'wp-affiliate'),
                    'status' => __('Status', 'wp-affiliate'),
                    'reverted' => __('Reverted', 'wp-affiliate'),
                    'revert_reason' => __('Revert Reason', 'wp-affiliate'),
                    'payment_type' => __('Payment Type', 'wp-affiliate'),
                    'affiliate_notes' => __('Affiliate Notes', 'wp-affiliate'),
                    'admin_notes' => __("Admin Notes", 'wp-affiliate'),
                    'payout_not_found_title' => __('The payout detail you are looking for is not found', 'wp-affiliate'),
                    'payout_not_found_description' => __("Uh oh, your payout detail list is looking a little empty! Looks like the search didn't return any results.", 'wp-affiliate'),
                    'no_payouts_yet' => __('No Payouts Yet', 'wp-affiliate'),
                    'no_payouts_yet_description' => __('Uh oh, Your Payouts list is looking a little empty! Time to add some new ones.', 'wp-affiliate'),

                    //cards
                    'overview' => __('Overview', 'wp-affiliate'),
                    'unpaid_commission' => __('Unpaid Commissions', 'wp-affiliate'),
                    'total_paid' => __('Total Paid', 'wp-affiliate'),
                    'commission_earned' => __('Commission Earned', 'wp-affiliate'),
                ],

                'affiliate_transactions' => [
                    'all_transactions' => __('All Transactions', 'wp-affiliate'),
                    'date' => __('Date', 'wp-affiliate'),
                    'amount' => __('Amount', 'wp-affiliate'),
                    'type' => __('Type', 'wp-affiliate'),
                    'system_notes' => __('System Notes', 'wp-affiliate'),
                    'transaction_not_found_title' => __('The transaction detail you are looking for is not found', 'wp-affiliate'),
                    'transaction_not_found_description' => __("Uh oh, your transaction detail list is looking a little empty! Looks like the search didn't return any results.", 'wp-affiliate'),
                    'no_transactions_yet' => __('No Transactions Yet', 'wp-affiliate'),
                    'no_transactions_yet_description' => __("Oops, it appears that this affiliate has doesn't have any transactions yet", 'wp-affiliate'),
                ],

                'affiliate_coupons' => [
                    'coupons' => __('Coupons', 'wp-affiliate'),
                    'coupon_code' => __('Coupon Code', 'wp-affiliate'),
                    'regenerate' => __('Regenerate', 'wp-affiliate'),
                    'are_you_sure' => __('Are you sure?', 'wp-affiliate'),
                    'regenerate_confirmation_description' => __('The Affiliate Program Customer Discount section will be used to generate coupon?', 'wp-affiliate'),
                    'cancel' => __('Cancel', 'wp-affiliate'),
                    'regenerate_it' => __('Yes, Regenerate it!', 'wp-affiliate'),
                    'no_coupons' => __('No, Coupons', 'wp-affiliate')
                ],
                'affiliate_profile' => [
                    'profile' => __('Profile', 'wp-affiliate'),
                    'save_changes' => __('Save Changes', 'wp-affiliate'),
                    'personal_info' => __('Personal Info', 'wp-affiliate'),
                    'first_name' => __('First Name', 'wp-affiliate'),
                    'last_name' => __('Last Name', 'wp-affiliate'),
                    'email' => __('Email', 'wp-affiliate'),
                    'billing_email' => __('Billing Email', 'wp-affiliate'),
                    'phone_number' => __('Phone Number', 'wp-affiliate'),
                    'shipping_address' => __('Shipping Address', 'wp-affiliate'),
                    'address' => __('Address', 'wp-affiliate'),
                    'city' => __('City', 'wp-affiliate'),
                    'zip_code' => __('Zip Code', 'wp-affiliate'),
                    'country' => __('Country', 'wp-affiliate'),
                    'state' => __('State', 'wp-affiliate'),
                    'social_links' => __('Social Links', 'wp-affiliate'),
                    'affiliate_meta_details_title' => __('Details From Program Registration', 'wp-affiliate'),
                ]
            ],
            'settings' => [
                'tabs' => [
                    'license' => __('License', 'wp-affiliate'),
                    'general' => __('General', 'wp-affiliate'),
                    'affiliates' => __('Affiliates', 'wp-affiliate'),
                    'emails' => __('Emails', 'wp-affiliate'),
                    'payments' => __('Payments', 'wp-affiliate')
                ],
                'license' => [
                    'title' => __('License', 'wp-affiliate'),
                    'license_key' => __('License Key', 'wp-affiliate'),
                    'activate' => __('Activate', 'wp-affiliate'),
                    'activated_message' => __('License activated succssfully', 'wp-affiliate'),
                    'deactivate' => __('Deactivate', 'wp-affiliate'),
                    'deactivated_message' => __('License deactivated succssfully', 'wp-affiliate'),
                    'activated' => __('Activated', 'wp-affiliate'),
                    'deactivated' => __('Deactivated', 'wp-affiliate'),
                    'expired' => __('Expired', 'wp-affiliate'),
                    'expired_message' => __('License is expired', 'wp-affiliate'),
                ],
                'general' => [
                    'title' => __('General Settings', 'wp-affiliate'),
                    'save_changes' => __('Save Changes', 'wp-affiliate'),
                    'cookie_duration_title' => __('Cookie Duration', 'wp-affiliate'),
                    'cookie_duration_description' => __('Set the expiration for the affiliate tracking cookie', 'wp-affiliate'),
                    'duration_in_days' => __('Duration in days', 'wp-affiliate'),
                    'no_of_days' => __('No of days', 'wp-affiliate'),

                    'commission_settings_title' => __('Commission Settings', 'wp-affiliate'),
                    'commission_settings_description' => __('Manage the Charges related to shipping and taxes in the commission calculation', 'wp-affiliate'),
                    'exclude_shipping_title' => __('Exclude Shipping', 'wp-affiliate'),
                    'exclude_shipping_description' => __('Exclude shipping costs in the calculation of commissions.', 'wp-affiliate'),
                    'exclude_taxes_title' => __('Exclude Taxes', 'wp-affiliate'),
                    'exclude_taxes_description' => __('Exclude taxes costs in the calculation of commissions.', 'wp-affiliate'),

                    'contact_information_title' => __('Contact Information', 'wp-affiliate'),
                    'contact_information_description' => __('Provide Your Email Address which the store and its affiliates can use to contact you', 'wp-affiliate'),
                    'merchant_name_title' => __('Merchant Name', 'wp-affiliate'),
                    'merchant_email' => __('Email Address', 'wp-affiliate'),

                    'customize_theme_title' => __('Customize Theme As you want', 'wp-affiliate'),
                    'customize_theme_description' => __('Choose the Primary and Secondary Color', 'wp-affiliate'),
                    'primary_color_title' => __('Primary Color', 'wp-affiliate'),
                    'secondary_color_title' => __('Secondary Color', 'wp-affiliate'),
                    'deactivate' => __('Deactivate', 'wp-affiliate'),
                ],
                'affiliates' => [
                    'title' => __('Affiliate Settings', 'wp-affiliate'),
                    'save_changes' => __('Save Changes', 'wp-affiliate'),
                    'registration_page_title' => __('Registration Page', 'wp-affiliate'),
                    'registration_page_description' => __("Select the Affiliate registration page that you've generated using the [wpaff_affiliate_go_registration_form] shortcode.", 'wp-affiliate'),
                    'allow_affiliate_registration' => __("Allow Affiliate Registration", 'wp-affiliate'),
                    'registration_page_url' => __("Registration Page URL", 'wp-affiliate'),
                    'your_shortcode' => __("Your shortcode", 'wp-affiliate'),
                    'select_program_description' => __("Select a program to assign when affiliate registration", 'wp-affiliate'),

                    'recaptcha_title' => __('Google Recaptcha V3', 'wp-affiliate'),
                    'recaptcha_description' => __('RECAPTCHA is a free service that protects your site from spam and abuse', 'wp-affiliate'),
                    'site_key' => __('Site Key', 'wp-affiliate'),
                    'secret_key' => __('Secret Key', 'wp-affiliate'),

                    'auto_approve_commission_title' => __('Commission', 'wp-affiliate'),
                    'auto_approve_commission_description' => __('Auto Approve Affiliate Commission', 'wp-affiliate'),
                    'auto_approve_commission' => __('Auto Approve Commission', 'wp-affiliate'),
                    'immediate' => __('Immediate', 'wp-affiliate'),
                    'delay' => __('Delay', 'wp-affiliate'),
                    'after_n_no_of_days' => __('After N no of Days', 'wp-affiliate'),
                    'delay_description' => __('Setting 0 days will lead to immediate approval', 'wp-affiliate'),

                    'customize_order_status_title' => __('Customize Order Status', 'wp-affiliate'),
                    'customize_order_status_description' => __('Customize your order status to either receive the commission amount upon successful completion, or reject the commission if the order fails.', 'wp-affiliate'),
                    'successful_order_status' => __('Successful Order Status', 'wp-affiliate'),
                    'failure_order_status' => __('Failure Order Status', 'wp-affiliate'),

                    'affiliate_url_options_title' => __('Affiliate URL options', 'wp-affiliate'),
                    'affiliate_url_options_description' => __('Modify the Affiliate URL variable as needed', 'wp-affiliate'),
                    'url_variable' => __('URL Variable', 'wp-affiliate'),
                    'url_variable_preview' => __('Affiliates can view referral URLs by appending either their affiliate id or username.', 'wp-affiliate'),
                ],
                'emails' => [
                    'affiliate_email_tab' => __('Affiliate Emails', 'wp-affiliate'),
                    'admin_email_tab' => __('Admin Emails', 'wp-affiliate'),

                    'affiliate_email_title' => __('Affiliate Email Settings', 'wp-affiliate'),
                    'save_changes' => __('Save Changes', 'wp-affiliate'),

                    'affiliate_approved_email_title' => __('Affiliate Approved Email', 'wp-affiliate'),
                    'affiliate_approved_email_description' => __('Sent to the affiliate when their account is approved in the program', 'wp-affiliate'),

                    'affiliate_rejected_email_title' => __('Affiliate Rejected Email', 'wp-affiliate'),
                    'affiliate_rejected_email_description' => __('Sent to the affiliate when their account is rejected in the program', 'wp-affiliate'),
                    'commission_approved_email_title' => __('Commission Approved Email', 'wp-affiliate'),
                    'commission_approved_email_description' => __('Sent to the affiliate when their commission is approved', 'wp-affiliate'),
                    'commission_rejected_email_title' => __('Commission Rejected Email', 'wp-affiliate'),
                    'commission_rejected_email_description' => __('Sent to the affiliate when their commission is rejected', 'wp-affiliate'),
                    'payment_processed_email_title' => __('Payment Processed Email', 'wp-affiliate'),
                    'payment_processed_email_description' => __('Sent to the affiliate when their payments are processed', 'wp-affiliate'),

                    'admin_email_title' => __('Admin Email Settings', 'wp-affiliate'),

                    'affiliate_registration_title' => __('New Affiliate Registration Email', 'wp-affiliate'),
                    'affiliate_registration_description' => __('Sent to the store owner when a new affiliate registers', 'wp-affiliate'),
                    'affiliate_sale_email_title' => __('New Affiliate Sale Email', 'wp-affiliate'),
                    'affiliate_sale_email_description' => __('The Email is sent to the store owner when an affiliate gets you a sale', 'wp-affiliate'),
                ]
            ],
            'signup_form' => static::getSignupFormLabels(),
            'validations' => [
                'validation_failed' => __('Validation Failed', 'wp-affiliate'),
                'create_affiliate' => [
                    /* translators: placeholder description */
                    'first_name_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('First Name', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'program_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Program', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'last_name_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Last Name', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'email_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Email', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'not_a_valid_email' => vsprintf(esc_html__('Not a valid %s', 'wp-affiliate'), [__('Email', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'referral_code_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Referral code', 'wp-affiliate')]),
                ],
                'payout_model' => [
                    /* translators: placeholder description */
                    'admin_notes_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Admin Notes', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'amount_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Amount', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'payment_source_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Payment Source', 'wp-affiliate')]),
                    'missing_billing_email' => __('Missing billing email for affiliate', 'wp-affiliate'),
                    'amount_less_than' => __('Amount must be less than', 'wp-affiliate'),
                    'value_greater_than_zero' => __('Value must be greater than zero', 'wp-affiliate'),
                    /* translators: placeholder description */
                    'affiliate_notes_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Affiliate Notes', 'wp-affiliate')]),
                    'accept_terms_and_condition' => __('Accept the terms and conditions', 'wp-affiliate'),
                ],
                'affiliate_profile' => [
                    /* translators: placeholder description */
                    'phone_number_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Phone Number', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'phone_number_min_max' => vsprintf(esc_html__('%1$s must be at least %2$d digits and at most %3$d', 'wp-affiliate'), [__('Phone Number', 'wp-affiliate'), 4, 20]),
                    /* translators: placeholder description */
                    'first_name_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('First Name', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'last_name_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Last Name', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'email_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Email', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'not_a_valid_email' => vsprintf(esc_html__('Not a valid %s', 'wp-affiliate'), [__('Email', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'address_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Address', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'city_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('City', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'zipcode_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Zip Code', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'country_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Country', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'invalid_url' => esc_html__('Invalid url', 'wp-affiliate'),
                ],
                'settings' => [
                    'license' => [
                        /* translators: placeholder description */
                        'license_key_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('License Key', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'invalid_license_key' => vsprintf(esc_html__('Invalid %s', 'wp-affiliate'), [__('License Key', 'wp-affiliate')]),
                    ],
                    'general' => [
                        /* translators: placeholder description */
                        'cookie_duration_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Cookie Duration', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'exclude_shipping_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Exclude Shipping', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'exclude_taxes_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Exclude Taxes', 'wp-affiliate')]),

                        /* translators: placeholder description */
                        'merchant_name_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Merchant Name', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'merchant_email_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Merchant Email', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'merchant_email_email' => vsprintf(esc_html__('Not a valid %s', 'wp-affiliate'), [__('Email', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'primary_color_is_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Primary Color', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'secondary_color_is_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Secondary Color', 'wp-affiliate')]),
                    ],
                    'affiliate' => [
                        /* translators: placeholder description */
                        'allow_affiliate_registration_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Allow Affiliate Registration', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'affiliate_registration_page_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Affiliate Registration Page', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'short_code_name_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Short Code Name', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'auto_approve_commission_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Auto Approve Commission', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'auto_approve_delay_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Auto Approve Delay in days', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'default_program_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Default Program', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'successful_order_status_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Successful Order Status', 'wp-affiliate')]),
                        /* translators: placeholder description */
                        'failure_order_status_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Failure Order Status', 'wp-affiliate')]),
                        'order_status_duplicate' => __('Successful and failure order statuses cannot be the same', 'wp-affiliate'),
                        'url_variable_min' => __('Url variable must be at least 3 characters long', 'wp-affiliate'),
                        /* translators: placeholder description */
                        'url_variable_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Url Variable', 'wp-affiliate')]),
                    ]
                ],
                'update_program' => [
                    /* translators: placeholder description */
                    'title_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Title', 'wp-affiliate')]),
                    'start_date_invalid' => __('Invalid date format', 'wp-affiliate'),
                    'end_date_gt_start_date' => __('End date must be higher than start date', 'wp-affiliate'),
                    /* translators: placeholder description */
                    'status_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Status', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'commission_type_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Commission Type', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'commission_sub_type_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Commission Sub Type', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'amount_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Amount', 'wp-affiliate')]),
                    'value_greater_than_zero' => __('Value must be greater than zero', 'wp-affiliate'),
                    /* translators: placeholder description */
                    'percentage_is_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Percentage', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'percentage_at_most_hundred' => vsprintf(esc_html__('%s must be at most 100', 'wp-affiliate'), [__('Percentage', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'currency_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Currency', 'wp-affiliate')]),

                    'tier_duplication' => __('Duplicate Condition and Currency Selected', 'wp-affiliate'),
                    //customer discount type

                    /* translators: placeholder description */
                    'customer_discount_type_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Customer Discount Type', 'wp-affiliate')]),
                    'invalid_value' => __('Invalid value', 'wp-affiliate'),
                    /* translators: placeholder description */
                    'individual_use_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Individual Use', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'exclude_sale_items_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Exclude Sale Item', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'product_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Products', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'category_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Categories', 'wp-affiliate')]),

                    /* translators: placeholder description */
                    'recurring_commission_enabled' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Recurring commission', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'type_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Type', 'wp-affiliate')]),

                    'value_must_be_whole_number' => __("The Value must be a whole number", 'wp-affiliate'),
                    /* translators: placeholder description */
                    'interval_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Interval', 'wp-affiliate')]),
                ],
                'rules' => [
                    /* translators: placeholder description */
                    'title_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Title', 'wp-affiliate')]),
                    'start_date_invalid' => __('Invalid date format', 'wp-affiliate'),
                    'end_date_gt_start_date' => __('End date must be higher than start date', 'wp-affiliate'),
                    /* translators: placeholder description */
                    'status_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Status', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'type_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Type', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'percentage_is_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Percentage', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'amount_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Amount', 'wp-affiliate')]),
                    'value_greater_than_zero' => __('Value must be greater than zero', 'wp-affiliate'),
                    /* translators: placeholder description */
                    'affiliate_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Affiliate', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'product_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Products', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'category_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Categories', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'percentage_at_most_hundred' => vsprintf(esc_html__('%s must be at most 100', 'wp-affiliate'), [__('Percentage', 'wp-affiliate')]),
                ],
                'signup_form' => [
                    /* translators: placeholder description */
                    'label_name_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Label Name', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'field_name_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Field Name ', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'title_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Title', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'description_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Description', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'button_text_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Button Text', 'wp-affiliate')]),
                    'button_text_maximum_50' => __('Button text should not exceed 50 characters', 'wp-affiliate'),
                    /* translators: placeholder description */
                    'css_style_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Css Style', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'header_text_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Header Text ', 'wp-affiliate')]),
                    /* translators: placeholder description */
                    'body_text_required' => vsprintf(esc_html__('%s is required', 'wp-affiliate'), [__('Body Text', 'wp-affiliate')]),
                ]
            ]
        ];
    }

    public static function getOrderTableHeaders()
    {
        return [
            'order' => __('Order', 'wp-affiliate'),
            'customer' => __('Customer', 'wp-affiliate'),
            'email' => __('Email', 'wp-affiliate'),
            'affiliate' => __('Affiliate', 'wp-affiliate'),
            'total' => __('Total', 'wp-affiliate'),
            'status' => __('Status', 'wp-affiliate'),
        ];
    }

    public static function getCommissionTableHeaders()
    {
        return [
            'order' => __('Order', 'wp-affiliate'),
            'affiliate' => __('Affiliate', 'wp-affiliate'),
            'type' => __('Type', 'wp-affiliate'),
            'total' => __('Total', 'wp-affiliate'),
            'commission' => __('Commission', 'wp-affiliate'),
            'status' => __('Status', 'wp-affiliate'),
        ];
    }

    public static function getVisitsTableHeaders()
    {
        return [
            'orders' => __('Orders', 'wp-affiliate'),
            'url' => __('URL', 'wp-affiliate'),
            'ip_address' => __('IP Address', 'wp-affiliate'),
        ];
    }

    public static function getUpdateProgramLabels()
    {
        return [
            'tabs' => [
                'program_details' => __('Program Details', 'wp-affiliate'),
                'rules' => __('Rules', 'wp-affiliate'),
                'signup_form' => __('Signup Form', 'wp-affiliate'),
                'rules_tab_access_warning' => __('Create program to access this tab', 'wp-affiliate')
            ],
            'create_page_title' => __('Enter Program Details', 'wp-affiliate'),
            'edit_page_title' => __('Enter Program Details', 'wp-affiliate'),
            'save_program' => __('Save Program', 'wp-affiliate'),
            'active' => __('Active', 'wp-affiliate'),
            'set_active' => __('Set Active', 'wp-affiliate'),
            'general' => [
                'general_title' => __('General', 'wp-affiliate'),
                'general_description' => __('Please provide the essential details for creating the program.', 'wp-affiliate'),
                'title' => __('Title', 'wp-affiliate'),
                'description' => __('Description', 'wp-affiliate'),
                'auto_approve' => __('Auto Approve', 'wp-affiliate'),
                'note' => __('Note', 'wp-affiliate'),
                'auto_approve_note' => __('If the Program is selected for default affiliate registration it will decide whether we need to auto approve the affiliate or not.', 'wp-affiliate'),
                'start_date' => __('Start Date', 'wp-affiliate'),
                'end_date' => __('End Date', 'wp-affiliate'),
            ],
            'affiliate_commission' => [
                'affiliate_commission_title' => __('Affiliate Commission', 'wp-affiliate'),
                'affiliate_commission_description' => __('Please provide details on how an affiliates in this program are to earn commission for referral sales', 'wp-affiliate'),
                'commission_type_title' => __('Commission Type', 'wp-affiliate'),
                'type' => __('Type', 'wp-affiliate'),
                'amount' => __('Amount', 'wp-affiliate'),
                'percentage' => __('Percentage', 'wp-affiliate'),
                'rule_based_note' => __('When selecting the rule-based option, you will have access to more advanced configuration settings in the Rules tab. This option applies to each line item , not from the order total.', 'wp-affiliate'),

                'recurring_option_title' => __('Recurring options', 'wp-affiliate'),
                'recurring_option_description' => __('Checking this box will enable affiliates to earn commissions either for lifetime or for the first X number of orders.', 'wp-affiliate'),
                'enable_recurring_commission_title' => __('Enable recurring options', 'wp-affiliate'),
                'recurring_option_type' => __('Recurring option Type', 'wp-affiliate'),
                'interval' => __('Interval', 'wp-affiliate'),
            ],
            'customer_discount' => [
                'customer_discount_title' => __('Customer Discount', 'wp-affiliate'),
                'customer_discount_description' => __("Specify the Discount to be offered to customers who use an affiliate's link or discount code", 'wp-affiliate'),
                'discount_type' => __("Discount Type", 'wp-affiliate'),
                'percentage' => __("Percentage", 'wp-affiliate'),
                'amount' => __("Amount", 'wp-affiliate'),
                'allow_free_shipping_title' => __("Allow Free Shipping", 'wp-affiliate'),
                'allow_free_shipping_description' => __('Check this box if the coupon grants free shipping. A free shipping method must be enabled in your shipping zone and be set to require "a valid free shipping coupon"', 'wp-affiliate'),
                'limits' => __('Limits', 'wp-affiliate'),
                'minimum_spend' => __('Minimum Spend', 'wp-affiliate'),
                'maximum_spend' => __('Maximum Spend', 'wp-affiliate'),
                'individual_use_only' => __('Individual use Only', 'wp-affiliate'),
                'individual_use_only_description' => __('Check this box if the coupon cannot be used in conjunction with other coupons.ef', 'wp-affiliate'),
                'exclude_sale_items_title' => __('Exclude Sale Items', 'wp-affiliate'),
                'exclude_sale_items_description' => __('Check this box if the coupon should not apply to items on sale. Per-item coupons will only work if the item is not on sale. Per-cart coupons will only work if there are items in the cart that are not on sale', 'wp-affiliate'),
                'products' => __('Products', 'wp-affiliate'),
                'exclude_products' => __('Exclude Products', 'wp-affiliate'),
                'categories' => __('Categories', 'wp-affiliate'),
                'exclude_categories' => __('Exclude Categories', 'wp-affiliate'),
                'usage_limit_per_user_title' => __('Usage Limit Per User', 'wp-affiliate'),
                'usage_limit_per_user_description' => __('When setting usage limits, the default value is 1 use per user. Leaving it unchecked allows unlimited usage, ensuring fair distribution of discounts', 'wp-affiliate'),
            ],
        ];
    }

    private static function getRulesTranslation()
    {
        return [
            'add_rule' => __('Add Rule', 'wp-affiliate'),
            'table_headers' => [
                'rule_title' => __('Rule Title', 'wp-affiliate'),
                'start_date' => __('Start Date', 'wp-affiliate'),
                'end_date' => __('End Date', 'wp-affiliate'),
                'based_on' => __('Based on', 'wp-affiliate'),
                'commission' => __('Commission', 'wp-affiliate'),
                'affiliates' => __('Affiliates', 'wp-affiliate'),
                'actions' => __('Actions', 'wp-affiliate'),
            ],
            'are_you_sure' => __('Are you sure?', 'wp-affiliate'),
            'rule_will_be_activated' => __('This Rule Will be Activated', 'wp-affiliate'),
            'rule_will_be_drafted' => __('This Rule Will be Drafted', 'wp-affiliate'),
            'rule_draft_description' => __("If a rule is in draft status, it may not be included in commission calculations, potentially impacting the earnings for associated affiliates", 'wp-affiliate'),
            'activate' => __('Activate', 'wp-affiliate'),
            'cancel' => __('Cancel', 'wp-affiliate'),
            'heads_up' => __('Heads Up!', 'wp-affiliate'),
            'rule_note' => __("If the program isn't rule-based, adding and activating rules will earn bonus commissions", 'wp-affiliate'),
            'program' => __("Program", 'wp-affiliate'),
            'draft' => __('Draft', 'wp-affiliate'),
            'it' => __('it', 'wp-affiliate'),

            'rule_title' => __('Rule Title', 'wp-affiliate'),
            'commission' => __('Commission', 'wp-affiliate'),
            'commission_description' => __('Please provide details on how an affiliates in this rule are to earn commission', 'wp-affiliate'),
            'product' => __('Product', 'wp-affiliate'),
            'category' => __('Category', 'wp-affiliate'),
            'products' => __('Products', 'wp-affiliate'),
            'categories' => __('Categories', 'wp-affiliate'),
            'commission_type' => __('Commission Type', 'wp-affiliate'),
            'amount' => __('Amount', 'wp-affiliate'),
            'percentage' => __('Percentage', 'wp-affiliate'),
            'conditions' => __('Conditions', 'wp-affiliate'),
            'conditions_description' => __('Choose the affiliates which this rule can apply', 'wp-affiliate'),
            'choose_affiliates' => __('Choose Affiliates', 'wp-affiliate'),
            'general' => __('General', 'wp-affiliate'),
            'optional' => __('Optional', 'wp-affiliate'),
            'general_description' => __('Please provide the additional details for creating the rule', 'wp-affiliate'),
            'description' => __('Description', 'wp-affiliate'),
            'start_date' => __('Start Date', 'wp-affiliate'),
            'end_date' => __('End Date', 'wp-affiliate'),
            'save_rule' => __('Save Rule', 'wp-affiliate'),
        ];
    }

    private static function getSignupFormLabels()
    {
        return [
            'auto_approve' => __('Auto Approve', 'wp-affiliate'),
            'customize' => __('Customize', 'wp-affiliate'),
            'confirmation_page' => __('Confirmation Page', 'wp-affiliate'),
            'advanced' => __('Advanced', 'wp-affiliate'),
            'fields' => __('Fields', 'wp-affiliate'),
            'overview' => __('Overview', 'wp-affiliate'),
            'title' => __('Title', 'wp-affiliate'),
            'about_program' => __('About Program', 'wp-affiliate'),
            'overview_button_text' => __('Button Text', 'wp-affiliate'),
            'confirmation_header_text' => __('Header Text', 'wp-affiliate'),
            'confirmation_body_text' => __('Body Text', 'wp-affiliate'),
            'confirmation_icon_url' => __('Icon Url', 'wp-affiliate'),
            'confirmation_auto_approve_note' => __("If the program is auto-approved, use the shortcodes {{affiliate_link}}, {{program_name}}, and {{affiliate_dashboard}} in the confirmation screen to automatically replace them with the backend values upon affiliate registration.", 'wp-affiliate'),
            'enable_css' => __('Enable CSS', 'wp-affiliate'),
            'enable_css_description' => __('Customize the form by using custom CSS', 'wp-affiliate'),
            'save' => __('Save', 'wp-affiliate'),
            'copy_paste_shortcode' => __('Copy and paste this shortcode', 'wp-affiliate'),
            'copy_past_shortcode_continue' => __("into any page's content area to build your affiliate section", 'wp-affiliate'),
        ];
    }
}
