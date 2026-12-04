<?php

namespace WPAffiliate\App\Services;

use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\Member;

defined('ABSPATH') or exit;

/**
 * Vinculo entre el usuario de WordPress y su afiliado.
 *
 * WooCommerce deja cambiar el email de la cuenta sin verificarlo, asi que el
 * email por si solo no identifica al afiliado:
 *
 * - Si el afiliado ya tiene usuario (wp_customer_id), solo cuenta ese usuario.
 * - Si no lo tiene, se acepta la coincidencia por email solo cuando el usuario
 *   creo su cuenta con ese email (meta INITIAL_EMAIL_META) y sigue teniendolo.
 *   Al coincidir se fija wp_customer_id y desde entonces manda el usuario.
 */
class AffiliateUser
{
    /**
     * Email con el que se creo la cuenta de WordPress.
     */
    const INITIAL_EMAIL_META = '_wpaff_initial_email';

    public static function normalizeEmail($email)
    {
        return strtolower(trim((string)$email));
    }

    public static function sameEmail($a, $b)
    {
        $a = self::normalizeEmail($a);

        return $a !== '' && $a === self::normalizeEmail($b);
    }

    /**
     * user_register: guarda el email con el que se crea la cuenta y vincula al
     * afiliado que tenga ese email y aun no tenga usuario.
     */
    public static function userRegistered($userId)
    {
        $user = get_userdata((int)$userId);

        if (!$user) {
            return;
        }

        update_user_meta($user->ID, self::INITIAL_EMAIL_META, (string)$user->user_email);

        self::affiliateForUser($user->ID);
    }

    /**
     * Actualizacion a 0.5.0: los usuarios que ya existian toman como email
     * inicial el que tienen ahora.
     */
    public static function rememberExistingUsers()
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $wpdb->query($wpdb->prepare(
            "INSERT INTO {$wpdb->usermeta} (user_id, meta_key, meta_value)
             SELECT u.ID, %s, u.user_email FROM {$wpdb->users} u
             WHERE u.user_email <> ''
               AND NOT EXISTS (SELECT 1 FROM {$wpdb->usermeta} m WHERE m.user_id = u.ID AND m.meta_key = %s)",
            self::INITIAL_EMAIL_META,
            self::INITIAL_EMAIL_META
        ));
    }

    /**
     * Email con el que se creo la cuenta ('' si no se conoce). Se lee de la base
     * de datos porque la actualizacion lo escribe con SQL directo y la cache de
     * objetos podria no tenerlo todavia.
     */
    public static function initialEmail($userId)
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $value = $wpdb->get_var($wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = %s ORDER BY umeta_id ASC LIMIT 1",
            (int)$userId,
            self::INITIAL_EMAIL_META
        ));

        return self::normalizeEmail($value);
    }

    /**
     * Afiliado del usuario, o null.
     *
     * @param int         $userId
     * @param string|null $email Email con el que buscar si aun no esta vinculado
     *                           (por defecto, el actual de la cuenta).
     */
    public static function affiliateForUser($userId, $email = null)
    {
        $userId = (int)$userId;

        if ($userId <= 0) {
            return null;
        }

        $affiliate = Affiliate::query()->where('wp_customer_id = %d', [$userId])->first();

        if ($affiliate) {
            return $affiliate;
        }

        if ($email === null) {
            $user = get_userdata($userId);
            $email = $user ? $user->user_email : '';
        }

        $email = self::normalizeEmail($email);

        if ($email === '') {
            return null;
        }

        $member = Member::query()
            ->where('email = %s', [$email])
            ->where('type = %s', ['affiliate'])
            ->first();

        $affiliate = $member ? Affiliate::query()->where('member_id = %d', [(int)$member->id])->first() : null;

        // Afiliado de otro usuario, o cuenta creada con otro email: no.
        if (!$affiliate || !empty($affiliate->wp_customer_id) || self::initialEmail($userId) !== $email) {
            return null;
        }

        Affiliate::query()->update(['wp_customer_id' => $userId], ['id' => (int)$affiliate->id]);
        $affiliate->wp_customer_id = $userId;

        return $affiliate;
    }
}
