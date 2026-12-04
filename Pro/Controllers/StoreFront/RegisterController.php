<?php

namespace WPAffiliate\Pro\Controllers\StoreFront;

defined("ABSPATH") or exit;

use Cartrabbit\Request\Request;
use Cartrabbit\Request\Response;
use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Services\AffiliateUser;
use WPAffiliate\App\Services\Database;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Controllers\StoreFront\RegisterController as CoreRegisterController;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Program;
use WPAffiliate\Pro\Models\Program as ProgramPro;
use WPAffiliate\Pro\ValidationRequest\Affiliate\AffiliateRegisterRequestForSpecificProgram;

class RegisterController
{
    public static function newRegistrationForSpecificProgram(Request $request)
    {
        CoreRegisterController::verifyNonce($request);

        // Solo programas abiertos a registro: activos y con formulario de
        // registro propio. Antes valia cualquier program_id que mandara el
        // visitante, y en uno con aprobacion automatica quedaba aprobado.
        $program = static::openProgram($request->get('program_id'));

        if (empty($program)) {
            Response::error([
                'message' => __('Unable to Proceed Now. Linked Program Not Found', 'wp-affiliate')
            ], 404);
        }

        if (apply_filters('wpaff_enable_spam_verification_services', true)) {
            PluginHelper::verifyGoogleRecaptcha($request);
        }

        $request->validate(new AffiliateRegisterRequestForSpecificProgram());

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
                Response::error(['message' => __('Unable to Create Member Affiliate', 'wp-affiliate')]);
            }

            $editor_fields = ProgramPro::getCustomFieldsData($program->custom_affiliate_fields);


            $fields = array_filter($editor_fields['fields'], function ($field) {
                return !$field['is_default'];
            });

            $affiliateData = [];

            $memberId = Member::query()->lastInsertedId();

            $affiliateData['status'] = $program->auto_approve ? 'approved' : 'pending';

            $affiliateData['member_id'] = $memberId;
            $affiliateData['program_id'] = $program->id;

            $affiliateData['created_at'] = Functions::currentUTCTime();
            $affiliateData['updated_at'] = Functions::currentUTCTime();

            // Con sesion y con el email de su cuenta: el afiliado queda unido a
            // este usuario (su panel ya no depende del email).
            if (is_user_logged_in() && AffiliateUser::sameEmail($email, wp_get_current_user()->user_email)) {
                $affiliateData['wp_customer_id'] = get_current_user_id();
            }

            $affiliate_program_specific_fields = [];

            foreach ($fields as $field) {
                $name = $field['field_name'];
                $value = $request->get($name, '');
                $affiliate_program_specific_fields[] = [
                    'value' => $value,
                    'label' => $field['label'],
                    'type' => $field['type']
                ];
            }

            if (!empty($affiliate_program_specific_fields)) {
                $affiliateData['meta_data'] = wp_json_encode($affiliate_program_specific_fields);
            }

            Affiliate::query()->create($affiliateData);
            $affiliateId = Affiliate::query()->lastInsertedId();


            $affiliate = Affiliate::query()->findOrFail($affiliateId);

            $member = Member::query()->find($memberId);

            Affiliate::autoApprove($affiliate->id);

            //refreshing here.
            $affiliate = Affiliate::query()->findOrFail($affiliateId);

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
                ],
                'confirmation_html' => ProgramPro::getConfirmationHTML($program, $affiliate)
            ]);
        } catch (\Exception | \Error $exception) {
            Database::rollBack();
            PluginHelper::logError('Error Occurred While Processing', [__CLASS__, __FUNCTION__], $exception);
            return Response::error(PluginHelper::serverErrorMessage());
        }
    }

    /**
     * Programa abierto a registro (el que muestra el shortcode
     * [wpaff_registration_with_custom_fields]), o null.
     */
    private static function openProgram($programId)
    {
        $programId = is_scalar($programId) ? (int)$programId : 0;

        if ($programId <= 0) {
            return null;
        }

        $program = Program::query()->find($programId);

        if (
            empty($program)
            || $program->status !== 'active'
            || !empty($program->deleted_at)
            || !empty($program->is_archived)
            || empty($program->custom_field_shortcode)
            || empty(ProgramPro::getCustomFieldsData($program->custom_affiliate_fields))
        ) {
            return null;
        }

        return $program;
    }
}
