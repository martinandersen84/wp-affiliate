<?php
/**
 * Panel «Recompensas» en Mi cuenta.
 *
 * Se puede sobrescribir copiando este archivo a {tema}/wp-affiliate/rewards/dashboard.php
 *
 * @var object $affiliate
 * @var object $member
 * @var string $label
 * @var array  $summary       Importes por divisa (la de la tienda primero).
 * @var array  $coupons
 * @var array  $terms         program, earn, discount
 * @var string $referralLink
 * @var bool   $canCustomize  El afiliado puede elegir su propio codigo.
 * @var int    $codeCooldown  Horas que faltan para poder cambiarlo otra vez.
 * @var bool   $openCustomize Abrir el formulario (tras un error).
 * @var array  $views
 * @var string $view
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $perPage
 * @var array  $payable       Saldo a cobrar por divisa (solo > 0).
 * @var int    $requestedAt   Fecha de la solicitud de pago abierta (0 si no hay).
 * @var array|null $wallet    amount y currency si se puede pasar el saldo al wallet.
 * @var bool   $editEmail     Abrir el formulario del email de PayPal.
 */

use WPAffiliate\App\Front\Rewards;
use WPAffiliate\App\Helpers\Functions;

defined('ABSPATH') or exit;

$currencies = array_keys($summary);
$main = $currencies[0];
$mainValues = $summary[$main];
$others = array_slice($summary, 1, null, true);
$code = !empty($coupons) ? reset($coupons)->coupon : '';
?>
<div class="rewards-panel">

    <section class="rewards-panel__hero">
        <div class="rewards-panel__balance">
            <span class="rewards-panel__label"><?php esc_html_e('Saldo disponible', 'wp-affiliate'); ?></span>
            <strong class="rewards-panel__amount"><?php echo esc_html(Functions::formatMoney($mainValues['balance'], $main)); ?></strong>
            <?php foreach ($others as $currency => $values) : ?>
                <?php if (abs($values['balance']) >= 0.005) : ?>
                    <span class="rewards-panel__muted">+ <?php echo esc_html(Functions::formatMoney($values['balance'], $currency)); ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!empty($payable) && $view !== 'details') : ?>
                <a class="rewards-panel__link" href="<?php echo esc_url(Rewards::url(['view' => 'details'])); ?>">
                    <?php echo empty($requestedAt) ? esc_html__('Cobrar', 'wp-affiliate') : esc_html__('Pago solicitado', 'wp-affiliate'); ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="rewards-panel__stats">
            <div class="rewards-panel__stat">
                <span class="rewards-panel__label"><?php esc_html_e('Pendiente', 'wp-affiliate'); ?></span>
                <strong><?php echo esc_html(Functions::formatMoney($mainValues['pending'], $main)); ?></strong>
            </div>
            <div class="rewards-panel__stat">
                <span class="rewards-panel__label"><?php esc_html_e('Ganado', 'wp-affiliate'); ?></span>
                <strong><?php echo esc_html(Functions::formatMoney($mainValues['earned'], $main)); ?></strong>
            </div>
            <div class="rewards-panel__stat">
                <span class="rewards-panel__label"><?php esc_html_e('Cobrado', 'wp-affiliate'); ?></span>
                <strong><?php echo esc_html(Functions::formatMoney($mainValues['paid'], $main)); ?></strong>
            </div>
        </div>
    </section>

    <section class="rewards-panel__card rewards-panel__share">
        <h3 class="rewards-panel__title"><?php esc_html_e('Comparte y gana', 'wp-affiliate'); ?></h3>

        <?php if ($terms['description']) : ?>
            <p class="rewards-panel__terms"><?php echo esc_html($terms['description']); ?></p>
        <?php elseif ($terms['discount'] || $terms['earn']) : ?>
            <p class="rewards-panel__terms">
                <?php if ($terms['discount']) : ?>
                    <span><?php echo esc_html(sprintf(__('Quien compre con tu código o tu enlace tiene %s.', 'wp-affiliate'), $terms['discount'])); ?></span>
                <?php endif; ?>
                <?php if ($terms['earn']) : ?>
                    <span><?php echo esc_html(sprintf(__('Tú ganas %s.', 'wp-affiliate'), $terms['earn'])); ?></span>
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <?php if (\WPAffiliate\App\Services\CouponRules::enabled()) : ?>
            <p class="rewards-panel__muted rewards-panel__exclusive"><?php esc_html_e('El código no se combina con otros cupones ni descuentos.', 'wp-affiliate'); ?></p>
        <?php endif; ?>

        <div class="rewards-panel__share-grid">
            <?php if ($code) : ?>
                <div class="rewards-panel__item">
                    <span class="rewards-panel__label" id="rewards-code-label"><?php esc_html_e('Tu código', 'wp-affiliate'); ?></span>
                    <div class="rewards-panel__value">
                        <span class="rewards-panel__chip rewards-panel__chip--code" id="rewards-code" aria-labelledby="rewards-code-label"><?php echo esc_html(strtoupper($code)); ?></span>
                        <?php Rewards::copyButton('rewards-code', __('Copiar código', 'wp-affiliate')); ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="rewards-panel__item">
                <span class="rewards-panel__label" id="rewards-link-label"><?php esc_html_e('Tu enlace', 'wp-affiliate'); ?></span>
                <div class="rewards-panel__value">
                    <span class="rewards-panel__chip rewards-panel__chip--link" id="rewards-link" aria-labelledby="rewards-link-label"><?php echo esc_html($referralLink); ?></span>
                    <?php Rewards::copyButton('rewards-link', __('Copiar enlace', 'wp-affiliate')); ?>
                </div>
            </div>
        </div>

        <?php if ($code && $canCustomize) : ?>
            <details class="rewards-panel__customize"<?php echo $openCustomize ? ' open' : ''; ?>>
                <summary>
                    <?php echo Rewards::icon('edit'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG interno ?>
                    <span><?php esc_html_e('Personalizar mi código', 'wp-affiliate'); ?></span>
                </summary>

                <?php if ($codeCooldown > 0) : ?>
                    <p class="rewards-panel__muted">
                        <?php echo esc_html(sprintf(_n('Acabas de cambiarlo. Podrás volver a hacerlo dentro de %d hora.', 'Acabas de cambiarlo. Podrás volver a hacerlo dentro de %d horas.', $codeCooldown, 'wp-affiliate'), $codeCooldown)); ?>
                    </p>
                <?php else : ?>
                    <form method="post" class="rewards-panel__code-form" action="<?php echo esc_url(Rewards::url(['view' => $view])); ?>"
                          data-rewards-confirm="<?php echo esc_attr(sprintf(__('Tu código %s y tu enlace actual dejarán de funcionar. Quien lo tenga ya no obtendrá el descuento ni te generará comisión. ¿Cambiarlo?', 'wp-affiliate'), strtoupper($code))); ?>">
                        <p class="rewards-panel__warning">
                            <?php echo esc_html(sprintf(__('Al cambiarlo, %s y tu enlace actual dejarán de funcionar: quien los tenga ya no obtendrá el descuento ni te generará comisión.', 'wp-affiliate'), strtoupper($code))); ?>
                        </p>
                        <label for="rewards-new-code" class="screen-reader-text"><?php esc_html_e('Nuevo código', 'wp-affiliate'); ?></label>
                        <div class="rewards-panel__code-row">
                            <input type="text" id="rewards-new-code" name="new_code" class="input-text rewards-panel__code-input"
                                   value="<?php echo esc_attr(strtoupper($code)); ?>"
                                   minlength="<?php echo esc_attr(\WPAffiliate\App\Services\ReferralCodes::MIN_LENGTH); ?>"
                                   maxlength="<?php echo esc_attr(\WPAffiliate\App\Services\ReferralCodes::MAX_LENGTH); ?>"
                                   pattern="[A-Za-z0-9][A-Za-z0-9\-]*[A-Za-z0-9]"
                                   autocomplete="off" autocapitalize="characters" spellcheck="false" required>
                            <?php wp_nonce_field('wpaff_rewards_code'); ?>
                            <input type="hidden" name="wpaff_rewards_action" value="change_code">
                            <button type="submit" class="button"><?php esc_html_e('Guardar código', 'wp-affiliate'); ?></button>
                        </div>
                        <p class="rewards-panel__muted">
                            <?php
                            echo esc_html(sprintf(
                                __('Entre %1$d y %2$d caracteres: letras, números o guiones. Tu enlace cambiará con él.', 'wp-affiliate'),
                                \WPAffiliate\App\Services\ReferralCodes::MIN_LENGTH,
                                \WPAffiliate\App\Services\ReferralCodes::MAX_LENGTH
                            ));
                            ?>
                        </p>
                    </form>
                <?php endif; ?>
            </details>
        <?php endif; ?>

        <?php if (count($coupons) > 1) : ?>
            <p class="rewards-panel__muted">
                <?php esc_html_e('Otros códigos:', 'wp-affiliate'); ?>
                <?php echo esc_html(implode(', ', array_map(function ($c) { return strtoupper($c->coupon); }, array_slice($coupons, 1)))); ?>
            </p>
        <?php endif; ?>
    </section>

    <nav class="rewards-panel__tabs" aria-label="<?php echo esc_attr($label); ?>">
        <?php foreach ($views as $key => $title) : ?>
            <a href="<?php echo esc_url(Rewards::url(['view' => $key])); ?>"<?php echo $key === $view ? ' aria-current="page"' : ''; ?>><?php echo esc_html($title); ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="rewards-panel__view">
        <?php Rewards::template('view-' . $view . '.php', compact('affiliate', 'member', 'label', 'rows', 'total', 'page', 'perPage', 'view', 'payable', 'requestedAt', 'wallet', 'editEmail')); ?>
    </div>

    <?php if ($others) : ?>
        <p class="rewards-panel__muted rewards-panel__others">
            <?php
            $parts = [];
            foreach ($others as $currency => $values) {
                $parts[] = sprintf(
                    /* translators: 1: divisa, 2: ganado, 3: pendiente */
                    __('%1$s: %2$s ganados, %3$s pendientes', 'wp-affiliate'),
                    $currency,
                    Functions::formatMoney($values['earned'], $currency),
                    Functions::formatMoney($values['pending'], $currency)
                );
            }
            echo esc_html(__('Otras divisas', 'wp-affiliate') . ' — ' . implode(' · ', $parts));
            ?>
        </p>
    <?php endif; ?>
</div>
