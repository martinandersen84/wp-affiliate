<?php

namespace WPAffiliate\App\Admin;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Helpers\WordpressHelper;
use WPAffiliate\App\Services\AffiliateUser;
use WPAffiliate\App\Services\Database;
use WPAffiliate\App\Services\ReferralCodes;
use WPAffiliate\App\Services\Settings;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\CommissionTier;
use WPAffiliate\Core\Models\CustomerDiscount;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Program;

/**
 * Alta manual y aprobacion de afiliados desde el panel de administracion.
 *
 * El afiliado dado de alta a mano nace aprobado. Un afiliado aprobado tiene
 * siempre programa, codigo y cupon.
 */
class Affiliates
{
    /**
     * @return array{0: bool, 1: int, 2: string} [ok, id del afiliado, mensaje]
     */
    public static function create(array $data)
    {
        $firstName = trim((string)$data['first_name']);
        $lastName  = trim((string)$data['last_name']);
        $email     = sanitize_email((string)$data['email']);
        $phone     = trim((string)$data['phone_number']);
        $country   = strtoupper(trim((string)$data['country']));
        $code      = ReferralCodes::normalize($data['referral_code']);

        if ($firstName === '') {
            return [false, 0, __('Escribe el nombre del afiliado.', 'wp-affiliate')];
        }

        if (!is_email($email)) {
            return [false, 0, __('Escribe un email válido.', 'wp-affiliate')];
        }

        $member = Member::query()->where('email = %s', [$email])->where('type = %s', ['affiliate'])->first();

        if ($member) {
            return [false, 0, __('Ya hay un afiliado con ese email.', 'wp-affiliate')];
        }

        $user = get_user_by('email', $email);

        // El usuario puede ser afiliado con otro email.
        $existing = $user ? Affiliate::query()->where('wp_customer_id = %d', [(int)$user->ID])->first() : null;

        if ($existing) {
            return [false, 0, sprintf(__('El usuario con ese email ya es el afiliado #%d.', 'wp-affiliate'), $existing->id)];
        }

        $program = Program::query()->find((int)$data['program_id']);

        if (!$program) {
            return [false, 0, __('Elige un programa.', 'wp-affiliate')];
        }

        if ($code === '') {
            $code = strtolower(WordpressHelper::generateRandomString(12));
        }

        $valid = ReferralCodes::validate($code, 0);

        if ($valid !== true) {
            return [false, 0, $valid];
        }

        Database::beginTransaction();

        try {
            $now = Functions::currentUTCTime();

            Member::query()->create([
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'email'      => $email,
                'type'       => 'affiliate',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $memberId = (int)Member::query()->lastInsertedId();

            if (!$memberId) {
                throw new \Exception('No se ha podido guardar el miembro');
            }

            Affiliate::query()->create([
                'member_id'        => $memberId,
                'program_id'       => (int)$program->id,
                'status'           => 'approved',
                'referral_code'    => $code,
                'phone_number'     => $phone,
                'shipping_address' => $country ? wp_json_encode(['country' => $country]) : null,
                // Explicita: el valor por defecto usa la hora de la base de datos, no UTC.
                'date_registered'  => $now,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            $affiliate = Affiliate::query()->findOrFail((int)Affiliate::query()->lastInsertedId());

            Affiliate::createCoupon($affiliate, $program);

            // Sin cupon el codigo no descuenta ni atribuye ventas.
            if (!ReferralCodes::primaryCoupon($affiliate->id)) {
                throw new \Exception('No se ha podido crear el cupon');
            }

            Database::commit();
        } catch (\Throwable $exception) {
            Database::rollBack();
            PluginHelper::logError('Error en el alta manual de afiliado', [__CLASS__, __FUNCTION__], $exception);

            return [false, 0, __('No se ha podido crear el afiliado. No se ha guardado nada; el detalle está en el registro de errores.', 'wp-affiliate')];
        }

        $message = [sprintf(__('Afiliado creado con el código %s.', 'wp-affiliate'), $code)];

        // Fuera de la transaccion: el afiliado ya vale aunque falle la cuenta.
        $message[] = $user
            ? self::linkUser($user)
            : (!empty($data['create_user']) ? self::createUser($email, $firstName, $lastName, $affiliate->id) : '');

        if (!empty($data['send_email'])) {
            self::sendApprovedEmail($affiliate, $firstName, $lastName, $email);
        }

        return [true, (int)$affiliate->id, implode(' ', array_filter($message))];
    }

    /**
     * Aprueba una solicitud pendiente o rechazada.
     *
     * @return array{0: bool, 1: string}
     */
    public static function approve($affiliateId, $programId)
    {
        $affiliate = Affiliate::query()->find((int)$affiliateId);
        $member = $affiliate ? Member::query()->find((int)$affiliate->member_id) : null;

        if (!$affiliate || !$member) {
            return [false, __('Afiliado no encontrado', 'wp-affiliate')];
        }

        if ($affiliate->status === 'approved') {
            return [false, __('Ese afiliado ya estaba aprobado.', 'wp-affiliate')];
        }

        $program = Program::query()->find((int)$programId);

        if (!$program) {
            return [false, __('Elige un programa.', 'wp-affiliate')];
        }

        // Un rechazado puede conservar su codigo; se respeta si sigue libre.
        $code = ReferralCodes::normalize($affiliate->referral_code);

        if ($code === '' || ReferralCodes::validate($code, $affiliate->id) !== true) {
            $code = strtolower(WordpressHelper::generateRandomString(12));
        }

        Database::beginTransaction();

        try {
            Affiliate::query()->update([
                'status'        => 'approved',
                'program_id'    => (int)$program->id,
                'referral_code' => $code,
                'updated_at'    => Functions::currentUTCTime(),
            ], ['id' => (int)$affiliate->id]);

            $affiliate = Affiliate::query()->findOrFail((int)$affiliate->id);

            if (!ReferralCodes::primaryCoupon($affiliate->id)) {
                Affiliate::createCoupon($affiliate, $program);
            }

            if (!ReferralCodes::primaryCoupon($affiliate->id)) {
                throw new \Exception('No se ha podido crear el cupon');
            }

            Database::commit();
        } catch (\Throwable $exception) {
            Database::rollBack();
            PluginHelper::logError('Error al aprobar un afiliado', [__CLASS__, __FUNCTION__], $exception);

            return [false, __('No se ha podido aprobar el afiliado. No se ha cambiado nada; el detalle está en el registro de errores.', 'wp-affiliate')];
        }

        $message = [sprintf(__('Afiliado aprobado con el código %s.', 'wp-affiliate'), $code)];

        if (Settings::get('email_settings.affiliate_emails.affiliate_approved')) {
            self::sendApprovedEmail($affiliate, $member->first_name, $member->last_name, $member->email);
            $message[] = __('Se le ha avisado por email.', 'wp-affiliate');
        }

        return [true, implode(' ', $message)];
    }

    /**
     * Pasa un afiliado aprobado a otro programa. Conserva su codigo; su cupon
     * toma el descuento del programa nuevo.
     *
     * @return array{0: bool, 1: string}
     */
    public static function changeProgram($affiliateId, $programId)
    {
        $affiliate = Affiliate::query()->find((int)$affiliateId);

        if (!$affiliate || $affiliate->status !== 'approved') {
            return [false, __('Afiliado no encontrado', 'wp-affiliate')];
        }

        $program = Program::query()->find((int)$programId);

        if (!$program) {
            return [false, __('Elige un programa.', 'wp-affiliate')];
        }

        if ((int)$affiliate->program_id === (int)$program->id) {
            return [false, __('El afiliado ya está en ese programa.', 'wp-affiliate')];
        }

        Database::beginTransaction();

        try {
            Affiliate::query()->update([
                'program_id' => (int)$program->id,
                'updated_at' => Functions::currentUTCTime(),
            ], ['id' => (int)$affiliate->id]);

            if (ReferralCodes::primaryCoupon($affiliate->id)) {
                $discount = CustomerDiscount::query()->where('program_id = %d', [(int)$program->id])->first();

                if (!$discount || Affiliate::updateCoupon($affiliate, $program, $discount) === false) {
                    throw new \Exception('No se ha podido actualizar el cupon');
                }
            } else {
                Affiliate::createCoupon($affiliate, $program);
            }

            Database::commit();
        } catch (\Throwable $exception) {
            Database::rollBack();
            PluginHelper::logError('Error al cambiar de programa', [__CLASS__, __FUNCTION__], $exception);

            return [false, __('No se ha podido cambiar el programa. No se ha cambiado nada; el detalle está en el registro de errores.', 'wp-affiliate')];
        }

        return [true, sprintf(__('Ahora está en «%s» y su cupón tiene el descuento de ese programa.', 'wp-affiliate'), $program->title)];
    }

    /**
     * Rechaza una solicitud pendiente.
     *
     * @return array{0: bool, 1: string}
     */
    public static function reject($affiliateId)
    {
        $affiliate = Affiliate::query()->find((int)$affiliateId);
        $member = $affiliate ? Member::query()->find((int)$affiliate->member_id) : null;

        if (!$affiliate || !$member) {
            return [false, __('Afiliado no encontrado', 'wp-affiliate')];
        }

        if ($affiliate->status !== 'pending') {
            return [false, __('Solo se pueden rechazar solicitudes pendientes.', 'wp-affiliate')];
        }

        Affiliate::query()->update([
            'status'     => 'rejected',
            'updated_at' => Functions::currentUTCTime(),
        ], ['id' => (int)$affiliate->id]);

        $message = [__('Solicitud rechazada.', 'wp-affiliate')];

        if (Settings::get('email_settings.affiliate_emails.affiliate_rejected')) {
            do_action('wpaff_send_affiliate_rejected_email', [
                'first_name'    => $member->first_name,
                'last_name'     => $member->last_name,
                'email'         => $member->email,
                'referral_code' => (string)$affiliate->referral_code,
                'referral_link' => $affiliate->referral_code ? Affiliate::getReferralCodeURL($affiliate) : '',
            ]);
            $message[] = __('Se le ha avisado por email.', 'wp-affiliate');
        }

        return [true, implode(' ', $message)];
    }

    /**
     * Misma regla que el panel (ver AffiliateUser): el email solo identifica a
     * la cuenta si es con el que se creo.
     */
    private static function linkUser($user)
    {
        return AffiliateUser::affiliateForUser($user->ID)
            ? __('Ya tenía cuenta en la tienda y ha quedado vinculada.', 'wp-affiliate')
            : __('Atención: hay una cuenta con ese email, pero se creó con otro y no se ha vinculado. Comprueba que es la misma persona.', 'wp-affiliate');
    }

    /**
     * Crea la cuenta de cliente. Al registrarse el usuario, AffiliateUser lo
     * vincula con el afiliado que tiene su email.
     */
    private static function createUser($email, $firstName, $lastName, $affiliateId)
    {
        // Con contraseña generada, el email de WooCommerce lleva el enlace para
        // elegir una. Sin este ajuste, una contraseña vacia es un error.
        $generate = function () {
            return 'yes';
        };

        add_filter('pre_option_woocommerce_registration_generate_password', $generate);

        $userId = wc_create_new_customer(
            $email,
            wc_create_new_customer_username($email, ['first_name' => $firstName, 'last_name' => $lastName]),
            '',
            ['first_name' => $firstName, 'last_name' => $lastName]
        );

        remove_filter('pre_option_woocommerce_registration_generate_password', $generate);

        if (is_wp_error($userId)) {
            return sprintf(__('No se ha podido crear su cuenta en la tienda: %s', 'wp-affiliate'), wp_strip_all_tags($userId->get_error_message()));
        }

        $affiliate = Affiliate::query()->find($affiliateId);

        return $affiliate && (int)$affiliate->wp_customer_id === (int)$userId
            ? __('También se ha creado su cuenta en la tienda.', 'wp-affiliate')
            : __('Se ha creado su cuenta en la tienda, pero no ha quedado vinculada.', 'wp-affiliate');
    }

    private static function sendApprovedEmail($affiliate, $firstName, $lastName, $email)
    {
        $tier = CommissionTier::query()->where('program_id = %d', [(int)$affiliate->program_id])->first();
        $commission = $tier ? CommissionTier::getCommissionTierInfo($tier) : [];

        do_action('wpaff_send_affiliate_approved_email', [
            'first_name'       => $firstName,
            'last_name'        => $lastName,
            'email'            => $email,
            'referral_code'    => $affiliate->referral_code,
            'referral_link'    => Affiliate::getReferralCodeURL($affiliate),
            'commission_type'  => $commission['type_formatted'] ?? '',
            'commission_value' => $commission['commission_value'] ?? '',
        ]);
    }
}
