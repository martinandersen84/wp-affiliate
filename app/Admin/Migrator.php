<?php

namespace WPAffiliate\App\Admin;

defined('ABSPATH') or exit;

/**
 * Migracion de datos desde el plugin original (Relay Affiliate / WPRelay Pro).
 *
 * Copia las tablas, las opciones y los metadatos al nuevo prefijo. No borra
 * nada del plugin antiguo: si algo sale mal, sus datos siguen intactos y basta
 * con reactivarlo.
 */
class Migrator
{
    const DONE_OPTION = 'wpaff_migration_done';

    const OLD_TABLE_PREFIX = 'relay_wp_';
    const NEW_TABLE_PREFIX = 'wpaff_';

    /**
     * Tablas del plugin, sin prefijo. El orden no importa: se copian tal cual.
     */
    const TABLES = [
        'members',
        'programs',
        'affiliates',
        'customers',
        'orders',
        'products',
        'order_products',
        'commission_tiers',
        'commission_earnings',
        'transactions',
        'payouts',
        'customer_discounts',
        'affiliate_coupons',
        'visits',
        'coupon_payouts',
        'rules',
        'rules_commission_details',
        'rules_meta',
    ];

    /**
     * Opciones: clave antigua => clave nueva.
     */
    const OPTIONS = [
        'rwpa_plugin_settings' => 'wpaff_plugin_settings',
        'rwpa_current_version' => 'wpaff_current_version',
    ];

    /**
     * Metadatos de pedido (postmeta y tabla HPOS).
     */
    const ORDER_META = [
        '_relay_wp_affiliate_code'      => '_wpaff_affiliate_code',
        '_relay_wp_order_from'          => '_wpaff_order_from',
        '_relay_wp_affiliate_id'        => '_wpaff_affiliate_id',
        '_relay_wp_order_session_email' => '_wpaff_order_session_email',
        '_relay_wp_recurring_order_id'  => '_wpaff_recurring_order_id',
        '_relay_wp_order_email_send'    => '_wpaff_order_email_send',
    ];

    /**
     * Metadatos de cupon (postmeta).
     */
    const COUPON_META = [
        'is_rwp_coupon'    => 'is_wpaff_coupon',
        'rwp_affiliate_id' => 'wpaff_affiliate_id',
        'rwp_program_id'   => 'wpaff_program_id',
    ];

    public static function isDone()
    {
        return (bool)get_option(self::DONE_OPTION, false);
    }

