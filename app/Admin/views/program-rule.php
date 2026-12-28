<?php

/**
 * Una regla de comision dentro del formulario de programa.
 *
 * @var int|string $index
 * @var array      $rule       Ver Programs::emptyRule().
 * @var array      $affiliates
 * @var string     $symbol
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;
use WPAffiliate\App\Admin\Programs;

$name = 'rules[' . $index . ']';
?>

<fieldset class="wpaff-rule">
    <input type="hidden" name="<?php echo esc_attr($name); ?>[id]" value="<?php echo esc_attr($rule['id']); ?>">

    <div class="wpaff-rule__row">
        <label class="wpaff-rule__title">
            <?php esc_html_e('Nombre', 'wp-affiliate'); ?>
            <input type="text" name="<?php echo esc_attr($name); ?>[title]" value="<?php echo esc_attr($rule['title']); ?>">
        </label>
        <label>
            <?php esc_html_e('Comisión', 'wp-affiliate'); ?>
            <input type="text" inputmode="decimal" name="<?php echo esc_attr($name); ?>[value]" class="small-text" value="<?php echo esc_attr($rule['value']); ?>">
        </label>
        <select name="<?php echo esc_attr($name); ?>[type]" aria-label="<?php esc_attr_e('Tipo de comisión', 'wp-affiliate'); ?>">
            <option value="percentage" <?php selected($rule['type'], 'percentage'); ?>>%</option>
            <option value="fixed" <?php selected($rule['type'], 'fixed'); ?>><?php echo esc_html(sprintf(__('%s por línea del pedido', 'wp-affiliate'), $symbol)); ?></option>
        </select>
        <label>
            <input type="checkbox" name="<?php echo esc_attr($name); ?>[active]" value="1" <?php checked($rule['active']); ?>>
            <?php esc_html_e('Activa', 'wp-affiliate'); ?>
        </label>
        <button type="button" class="button-link wpaff-link-action wpaff-link-action--danger wpaff-rule__remove"><?php esc_html_e('Quitar', 'wp-affiliate'); ?></button>
    </div>

    <div class="wpaff-rule__row">
        <select name="<?php echo esc_attr($name); ?>[based_on]" class="wpaff-rule__scope" aria-label="<?php esc_attr_e('Productos a los que se aplica', 'wp-affiliate'); ?>">
            <?php foreach (Programs::ruleScopes() as $key => $label) : ?>
                <option value="<?php echo esc_attr($key); ?>" <?php selected($rule['based_on'], $key); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
        </select>
        <div class="wpaff-rule__list" data-scope="product">
            <?php Helper::productSelect($name . '[product_ids][]', $rule['product_ids']); ?>
        </div>
        <div class="wpaff-rule__list" data-scope="category">
            <?php Helper::categorySelect($name . '[category_ids][]', $rule['category_ids']); ?>
        </div>
    </div>

    <div class="wpaff-rule__row">
        <select name="<?php echo esc_attr($name); ?>[affiliates_type]" class="wpaff-rule__affiliates" aria-label="<?php esc_attr_e('Afiliados a los que se aplica', 'wp-affiliate'); ?>">
            <option value="all" <?php selected($rule['affiliates_type'], 'all'); ?>><?php esc_html_e('Todos los afiliados del programa', 'wp-affiliate'); ?></option>
            <option value="specific" <?php selected($rule['affiliates_type'], 'specific'); ?>><?php esc_html_e('Solo estos afiliados', 'wp-affiliate'); ?></option>
        </select>
        <div class="wpaff-rule__list" data-scope="specific">
            <select name="<?php echo esc_attr($name); ?>[affiliate_ids][]" class="wc-enhanced-select wpaff-list-select" multiple aria-label="<?php esc_attr_e('Afiliados', 'wp-affiliate'); ?>">
                <?php foreach ($affiliates as $affiliate) : ?>
                    <option value="<?php echo esc_attr($affiliate->id); ?>" <?php selected(in_array((int)$affiliate->id, $rule['affiliate_ids'], true)); ?>>
                        <?php echo esc_html(trim($affiliate->first_name . ' ' . $affiliate->last_name) ?: $affiliate->email); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <?php if ($rule['dates']) : ?>
        <p class="description"><?php echo esc_html($rule['dates']); ?></p>
    <?php endif; ?>
</fieldset>
