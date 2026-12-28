<?php

/**
 * @var object $affiliate
 * @var array  $coupons
 * @var array  $commissions
 * @var float  $balance
 * @var array  $programs
 * @var int    $programId  Programa propuesto al aprobar.
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;
use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\Core\Models\Affiliate;

$address = Functions::jsonDecode($affiliate->shipping_address ?? '');
$countryCode = is_array($address) ? (string)($address['country'] ?? '') : '';
$country = WC()->countries->get_countries()[$countryCode] ?? $countryCode;
$socialLinks = Affiliate::socialLinksList($affiliate->social_links);

$name = trim($affiliate->first_name . ' ' . $affiliate->last_name) ?: $affiliate->email;
?>

<p>
    <a href="<?php echo esc_url(Helper::url('affiliates')); ?>">&larr; <?php esc_html_e('Volver a afiliados', 'wp-affiliate'); ?></a>
</p>

<div class="wpaff-columns">
    <div class="wpaff-column">
        <h2><?php echo esc_html($name); ?></h2>

        <?php if ($affiliate->status !== 'approved') : ?>
            <form method="post" class="wpaff-review">
                <?php wp_nonce_field('wpaff_affiliate_review'); ?>
                <input type="hidden" name="wpaff_action" value="review_affiliate">
                <input type="hidden" name="affiliate_id" value="<?php echo esc_attr($affiliate->id); ?>">

                <label for="review_program"><?php esc_html_e('Programa', 'wp-affiliate'); ?></label>
                <select name="program_id" id="review_program">
                    <?php foreach ($programs as $program) : ?>
                        <option value="<?php echo esc_attr($program->id); ?>" <?php selected($programId, (int)$program->id); ?>><?php echo esc_html($program->title); ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" name="decision" value="approve" class="button button-primary"><?php esc_html_e('Aprobar', 'wp-affiliate'); ?></button>
                <?php if ($affiliate->status === 'pending') : ?>
                    <button type="submit" name="decision" value="reject" class="button"><?php esc_html_e('Rechazar', 'wp-affiliate'); ?></button>
                <?php endif; ?>
            </form>
        <?php endif; ?>

        <table class="widefat striped">
            <tbody>
                <tr>
                    <th><?php esc_html_e('Email', 'wp-affiliate'); ?></th>
                    <td><?php echo esc_html($affiliate->email); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
                    <td><?php echo wp_kses_post(Helper::statusBadge($affiliate->status)); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Código de referido', 'wp-affiliate'); ?></th>
                    <td><code><?php echo esc_html($affiliate->referral_code ?: '—'); ?></code></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Enlace de referido', 'wp-affiliate'); ?></th>
                    <td>
                        <?php $link = $affiliate->referral_code ? Affiliate::getReferralCodeURL($affiliate) : ''; ?>
                        <?php if ($link) : ?>
                            <input type="text" class="large-text code" readonly value="<?php echo esc_attr($link); ?>"
                                   onfocus="this.select();">
                        <?php else : ?>
                            &mdash;
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Programa', 'wp-affiliate'); ?></th>
                    <td>
                        <?php if ($affiliate->status === 'approved') : ?>
                            <form method="post" class="wpaff-review wpaff-review--inline">
                                <?php wp_nonce_field('wpaff_change_program'); ?>
                                <input type="hidden" name="wpaff_action" value="change_program">
                                <input type="hidden" name="affiliate_id" value="<?php echo esc_attr($affiliate->id); ?>">
                                <select name="program_id" aria-label="<?php esc_attr_e('Programa', 'wp-affiliate'); ?>">
                                    <?php foreach ($programs as $program) : ?>
                                        <option value="<?php echo esc_attr($program->id); ?>" <?php selected((int)$affiliate->program_id, (int)$program->id); ?>><?php echo esc_html($program->title); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="button"><?php esc_html_e('Cambiar', 'wp-affiliate'); ?></button>
                            </form>
                            <p class="description"><?php esc_html_e('Conserva su código. Su cupón pasa a tener el descuento del programa nuevo.', 'wp-affiliate'); ?></p>
                        <?php else : ?>
                            <?php echo esc_html($affiliate->program_name ?: '—'); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Email de pago', 'wp-affiliate'); ?></th>
                    <td><?php echo esc_html($affiliate->payment_email ?: '—'); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Teléfono', 'wp-affiliate'); ?></th>
                    <td><?php echo esc_html($affiliate->phone_number ?: '—'); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('País', 'wp-affiliate'); ?></th>
                    <td><?php echo esc_html($country ?: '—'); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Redes y web', 'wp-affiliate'); ?></th>
                    <td>
                        <?php foreach ($socialLinks as $link) : ?>
                            <a href="<?php echo esc_url($link); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($link); ?></a><br>
                        <?php endforeach; ?>
                        <?php echo $socialLinks ? '' : '&mdash;'; ?>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Alta', 'wp-affiliate'); ?></th>
                    <td><?php echo esc_html(Helper::formatDate($affiliate->date_registered)); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Saldo pendiente', 'wp-affiliate'); ?></th>
                    <td><strong><?php echo esc_html(Helper::formatMoney($balance)); ?></strong></td>
                </tr>
            </tbody>
        </table>

        <h3><?php esc_html_e('Cupones', 'wp-affiliate'); ?></h3>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Cupón', 'wp-affiliate'); ?></th>
                    <th><?php esc_html_e('Descuento', 'wp-affiliate'); ?></th>
                    <th><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($coupons)) : ?>
                    <tr><td colspan="3"><?php esc_html_e('Sin cupones asignados.', 'wp-affiliate'); ?></td></tr>
                <?php else : ?>
                    <?php foreach ($coupons as $coupon) : ?>
                        <tr>
                            <td>
                                <a href="<?php echo esc_url(admin_url('post.php?post=' . $coupon->woo_coupon_id . '&action=edit')); ?>">
                                    <code><?php echo esc_html($coupon->coupon); ?></code>
                                </a>
                            </td>
                            <td>
                                <?php
                                echo esc_html(
                                    $coupon->discount_type === 'percent'
                                        ? $coupon->discount_value . ' %'
                                        : Helper::formatMoney($coupon->discount_value)
                                );
                                ?>
                            </td>
                            <td><?php echo wp_kses_post(Helper::statusBadge($coupon->status)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="wpaff-column">
        <h2><?php esc_html_e('Últimas comisiones', 'wp-affiliate'); ?></h2>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Pedido', 'wp-affiliate'); ?></th>
                    <th class="wpaff-num"><?php esc_html_e('Importe', 'wp-affiliate'); ?></th>
                    <th><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
                    <th><?php esc_html_e('Fecha', 'wp-affiliate'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($commissions)) : ?>
                    <tr><td colspan="4"><?php esc_html_e('Sin comisiones.', 'wp-affiliate'); ?></td></tr>
                <?php else : ?>
                    <?php foreach ($commissions as $row) : ?>
                        <tr>
                            <td>
                                <?php if (!empty($row->woo_order_id)) : ?>
                                    <a href="<?php echo esc_url(admin_url('post.php?post=' . $row->woo_order_id . '&action=edit')); ?>">
                                        #<?php echo esc_html($row->woo_order_id); ?>
                                    </a>
                                <?php else : ?>
                                    <span class="wpaff-muted"><?php esc_html_e('Manual', 'wp-affiliate'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="wpaff-num"><?php echo esc_html(Helper::formatMoney($row->commission_amount, $row->commission_currency)); ?></td>
                            <td><?php echo wp_kses_post(Helper::statusBadge($row->status)); ?></td>
                            <td><?php echo esc_html(Helper::formatDate($row->date_created)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <p>
            <a class="button" href="<?php echo esc_url(Helper::url('commissions', ['affiliate_id' => $affiliate->id])); ?>">
                <?php esc_html_e('Ver todas sus comisiones', 'wp-affiliate'); ?>
            </a>
        </p>
    </div>
</div>
