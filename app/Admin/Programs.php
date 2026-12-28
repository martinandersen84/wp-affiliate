<?php

namespace WPAffiliate\App\Admin;

defined('ABSPATH') or exit;

use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Helpers\PluginHelper;
use WPAffiliate\App\Services\Database;
use WPAffiliate\Core\Controllers\Admin\General\BackgroundJobController;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\CommissionTier;
use WPAffiliate\Core\Models\CustomerDiscount;
use WPAffiliate\Core\Models\Program;
use WPAffiliate\Pro\Models\Rules;
use WPAffiliate\Pro\Models\RulesMeta;

/**
 * Alta y edicion de programas: comision del afiliado y descuento del comprador.
 *
 * - Una regla activa en un programa que no es «por reglas» se suma como
 *   bonificacion (OrderPlacedController::captureCommission). Por eso, al pasar
 *   un programa de reglas a otro tipo, sus reglas se desactivan.
 * - El descuento vive tambien en el cupon de cada afiliado: si cambia, se
 *   actualizan. Si no cambia, los cupones no se tocan.
 * - Lo que el formulario no muestra (tramos, fechas de las reglas, caducidad
 *   del cupon...) se conserva.
 */
class Programs
{
    /**
     * Con mas afiliados, los cupones se actualizan en segundo plano.
     */
    const SYNC_COUPONS_MAX = 50;

    public static function commissionTypes()
    {
        return [
            'percentage_per_sale' => __('Porcentaje de cada venta', 'wp-affiliate'),
            'fixed'               => __('Importe fijo por pedido', 'wp-affiliate'),
            'rule_based'          => __('Por reglas (según productos o categorías)', 'wp-affiliate'),
            'no_commission'       => __('Sin comisión', 'wp-affiliate'),
        ];
    }

    public static function discountTypes()
    {
        return [
            'percent'       => __('Porcentaje', 'wp-affiliate'),
            'fixed_cart'    => __('Importe fijo por pedido', 'wp-affiliate'),
            'fixed_product' => __('Importe fijo por producto', 'wp-affiliate'),
            'no_discount'   => __('Sin descuento', 'wp-affiliate'),
        ];
    }

    public static function ruleTypes()
    {
        $symbol = html_entity_decode(get_woocommerce_currency_symbol(get_option('woocommerce_currency')));

        return [
            'percentage'     => '%',
            'fixed_per_unit' => sprintf(__('%s por unidad', 'wp-affiliate'), $symbol),
            'fixed'          => sprintf(__('%s por línea del pedido', 'wp-affiliate'), $symbol),
        ];
    }