    /**
     * Hay algo que migrar si existe al menos una tabla con el prefijo antiguo.
     *
     * Se consulta una sola vez por carga y se cachea un dia, porque esto se
     * evalua en cada pintado del menu de administracion.
     */
    public static function hasLegacyData()
    {
        static $cached = null;

        if ($cached !== null) {
            return $cached;
        }

        $transient = get_transient('wpaff_has_legacy_data');

        if ($transient !== false) {
            $cached = ($transient === 'yes');

            return $cached;
        }

        global $wpdb;

        $like = $wpdb->esc_like($wpdb->prefix . self::OLD_TABLE_PREFIX) . '%';

        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $like));

        $cached = !empty($found);

        set_transient('wpaff_has_legacy_data', $cached ? 'yes' : 'no', DAY_IN_SECONDS);

        return $cached;
    }

    /**
     * Resumen de lo que se migraria: filas antiguas y filas ya presentes.
     */
    public static function preview()
    {
        global $wpdb;

        $rows = [];

        foreach (self::TABLES as $table) {
            $old = $wpdb->prefix . self::OLD_TABLE_PREFIX . $table;
            $new = $wpdb->prefix . self::NEW_TABLE_PREFIX . $table;

            $oldExists = self::tableExists($old);
            $newExists = self::tableExists($new);

            $rows[] = [
                'table'      => $table,
                'old_exists' => $oldExists,
                'new_exists' => $newExists,
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- nombre de tabla validado arriba
                'old_rows'   => $oldExists ? (int)$wpdb->get_var("SELECT COUNT(*) FROM `{$old}`") : 0,
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                'new_rows'   => $newExists ? (int)$wpdb->get_var("SELECT COUNT(*) FROM `{$new}`") : 0,
            ];
        }

        return $rows;
    }

    /**
     * Ejecuta la migracion completa.
     *
     * @param bool $overwrite Si true, vacia las tablas nuevas antes de copiar.
     */
    public static function run($overwrite = false)
    {
        global $wpdb;

        if (!self::hasLegacyData()) {
            return [false, __('No se han encontrado datos del plugin anterior.', 'wp-affiliate'), []];
        }

        $log = [];
        $errors = 0;

        // 0. Tablas propias con el esquema actual (columnas nuevas incluidas).
        \WPAffiliate\App\Setup::ensureSchema();

        // 1. Tablas
        foreach (self::TABLES as $table) {
            $old = $wpdb->prefix . self::OLD_TABLE_PREFIX . $table;
            $new = $wpdb->prefix . self::NEW_TABLE_PREFIX . $table;

            if (!self::tableExists($old)) {
                continue;
            }

            $result = self::copyTable($old, $new, $overwrite);

            if ($result === false) {
                $errors++;
                $log[] = sprintf(__('Error copiando %s: %s', 'wp-affiliate'), $table, $wpdb->last_error);
                continue;
            }

            $log[] = sprintf(
                _n('%1$s: %2$d fila copiada', '%1$s: %2$d filas copiadas', $result, 'wp-affiliate'),
                $table,
                $result
            );
        }

        // 2. Opciones
        foreach (self::OPTIONS as $oldKey => $newKey) {
            $value = get_option($oldKey, null);

            if ($value === null) {
                continue;
            }

            update_option($newKey, $value);

            $log[] = sprintf(__('Opción %1$s copiada a %2$s', 'wp-affiliate'), $oldKey, $newKey);
        }

        // El plugin nuevo arranca en 1.0.0: forzar que las migraciones de esquema
        // vuelvan a evaluarse en lugar de heredar la version del plugin antiguo.
        update_option('wpaff_current_version', WPAFF_VERSION);

        // 3. Metadatos de pedido (postmeta clasico)
        $copied = self::copyMeta($wpdb->postmeta, 'post_id', self::ORDER_META);
        $log[] = sprintf(__('%d metadatos de pedido copiados en postmeta', 'wp-affiliate'), $copied);

        // 4. Metadatos de pedido (HPOS)
        $hposTable = $wpdb->prefix . 'wc_orders_meta';

        if (self::tableExists($hposTable)) {
            $copied = self::copyMeta($hposTable, 'order_id', self::ORDER_META);
            $log[] = sprintf(__('%d metadatos de pedido copiados en HPOS', 'wp-affiliate'), $copied);
        }

        // 5. Metadatos de cupon
        $copied = self::copyMeta($wpdb->postmeta, 'post_id', self::COUPON_META);
        $log[] = sprintf(__('%d metadatos de cupón copiados', 'wp-affiliate'), $copied);

        // 6. Acciones programadas pendientes de Action Scheduler
        $rescheduled = self::renameScheduledActions();

        if ($rescheduled > 0) {
            $log[] = sprintf(__('%d tareas programadas reasignadas al nuevo hook', 'wp-affiliate'), $rescheduled);
        }

        // 7. Corregir fechas y totales heredados del plugin anterior.
        delete_option(\WPAffiliate\App\Services\DataRepair::OPTION);
        $repaired = \WPAffiliate\App\Services\DataRepair::run();
        $log[] = sprintf(__('%d pedidos revisados (fechas y totales)', 'wp-affiliate'), $repaired);

        // 8. Las URLs del panel del afiliado cambian de slug.
        flush_rewrite_rules(false);

        delete_transient('wpaff_has_legacy_data');

        if ($errors === 0) {
            update_option(self::DONE_OPTION, current_time('mysql'));

            return [true, __('Migración completada correctamente.', 'wp-affiliate'), $log];
        }

        return [false, sprintf(__('Migración terminada con %d errores.', 'wp-affiliate'), $errors), $log];
    }

    /**
     * Copia una tabla completa. Crea la tabla destino si no existe.
     *
     * @return int|false Filas copiadas, o false si fallo.
     */
    private static function copyTable($old, $new, $overwrite)
    {
        global $wpdb;

        if (!self::tableExists($new)) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            if ($wpdb->query("CREATE TABLE `{$new}` LIKE `{$old}`") === false) {
                return false;
            }
        } elseif ($overwrite) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $wpdb->query("TRUNCATE TABLE `{$new}`");
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $existing = (int)$wpdb->get_var("SELECT COUNT(*) FROM `{$new}`");

            if ($existing > 0) {
                // Ya hay datos y no se pidio sobrescribir: no se toca.
                return 0;
            }
        }

        // Solo las columnas que existen en las dos tablas: las propias pueden
        // tener columnas nuevas (p. ej. la nota para el afiliado).
        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
        $columns = array_values(array_intersect(
            (array)$wpdb->get_col("SHOW COLUMNS FROM `{$old}`"),
            (array)$wpdb->get_col("SHOW COLUMNS FROM `{$new}`")
        ));

        if (empty($columns)) {
            return false;
        }

        $list = '`' . implode('`, `', $columns) . '`';
        $result = $wpdb->query("INSERT INTO `{$new}` ({$list}) SELECT {$list} FROM `{$old}`");
        // phpcs:enable

        return $result === false ? false : (int)$result;
    }

    /**
     * Copia las filas de meta a la clave nueva, dejando intactas las antiguas
     * para que el plugin anterior siga funcionando si hay que volver atras.
     *
     * Es idempotente: primero limpia las filas con la clave de destino.
     *
     * @param string $table     Tabla de metadatos.
     * @param string $objectCol Columna que referencia al objeto (post_id / order_id).
     * @param array  $map       clave antigua => clave nueva.
     */
    private static function copyMeta($table, $objectCol, array $map)
    {
        global $wpdb;

        $total = 0;

        foreach ($map as $oldKey => $newKey) {
            $wpdb->query(
                $wpdb->prepare(
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    "DELETE FROM `{$table}` WHERE meta_key = %s",
                    $newKey
                )
            );

            // La subconsulta derivada evita el error 1093 de MySQL al leer
            // y escribir sobre la misma tabla.
            $inserted = $wpdb->query(
                $wpdb->prepare(
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    "INSERT INTO `{$table}` (`{$objectCol}`, meta_key, meta_value)
                     SELECT src.obj, %s, src.val
                     FROM (
                        SELECT `{$objectCol}` AS obj, meta_value AS val
                        FROM `{$table}`
                        WHERE meta_key = %s
                     ) AS src",
                    $newKey,
                    $oldKey
                )
            );

            if ($inserted) {
                $total += (int)$inserted;
            }
        }

        return $total;
    }

    /**
     * Las comisiones con aprobacion automatica pendiente quedaron encoladas
     * con el hook antiguo; se reapuntan al nuevo para no perderlas.
     */
    private static function renameScheduledActions()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'actionscheduler_actions';

        if (!self::tableExists($table)) {
            return 0;
        }

        $updated = $wpdb->query(
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "UPDATE `{$table}` SET hook = %s WHERE hook = %s AND status = %s",
                'wpaff_auto_approve_commission',
                'rwpa_auto_approve_commission',
                'pending'
            )
        );

        return (int)$updated;
    }

    private static function tableExists($table)
    {
        global $wpdb;

        $found = $wpdb->get_var(
            $wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))
        );

        return $found === $table;
    }

    /**
     * Deja de mostrar el aviso de migracion sin ejecutarla.
     */
    public static function dismiss()
    {
        update_option(self::DONE_OPTION, 'dismissed');
    }
}
