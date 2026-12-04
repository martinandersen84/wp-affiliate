<?php

namespace WPAffiliate\Core\Controllers\StoreFront;

defined("ABSPATH") or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Helpers\WordpressHelper;
use WPAffiliate\App\Services\AffiliateUser;
use WPAffiliate\App\Services\Database;
use Cartrabbit\Request\Request;
use Cartrabbit\Request\Response;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Program;
use WPAffiliate\Core\ValidationRequest\Affiliate\AffiliateRegisterRequest;

class RegisterController
{
    public static function newAffiliateRequest(Request $request)
    {
        // Con el registro cerrado en Ajustes solo se ocultaba el formulario:
        // la ruta AJAX seguia creando afiliados.
        if (!Settings::get('affiliate_settings.general.allow_affiliate_registration')) {
            Response::error(['message' => __('El registro de afiliados está cerrado.', 'wp-affiliate')], 403);
        }

        static::verifyNonce($request);

        if (apply_filters('wpaff_enable_spam_verification_services', true)) {
            PluginHelper::verifyGoogleRecaptcha($request);
        }

        $request->validate(new AffiliateRegisterRequest());

        Database::beginTransaction();

        try {
            //create member
            $memberData = [];

            $memberData['first_name'] = $request->get('first_name');
            $memberData['last_name'] = $request->get('last_name');
            $memberData['email'] = $email = $request->get('email');
            $memberData['type'] = $type = 'affiliate';
            $memberData['created_at'] = Functions::currentUTCTime();
            $memberData['updated_at'] = Functions::currentUTCTime();

            $isInserted = Member::query()->create($memberData);

            if (!$isInserted) {
                Response::error(PluginHelper::serverErrorMessage());
            }

            $affiliateData = [];

            $memberId = Member::query()->lastInsertedId();

            $affiliateData['status'] = 'pending';
            $affiliateData['member_id'] = $memberId;
            $affiliateData['phone_number'] = $request->get('phone_number');
            $shippingDetails = [
                'address' => $request->get('address'),
                'city' => $request->get('city'),
                'zip_code' => $request->get('zip_code'),
                'state' => $request->get('state'),
                'country' => $request->get('country'),
            ];

            $socialLinks = [
                'facebook_url' => $request->get('facebook_url'),
                'tiktok_url' => $request->get('tiktok_url'),
                'youtube_url' => $request->get('youtube_url'),
                'twitter_url' => $request->get('twitter_url'),
                'website_url' => $request->get('website_url'),
                'linkedin_url' => $request->get('linkedin_url'),
                'instagram_url' => $request->get('instagram_url'),
            ];

            $affiliateData['shipping_address'] = wp_json_encode($shippingDetails);
            $affiliateData['social_links'] = wp_json_encode($socialLinks);

            $affiliateData['created_at'] = Functions::currentUTCTime();
            $affiliateData['updated_at'] = Functions::currentUTCTime();

            // Con sesion y con el email de su cuenta: el afiliado queda unido a
            // este usuario (su panel ya no depende del email).
            if (is_user_logged_in() && AffiliateUser::sameEmail($email, wp_get_current_user()->user_email)) {
                $affiliateData['wp_customer_id'] = get_current_user_id();
            }
            //            TODO: Get the program id from affiliate settings

            Affiliate::query()->create($affiliateData);
            $affiliateId = Affiliate::query()->lastInsertedId();

            $affiliate = Affiliate::query()->findOrFail($affiliateId);

            $member = Member::query()->find($memberId);

            Affiliate::autoApprove($affiliate->id);

            Database::commit();

            $send_affiliate_registered_email = apply_filters('wpaff_is_affiliate_registered_email_enabled', Settings::get('email_settings.admin_emails.affiliate_registered'));

            if ($send_affiliate_registered_email) {
                do_action('wpaff_send_affiliate_registered_email', [
                    'first_name' => $member->first_name,
                    'last_name' => $member->last_name,
                    'email' => $member->email,
                ]);
            }

            return Response::success([
                'message' => 'Affiliate Created Successfully',
                'affiliate' => [
                    'id' => $affiliateId
                ]
            ]);
        } catch (\Exception $exception) {
            Database::rollBack();
            PluginHelper::logError('Error Occurred While Processing', [__CLASS__, __FUNCTION__], $exception);
            return Response::error(PluginHelper::serverErrorMessage());
        }
    }

    /**
     * Nonce del formulario de registro (la accion es fija, no la que llega en
     * la peticion). Tambien lo usa el registro por programa de Pro.
     */
    public static function verifyNonce(Request $request)
    {
        // Solo con sesion iniciada. Para visitantes el nonce es el mismo para
        // todos y no protege nada, y LiteSpeed sirve la pagina de registro
        // cacheada dias: un nonce caducado rechazaria registros legitimos.
        if (!is_user_logged_in()) {
            return;
        }

        $nonce = $request->get('_wp_nonce');

        if (!is_string($nonce) || $nonce === '' || !WordpressHelper::verifyNonce('affiliate_registration_nonce', $nonce)) {
            Response::error(['message' => __('La página ha caducado. Recárgala e inténtalo de nuevo.', 'wp-affiliate')], 403);
        }
    }
}
