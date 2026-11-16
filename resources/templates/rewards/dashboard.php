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
 * @var array  $views
 * @var string $view
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $perPage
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

        <?php if ($code) : ?>
            <div class="rewards-panel__field">
                <label for="rewards-code"><?php esc_html_e('Tu código', 'wp-affiliate'); ?></label>
                <div class="rewards-panel__copy">
                    <input type="text" id="rewards-code" class="input-text rewards-panel__code" value="<?php echo esc_attr(strtoupper($code)); ?>" readonly>
                    <button type="button" class="button" data-rewards-copy="rewards-code"><?php esc_html_e('Copiar', 'wp-affiliate'); ?></button>
                </div>
            </div>
        <?php endif; ?>

        <div class="rewards-panel__field">
            <label for="rewards-link"><?php esc_html_e('Tu enlace', 'wp-affiliate'); ?></label>
            <div class="rewards-panel__copy">
                <input type="text" id="rewards-link" class="input-text" value="<?php echo esc_attr($referralLink); ?>" readonly>
                <button type="button" class="button" data-rewards-copy="rewards-link"><?php esc_html_e('Copiar', 'wp-affiliate'); ?></button>
            </div>
        </div>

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
        <?php Rewards::template('view-' . $view . '.php', compact('affiliate', 'member', 'label', 'rows', 'total', 'page', 'perPage', 'view')); ?>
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
