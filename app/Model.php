<?php

namespace WPAffiliate\App;

defined('ABSPATH') or exit;

use WPAffiliate\App\Services\Database;
use Cartrabbit\Request\Response;
use WPAffiliate\App\Traits\Conditionable;
use WPAffiliate\App\Traits\ForwardCalls;

abstract class Model
{
    use ForwardCalls, Conditionable;

    protected static $table;

    protected static $wpaff_prefix = 'wpaff_';

    abstract public function createTable();

    public function deleteTable()
    {
        $table = static::getTableName();

        return "DROP TABLE IF EXISTS {$table}";
    }

    public static function getTableName($table = null)
    {
        $relayTablePrefix = static::getWPAffiliateTablePrefix();

        $table = $table ?: static::$table;

        return "{$relayTablePrefix}{$table}";
    }

    public static function getWPAffiliateTablePrefix()
    {
        global $wpdb;

        $wpPrefix = $wpdb->prefix;

        $pluginTablePrefix = static::$wpaff_prefix;

        return "{$wpPrefix}{$pluginTablePrefix}";
    }

    protected static function getCharSetCollate()
    {
        global $wpdb;
        $wpdb->hide_errors();
        return $wpdb->get_charset_collate();
    }

    public function __call(string $name, array $arguments)
    {
        $table = static::getTableName();
        return $this->forwardCallTo(new Database($table), $name, $arguments);
    }

    public static function __callStatic($method, $parameters)
    {
        return (new static)->$method(...$parameters);
    }

    public static function query()
    {
        $table = static::getTableName();
        return (new Database($table));
    }

    public function executeDatabaseQuery(string $query): array
    {
        if (!function_exists('dbDelta')) {
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        }

        return dbDelta($query);
    }
}

