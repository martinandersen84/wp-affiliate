<?php

/**
 * Alta y edicion de un programa.
 *
 * @var int   $programId      0 si es nuevo.
 * @var array $values         Ver Programs::values().
 * @var array $affiliates     Para las reglas de afiliados concretos.
 * @var int   $affiliateCount Afiliados aprobados del programa.
 */

defined('ABSPATH') or exit;

use WPAffiliate\App\Admin\Helper;
use WPAffiliate\App\Admin\Programs;
use WPAffiliate\App\Front\Rewards;

$symbol = html_entity_decode(get_woocommerce_currency_symbol(get_option('woocommerce_currency')));
$isRules = $values['rate_type'] === 'rule_based';

$bonusRules = $isRules ? 0 : count(array_filter($values['rules'], function ($rule) {
    return $rule['active'];
}));

$types = Programs::commissionTypes();

if ($values['rate_type'] === 'tier_based') {
    $types['tier_based'] = __('Por tramos (se conserva como está; aquí no se edita)', 'wp-affiliate');
}
?>

<p><a href="<?php echo esc_url(Helper::url('programs')); ?>">&larr; <?php esc_html_e('Volver a programas', 'wp-affiliate'); ?></a></p>

<form method="post" class="wpaff-form" id="wpaff-program-form">
    <?php wp_nonce_field('wpaff_save_program'); ?>
    <input type="hidden" name="wpaff_action" value="save_program">
    <input type="hidden" name="program_id" value="<?php echo esc_attr($programId); ?>">

    <h2><?php esc_html_e('Programa', 'wp-affiliate'); ?></h2>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="program_title"><?php esc_html_e('Nombre', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" name="title" id="program_title" class="regular-text" value="<?php echo esc_attr($values['title']); ?>" required>
                <p class="description"><?php esc_html_e('Solo lo ves tú.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="program_description"><?php esc_html_e('Texto para el afiliado', 'wp-affiliate'); ?></label></th>
            <td>
                <textarea name="description" id="program_description" class="large-text" rows="4"><?php echo esc_textarea($values['description']); ?></textarea>
                <p class="description">
                    <?php
                    printf(
                        esc_html__('Aparece en «Comparte y gana» del panel %s de los afiliados de este programa y en el email de afiliado aprobado. No cambia solo: si modificas la comisión o el descuento, revísalo. Si lo dejas vacío, el panel muestra lo que gana el afiliado y el descuento de su código cuando se puede calcular.', 'wp-affiliate'),
                        '<strong>' . esc_html(Rewards::label()) . '</strong>'
                    );
                    ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Estado', 'wp-affiliate'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="active" value="1" <?php checked($values['active']); ?>>
                    <?php esc_html_e('Activo', 'wp-affiliate'); ?>
                </label>
                <p class="description"><?php esc_html_e('Inactivo, sus afiliados dejan de generar comisiones. Quien escriba su código sigue teniendo el descuento.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Vigencia', 'wp-affiliate'); ?></th>
            <td>
                <label><?php esc_html_e('Desde', 'wp-affiliate'); ?> <input type="datetime-local" name="start_date" value="<?php echo esc_attr($values['start_date']); ?>"></label>
                <label><?php esc_html_e('hasta', 'wp-affiliate'); ?> <input type="datetime-local" name="end_date" value="<?php echo esc_attr($values['end_date']); ?>"></label>
                <p class="description"><?php esc_html_e('Opcional. Fuera de estas fechas pasa lo mismo que con el programa inactivo.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Nuevos registros', 'wp-affiliate'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="auto_approve" value="1" <?php checked($values['auto_approve']); ?>>
                    <?php esc_html_e('Aprobar automáticamente', 'wp-affiliate'); ?>
                </label>
                <p class="description"><?php esc_html_e('Si no, cada registro queda pendiente hasta que lo apruebes en su ficha de Afiliados.', 'wp-affiliate'); ?></p>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Comisión del afiliado', 'wp-affiliate'); ?></h2>

    <?php if ($programId) : ?>
        <p class="description"><?php esc_html_e('Los cambios valen para las comisiones que se generen a partir de ahora; las que ya existen no se recalculan.', 'wp-affiliate'); ?></p>
    <?php endif; ?>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="rate_type"><?php esc_html_e('Tipo', 'wp-affiliate'); ?></label></th>
            <td>
                <select name="rate_type" id="rate_type">
                    <?php foreach ($types as $key => $label) : ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($values['rate_type'], $key); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($bonusRules) : ?>
                    <p class="description">
                        <?php echo esc_html(sprintf(_n('Este programa tiene además %d regla activa que se suma a esta comisión. Para verla, elige «Por reglas».', 'Este programa tiene además %d reglas activas que se suman a esta comisión. Para verlas, elige «Por reglas».', $bonusRules, 'wp-affiliate'), $bonusRules)); ?>
                    </p>
                <?php elseif ($isRules) : ?>
                    <p class="description" data-wpaff-show="percentage_per_sale fixed no_commission"><?php esc_html_e('Al guardar, las reglas de este programa se desactivan. No se borran.', 'wp-affiliate'); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <tr data-wpaff-show="percentage_per_sale fixed">
            <th scope="row"><label for="rate_value"><?php esc_html_e('Valor', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="text" inputmode="decimal" name="rate_value" id="rate_value" class="small-text" value="<?php echo esc_attr($values['rate_value']); ?>">
                <span data-wpaff-show="percentage_per_sale">%</span>
                <span data-wpaff-show="fixed"><?php echo esc_html($symbol); ?></span>
            </td>
        </tr>
        <tr data-wpaff-show="rule_based">
            <th scope="row"><?php esc_html_e('Reglas', 'wp-affiliate'); ?></th>
            <td>
                <p class="description"><?php esc_html_e('Si un producto cumple varias reglas, sus comisiones se suman.', 'wp-affiliate'); ?></p>

                <div id="wpaff-rules">
                    <?php
                    $rules = $isRules || $values['rules'] ? $values['rules'] : [Programs::emptyRule()];

                    foreach ($rules as $index => $rule) {
                        include __DIR__ . '/program-rule.php';
                    }
                    ?>
                </div>

                <button type="button" class="button" id="wpaff-add-rule"><?php esc_html_e('Añadir regla', 'wp-affiliate'); ?></button>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Descuento para el comprador', 'wp-affiliate'); ?></h2>

    <p class="description"><?php esc_html_e('En los productos sin descuento, el código se acepta igual si el afiliado cobra comisión por ellos.', 'wp-affiliate'); ?></p>

    <?php if ($affiliateCount) : ?>
        <p class="description">
            <?php echo esc_html(sprintf(_n('Si cambias algo de este apartado, al guardar se actualiza el cupón de su afiliado (%d) y se pierden los ajustes que le hayas hecho a mano en WooCommerce.', 'Si cambias algo de este apartado, al guardar se actualizan los cupones de sus %d afiliados y se pierden los ajustes que les hayas hecho a mano en WooCommerce.', $affiliateCount, 'wp-affiliate'), $affiliateCount)); ?>
        </p>
    <?php endif; ?>

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="discount_type"><?php esc_html_e('Tipo', 'wp-affiliate'); ?></label></th>
            <td>
                <select name="discount_type" id="discount_type">
                    <?php foreach (Programs::discountTypes() as $key => $label) : ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($values['discount_type'], $key); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr data-wpaff-show="percent fixed_cart fixed_product">
            <th scope="row"><label for="discount_value"><?php esc_html_e('Valor', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="number" min="1" step="1" name="discount_value" id="discount_value" class="small-text" value="<?php echo esc_attr($values['discount_value']); ?>">
                <span data-wpaff-show="percent">%</span>
                <span data-wpaff-show="fixed_cart fixed_product"><?php echo esc_html($symbol); ?></span>
            </td>
        </tr>
        <?php
        $lists = [
            'exclude_product_ids'  => [__('Productos sin descuento', 'wp-affiliate'), 'product'],
            'exclude_category_ids' => [__('Categorías sin descuento', 'wp-affiliate'), 'category'],
            'product_ids'          => [__('Solo en estos productos', 'wp-affiliate'), 'product'],
            'category_ids'         => [__('Solo en estas categorías', 'wp-affiliate'), 'category'],
        ];

        foreach ($lists as $key => [$label, $kind]) :
            ?>
            <tr data-wpaff-show="percent fixed_cart fixed_product">
                <th scope="row"><label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                <td>
                    <?php
                    if ($kind === 'product') {
                        Helper::productSelect($key . '[]', $values[$key], $key);
                    } else {
                        Helper::categorySelect($key . '[]', $values[$key], $key);
                    }
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr data-wpaff-show="percent fixed_cart fixed_product">
            <th scope="row"><label for="minimum_amount"><?php esc_html_e('Gasto mínimo', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="number" min="0" step="1" name="minimum_amount" id="minimum_amount" class="small-text" value="<?php echo esc_attr($values['minimum_amount']); ?>">
                <?php echo esc_html($symbol); ?>
            </td>
        </tr>
        <tr data-wpaff-show="percent fixed_cart fixed_product">
            <th scope="row"><label for="usage_limit_per_user"><?php esc_html_e('Usos por cliente', 'wp-affiliate'); ?></label></th>
            <td>
                <input type="number" min="0" step="1" name="usage_limit_per_user" id="usage_limit_per_user" class="small-text" value="<?php echo esc_attr($values['usage_limit_per_user']); ?>">
                <span class="description"><?php esc_html_e('Vacío: sin límite.', 'wp-affiliate'); ?></span>
            </td>
        </tr>
        <tr data-wpaff-show="percent fixed_cart fixed_product">
            <th scope="row"><?php esc_html_e('Opciones', 'wp-affiliate'); ?></th>
            <td>
                <label class="wpaff-checkbox-block">
                    <input type="checkbox" name="exclude_sale_items" value="1" <?php checked($values['exclude_sale_items']); ?>>
                    <?php esc_html_e('No aplicarlo a productos rebajados', 'wp-affiliate'); ?>
                </label>
                <label class="wpaff-checkbox-block">
                    <input type="checkbox" name="free_shipping" value="1" <?php checked($values['free_shipping']); ?>>
                    <?php esc_html_e('Permitir envío gratis con el código', 'wp-affiliate'); ?>
                </label>
            </td>
        </tr>
    </table>

    <?php submit_button($programId ? __('Guardar programa', 'wp-affiliate') : __('Crear programa', 'wp-affiliate')); ?>
</form>

<template id="wpaff-rule-template">
    <?php
    $index = '__INDEX__';
    $rule = Programs::emptyRule();
    include __DIR__ . '/program-rule.php';
    ?>
</template>