    public static function ruleScopes()
    {
        return [
            'all_products'         => __('Todos los productos', 'wp-affiliate'),
            'product_not_in_list'  => __('Todos excepto estos productos', 'wp-affiliate'),
            'product_in_list'      => __('Solo estos productos', 'wp-affiliate'),
            'category_not_in_list' => __('Todos excepto estas categorías', 'wp-affiliate'),
            'category_in_list'     => __('Solo estas categorías', 'wp-affiliate'),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Lectura                                                            */
    /* ------------------------------------------------------------------ */

    public static function emptyRule()
    {
        return [
            'id'              => 0,
            'title'           => '',
            'active'          => true,
            'type'            => 'percentage',
            'value'           => '',
            'based_on'        => 'all_products',
            'product_ids'     => [],
            'category_ids'    => [],
            'affiliates_type' => 'all',
            'affiliate_ids'   => [],
            'dates'           => '',
        ];
    }

    /**
     * Valores del formulario para un programa, o los de uno nuevo.
     */
    public static function values($program = null)
    {
        $values = [
            'title'                => '',
            'description'          => '',
            'active'               => true,
            'auto_approve'         => false,
            'start_date'           => '',
            'end_date'             => '',
            'rate_type'            => 'percentage_per_sale',
            'rate_value'           => '',
            'rules'                => [],
            'discount_type'        => 'percent',
            'discount_value'       => '',
            'product_ids'          => [],
            'exclude_product_ids'  => [],
            'category_ids'         => [],
            'exclude_category_ids' => [],
            'minimum_amount'       => '',
            'usage_limit_per_user' => '',
            'exclude_sale_items'   => false,
            'free_shipping'        => false,
        ];

        if (!$program) {
            return $values;
        }

        $values['title'] = (string)$program->title;
        $values['description'] = (string)$program->description;
        $values['active'] = $program->status === 'active';
        $values['auto_approve'] = !empty($program->auto_approve);
        $values['start_date'] = (string)Functions::utcToWPTime($program->start_date, 'Y-m-d\TH:i');
        $values['end_date'] = (string)Functions::utcToWPTime($program->end_date, 'Y-m-d\TH:i');

        $tier = self::tier($program->id);

        if ($tier) {
            $rate = Functions::jsonDecode($tier->rate_json);
            $values['rate_type'] = $tier->rate_type;
            $values['rate_value'] = is_array($rate) ? (string)($rate['value'] ?? '') : '';
        }

        $values['rules'] = array_map([__CLASS__, 'ruleValues'], self::rules($program->id));

        $discount = self::discount($program->id);

        if ($discount) {
            $values['discount_type'] = $discount->discount_type;
            $values['discount_value'] = $discount->coupon_amount ? (string)$discount->coupon_amount : '';

            foreach (['product_ids', 'exclude_product_ids', 'category_ids', 'exclude_category_ids'] as $key) {
                $values[$key] = self::ids(Functions::jsonDecode($discount->$key));
            }

            $values['minimum_amount'] = $discount->minimum_amount ? (string)$discount->minimum_amount : '';
            $values['usage_limit_per_user'] = $discount->usage_limit_enabled ? (string)$discount->usage_limit_per_user : '';
            $values['exclude_sale_items'] = !empty($discount->exclude_sale_items);
            $values['free_shipping'] = !empty($discount->free_shipping);
        }

        return $values;
    }

    private static function ruleValues($rule)
    {
        $data = Functions::jsonDecode($rule->commission_data);
        $data = is_array($data) ? $data : [];

        $affiliateIds = $rule->affiliates_type === 'specific'
            ? array_map(function ($meta) {
                return $meta->model_id;
            }, RulesMeta::query()->where("rule_id = %d AND type = 'affiliate'", [(int)$rule->id])->get())
            : [];

        $dates = $rule->start_date || $rule->end_date
            ? sprintf(
                __('Vigente del %1$s al %2$s.', 'wp-affiliate'),
                $rule->start_date ? Helper::formatDate($rule->start_date) : '—',
                $rule->end_date ? Helper::formatDate($rule->end_date) : '—'
            )
            : '';

        return array_merge(self::emptyRule(), [
            'id'              => (int)$rule->id,
            'title'           => (string)$rule->title,
            'active'          => $rule->status === Rules::ACTIVE,
            'type'            => isset(self::ruleTypes()[$data['type'] ?? '']) ? $data['type'] : 'percentage',
            'value'           => (string)($data['value'] ?? ''),
            'based_on'        => $data['based_on'] ?? 'all_products',
            'product_ids'     => self::ids($data['product_ids'] ?? []),
            'category_ids'    => self::ids($data['category_ids'] ?? []),
            'affiliates_type' => $rule->affiliates_type === 'specific' ? 'specific' : 'all',
            'affiliate_ids'   => self::ids($affiliateIds),
            'dates'           => $dates,
        ]);
    }

    private static function tier($programId)
    {
        return CommissionTier::query()->where('program_id = %d', [(int)$programId])->first() ?: null;
    }

    private static function discount($programId)
    {
        return CustomerDiscount::query()->where('program_id = %d', [(int)$programId])->first() ?: null;
    }

    private static function rules($programId)
    {
        return Rules::query()
            ->where('program_id = %d', [(int)$programId])
            ->where('deleted_at IS NULL')
            ->orderBy('id', 'ASC')
            ->get();
    }

    private static function ids($ids)
    {
        return array_values(array_unique(array_filter(array_map('intval', (array)$ids))));
    }

    /* ------------------------------------------------------------------ */
    /* Resumen para el listado                                            */
    /* ------------------------------------------------------------------ */

    public static function commissionLabel($program)
    {
        $values = self::values($program);

        if (in_array($values['rate_type'], ['percentage_per_sale', 'fixed'], true) && $values['rate_value'] === '') {
            return '—';
        }

        switch ($values['rate_type']) {
            case 'percentage_per_sale':
                return self::amount($values['rate_value'], true);
            case 'fixed':
                return sprintf(__('%s por pedido', 'wp-affiliate'), self::amount($values['rate_value'], false));
            case 'tier_based':
                return __('Por tramos', 'wp-affiliate');
            case 'no_commission':
                return __('Sin comisión', 'wp-affiliate');
        }

        $rules = array_filter($values['rules'], function ($rule) {
            return $rule['active'];
        });

        if (!$rules) {
            return __('Por reglas: ninguna activa', 'wp-affiliate');
        }

        return implode(' + ', array_map(function ($rule) {
            $count = strpos($rule['based_on'], 'product_') === 0 ? count($rule['product_ids']) : count($rule['category_ids']);
            $scopes = [
                'all_products'         => __('todos los productos', 'wp-affiliate'),
                'product_in_list'      => _n('%d producto', '%d productos', $count, 'wp-affiliate'),
                'product_not_in_list'  => _n('todo menos %d producto', 'todo menos %d productos', $count, 'wp-affiliate'),
                'category_in_list'     => _n('%d categoría', '%d categorías', $count, 'wp-affiliate'),
                'category_not_in_list' => _n('todo menos %d categoría', 'todo menos %d categorías', $count, 'wp-affiliate'),
            ];

            $details = [sprintf($scopes[$rule['based_on']] ?? $rule['based_on'], $count)];

            if ($rule['type'] === 'fixed_per_unit') {
                array_unshift($details, __('por unidad', 'wp-affiliate'));
            }

            if ($rule['affiliates_type'] === 'specific') {
                $affiliates = count($rule['affiliate_ids']);
                $details[] = sprintf(_n('solo %d afiliado', 'solo %d afiliados', $affiliates, 'wp-affiliate'), $affiliates);
            }

            return self::amount($rule['value'], $rule['type'] === 'percentage') . ' (' . implode(', ', $details) . ')';
        }, $rules));
    }

    public static function discountLabel($program)
    {
        $discount = self::discount($program->id);

        if (!$discount || $discount->discount_type === 'no_discount') {
            return __('Sin descuento', 'wp-affiliate');
        }

        return self::amount($discount->coupon_amount, $discount->discount_type === 'percent')
            . ($discount->discount_type === 'fixed_product' ? ' ' . __('por producto', 'wp-affiliate') : '');
    }

    private static function amount($value, $isPercent)
    {
        return $isPercent
            ? str_replace('.', wc_get_price_decimal_separator(), (string)(float)$value) . ' %'
            : Functions::formatMoney($value, get_option('woocommerce_currency'));
    }

    /* ------------------------------------------------------------------ */
    /* Formulario                                                         */
    /* ------------------------------------------------------------------ */

    /**
     * Lee el formulario enviado (con las barras que añade WordPress).
     */
    public static function valuesFromPost(array $post)
    {
        $post = wp_unslash($post);

        $text = function ($source, $key) {
            return isset($source[$key]) && is_scalar($source[$key]) ? trim(sanitize_text_field($source[$key])) : '';
        };
        $list = function ($source, $key) {
            return self::ids($source[$key] ?? []);
        };

        $values = [
            'title'         => $text($post, 'title'),
            'description'   => isset($post['description']) ? trim(sanitize_textarea_field($post['description'])) : '',
            'active'        => !empty($post['active']),
            'auto_approve'  => !empty($post['auto_approve']),
            'start_date'    => $text($post, 'start_date'),
            'end_date'      => $text($post, 'end_date'),
            'rate_type'     => $text($post, 'rate_type'),
            'rate_value'    => str_replace(',', '.', $text($post, 'rate_value')),
            'rules'         => [],
            'discount_type' => $text($post, 'discount_type'),
            'discount_value'       => str_replace(',', '.', $text($post, 'discount_value')),
            'product_ids'          => $list($post, 'product_ids'),
            'exclude_product_ids'  => $list($post, 'exclude_product_ids'),
            'category_ids'         => $list($post, 'category_ids'),
            'exclude_category_ids' => $list($post, 'exclude_category_ids'),
            'minimum_amount'       => str_replace(',', '.', $text($post, 'minimum_amount')),
            'usage_limit_per_user' => $text($post, 'usage_limit_per_user'),
            'exclude_sale_items'   => !empty($post['exclude_sale_items']),
            'free_shipping'        => !empty($post['free_shipping']),
        ];

        foreach ((array)($post['rules'] ?? []) as $rule) {
            if (!is_array($rule)) {
                continue;
            }

            $values['rules'][] = array_merge(self::emptyRule(), [
                'id'              => (int)($rule['id'] ?? 0),
                'title'           => $text($rule, 'title'),
                'active'          => !empty($rule['active']),
                'type'            => $text($rule, 'type'),
                'value'           => str_replace(',', '.', $text($rule, 'value')),
                'based_on'        => $text($rule, 'based_on'),
                'product_ids'     => $list($rule, 'product_ids'),
                'category_ids'    => $list($rule, 'category_ids'),
                'affiliates_type' => $text($rule, 'affiliates_type') === 'specific' ? 'specific' : 'all',
                'affiliate_ids'   => $list($rule, 'affiliate_ids'),
            ]);
        }

        return $values;
    }

    /**
     * @return string|true Mensaje de error, o true.
     */
    private static function validate(array $values, $currentType)
    {
        if ($values['title'] === '') {
            return __('El programa necesita un nombre.', 'wp-affiliate');
        }

        foreach (['start_date', 'end_date'] as $key) {
            if ($values[$key] !== '' && !\DateTime::createFromFormat('Y-m-d\TH:i', $values[$key])) {
                return __('Revisa las fechas de vigencia.', 'wp-affiliate');
            }
        }

        if ($values['start_date'] !== '' && $values['end_date'] !== '' && $values['end_date'] <= $values['start_date']) {
            return __('La fecha de fin tiene que ser posterior a la de inicio.', 'wp-affiliate');
        }

        $type = $values['rate_type'];

        // Los tramos no se editan aqui: solo se admiten si el programa ya los tiene.
        if (!isset(self::commissionTypes()[$type]) && !($type === 'tier_based' && $currentType === 'tier_based')) {
            return __('Elige el tipo de comisión.', 'wp-affiliate');
        }

        if (in_array($type, ['percentage_per_sale', 'fixed'], true) && !self::validAmount($values['rate_value'], $type === 'percentage_per_sale')) {
            return __('Revisa el valor de la comisión: tiene que ser mayor que 0 y, si es un porcentaje, como mucho 100.', 'wp-affiliate');
        }

        if ($type === 'rule_based') {
            $active = 0;

            foreach ($values['rules'] as $index => $rule) {
                $error = self::validateRule($rule);

                if ($error) {
                    return sprintf(__('Regla %1$d: %2$s', 'wp-affiliate'), $index + 1, $error);
                }

                $active += $rule['active'] ? 1 : 0;
            }

            if (!$active) {
                return __('Un programa por reglas necesita al menos una regla activa. Si no quieres que pague, elige «Sin comisión».', 'wp-affiliate');
            }
        }

        if (!isset(self::discountTypes()[$values['discount_type']])) {
            return __('Elige el descuento para el comprador.', 'wp-affiliate');
        }

        // La base de datos guarda el descuento y el gasto minimo sin decimales.
        if ($values['discount_type'] !== 'no_discount'
            && (!ctype_digit($values['discount_value']) || !self::validAmount($values['discount_value'], $values['discount_type'] === 'percent'))) {
            return __('El descuento tiene que ser un número entero mayor que 0 y, si es un porcentaje, como mucho 100.', 'wp-affiliate');
        }

        if ($values['minimum_amount'] !== '' && !ctype_digit($values['minimum_amount'])) {
            return __('El gasto mínimo tiene que ser un número entero.', 'wp-affiliate');
        }

        if ($values['usage_limit_per_user'] !== '' && !ctype_digit($values['usage_limit_per_user'])) {
            return __('El límite de usos por cliente tiene que ser un número entero.', 'wp-affiliate');
        }

        return true;
    }

    private static function validateRule(array $rule)
    {
        if ($rule['title'] === '') {
            return __('ponle un nombre.', 'wp-affiliate');
        }

        if (!isset(self::ruleTypes()[$rule['type']]) || !self::validAmount($rule['value'], $rule['type'] === 'percentage')) {
            return __('el valor tiene que ser mayor que 0 y, si es un porcentaje, como mucho 100.', 'wp-affiliate');
        }

        if (!isset(self::ruleScopes()[$rule['based_on']])) {
            return __('elige a qué productos se aplica.', 'wp-affiliate');
        }

        if (in_array($rule['based_on'], ['product_in_list', 'product_not_in_list'], true) && !$rule['product_ids']) {
            return __('añade al menos un producto.', 'wp-affiliate');
        }

        if (in_array($rule['based_on'], ['category_in_list', 'category_not_in_list'], true) && !$rule['category_ids']) {
            return __('añade al menos una categoría.', 'wp-affiliate');
        }

        if ($rule['affiliates_type'] === 'specific' && !$rule['affiliate_ids']) {
            return __('elige al menos un afiliado.', 'wp-affiliate');
        }

        return '';
    }

    private static function validAmount($value, $isPercent)
    {
        return is_numeric($value) && (float)$value > 0 && (!$isPercent || (float)$value <= 100);
    }

    /* ------------------------------------------------------------------ */
    /* Guardado                                                           */
    /* ------------------------------------------------------------------ */

    /**
     * @param int $programId 0 para crear uno nuevo.
     * @return array{0: bool, 1: int, 2: string} [ok, id, mensaje]
     */
    public static function save($programId, array $values)
    {
        $programId = (int)$programId;

        if ($programId && !Program::query()->find($programId)) {
            return [false, 0, __('No se ha encontrado el programa.', 'wp-affiliate')];
        }

        $tier = $programId ? self::tier($programId) : null;
        $valid = self::validate($values, $tier ? $tier->rate_type : '');

        if ($valid !== true) {
            return [false, $programId, $valid];
        }

        $isNew = !$programId;
        $now = Functions::currentUTCTime();

        Database::beginTransaction();

        try {
            $data = [
                'title'        => $values['title'],
                'description'  => $values['description'],
                'status'       => $values['active'] ? 'active' : 'draft',
                'auto_approve' => $values['auto_approve'] ? 1 : 0,
                'start_date'   => $values['start_date'] !== '' ? Functions::wpToUTCTime($values['start_date']) : null,
                'end_date'     => $values['end_date'] !== '' ? Functions::wpToUTCTime($values['end_date']) : null,
                'updated_at'   => $now,
            ];

            if ($isNew) {
                Program::query()->create($data + ['created_at' => $now]);
                $programId = (int)Program::query()->lastInsertedId();

                if (!$programId) {
                    throw new \Exception('No se ha podido guardar el programa');
                }
            } else {
                Program::query()->update($data, ['id' => $programId]);
            }

            self::saveCommission($programId, $tier, $values, $now);
            $discountChanged = self::saveDiscount($programId, $values, $now);

            Database::commit();
        } catch (\Throwable $exception) {
            Database::rollBack();
            PluginHelper::logError('Error al guardar un programa', [__CLASS__, __FUNCTION__], $exception);

            return [false, $isNew ? 0 : $programId, __('No se ha podido guardar el programa. No se ha cambiado nada; el detalle está en el registro de errores.', 'wp-affiliate')];
        }

        $message = $isNew ? __('Programa creado.', 'wp-affiliate') : __('Programa guardado.', 'wp-affiliate');

        if ($discountChanged && !$isNew) {
            $message .= ' ' . self::refreshCoupons($programId);
        }

        return [true, $programId, trim($message)];
    }

    private static function saveCommission($programId, $tier, array $values, $now)
    {
        $type = $values['rate_type'];
        $wasRules = $tier && $tier->rate_type === 'rule_based';

        // Los tramos se conservan como estan.
        if ($type !== 'tier_based') {
            $data = [
                'base_type'  => $type === 'rule_based' ? 'rule_based' : 'simple',
                'rate_type'  => $type,
                'rate_json'  => wp_json_encode(['value' => in_array($type, ['percentage_per_sale', 'fixed'], true) ? $values['rate_value'] : null]),
                'updated_at' => $now,
            ];

            if ($tier) {
                CommissionTier::query()->update($data, ['id' => (int)$tier->id]);
            } else {
                CommissionTier::query()->create($data + ['program_id' => $programId, 'created_at' => $now]);
            }
        }

        if ($type === 'rule_based') {
            self::saveRules($programId, $values['rules'], $now);
        } elseif ($wasRules) {
            // Activas se sumarian como bonificacion a la comision nueva.
            Rules::query()->update(['status' => Rules::DRAFT, 'updated_at' => $now], ['program_id' => $programId]);
        }
    }

    private static function saveRules($programId, array $rules, $now)
    {
        $existing = [];

        foreach (self::rules($programId) as $rule) {
            $existing[(int)$rule->id] = $rule;
        }

        $kept = [];

        foreach ($rules as $rule) {
            $commission = [
                'type'     => $rule['type'],
                'value'    => $rule['value'],
                'based_on' => $rule['based_on'],
            ];

            if (in_array($rule['based_on'], ['product_in_list', 'product_not_in_list'], true)) {
                $commission['product_ids'] = $rule['product_ids'];
            } elseif ($rule['based_on'] !== 'all_products') {
                $commission['category_ids'] = $rule['category_ids'];
            }

            $data = [
                'title'           => $rule['title'],
                'status'          => $rule['active'] ? Rules::ACTIVE : Rules::DRAFT,
                'commission_data' => wp_json_encode($commission),
                'affiliates_type' => $rule['affiliates_type'],
                'updated_at'      => $now,
            ];

            if (isset($existing[$rule['id']])) {
                $ruleId = $rule['id'];
                Rules::query()->update($data, ['id' => $ruleId]);
                RulesMeta::query()->delete(['rule_id' => $ruleId, 'type' => 'affiliate']);
            } else {
                Rules::query()->create($data + ['program_id' => $programId, 'created_at' => $now]);
                $ruleId = (int)Rules::query()->lastInsertedId();
            }
            $kept[] = $ruleId;

            if ($rule['affiliates_type'] === 'specific') {
                foreach ($rule['affiliate_ids'] as $affiliateId) {
                    RulesMeta::query()->create([
                        'model_type' => 'affiliate',
                        'model_id'   => $affiliateId,
                        'type'       => 'affiliate',
                        'rule_id'    => $ruleId,
                    ]);
                }
            }
        }

        // Las quitadas se marcan como borradas: los pedidos antiguos las citan.
        foreach (array_diff(array_keys($existing), $kept) as $ruleId) {
            Rules::query()->update(['deleted_at' => $now], ['id' => $ruleId]);
        }
    }

    /**
     * @return bool Si el descuento ha cambiado.
     */
    private static function saveDiscount($programId, array $values, $now)
    {
        $current = self::discount($programId);
        $hasDiscount = $values['discount_type'] !== 'no_discount';

        $json = function (array $ids) {
            return $ids ? wp_json_encode($ids) : null;
        };

        $data = [
            'discount_type'        => $values['discount_type'],
            'coupon_amount'        => $hasDiscount ? (int)$values['discount_value'] : 0,
            'product_ids'          => $json($values['product_ids']),
            'exclude_product_ids'  => $json($values['exclude_product_ids']),
            'category_ids'         => $json($values['category_ids']),
            'exclude_category_ids' => $json($values['exclude_category_ids']),
            'minimum_amount'       => (int)$values['minimum_amount'] ?: null,
            'exclude_sale_items'   => $values['exclude_sale_items'] ? 1 : 0,
            'free_shipping'        => $hasDiscount && $values['free_shipping'] ? 1 : 0,
            'usage_limit_per_user' => (int)$values['usage_limit_per_user'] ?: null,
        ];

        $data['usage_limit_enabled'] = $data['usage_limit_per_user'] ? 1 : 0;

        // El gasto minimo y los rebajados solo se aplican con esto activado
        // (Affiliate::getWooCommerceCouponData).
        $data['min_requirements_enabled'] = $data['minimum_amount'] || $data['exclude_sale_items']
            || $values['product_ids'] || $values['exclude_product_ids'] || $values['category_ids'] || $values['exclude_category_ids']
            || ($current && ($current->maximum_amount || $current->individual_use)) ? 1 : 0;

        if (!$current) {
            CustomerDiscount::query()->create($data + ['program_id' => $programId, 'created_at' => $now, 'updated_at' => $now]);

            return true;
        }

        if (!self::discountDiffers($current, $data)) {
            return false;
        }

        CustomerDiscount::query()->update($data + ['update_coupons' => 1, 'updated_at' => $now], ['id' => (int)$current->id]);

        return true;
    }

    private static function discountDiffers($current, array $data)
    {
        $lists = ['product_ids', 'exclude_product_ids', 'category_ids', 'exclude_category_ids'];

        foreach ($data as $key => $value) {
            if ($key === 'min_requirements_enabled') {
                continue;
            }

            $same = in_array($key, $lists, true)
                ? self::ids(Functions::jsonDecode($current->$key)) === self::ids(Functions::jsonDecode($value))
                : (string)($current->$key ?: 0) === (string)($value ?: 0);

            if (!$same) {
                return true;
            }
        }

        return false;
    }

    private static function refreshCoupons($programId)
    {
        $count = self::affiliatesWithCoupon($programId);

        if (!$count) {
            return '';
        }

        if ($count > self::SYNC_COUPONS_MAX && function_exists('as_schedule_single_action')) {
            as_schedule_single_action(time(), 'wpaff_update_affiliate_coupons');

            return sprintf(__('Los cupones de sus %d afiliados se actualizarán en unos minutos.', 'wp-affiliate'), $count);
        }

        BackgroundJobController::updateAffiliateCoupons();

        return sprintf(_n('Cupón de %d afiliado actualizado.', 'Cupones de %d afiliados actualizados.', $count, 'wp-affiliate'), $count);
    }

    public static function affiliatesWithCoupon($programId)
    {
        return (int)Affiliate::query()
            ->where('program_id = %d', [(int)$programId])
            ->where("status = %s", ['approved'])
            ->count();
    }
}
