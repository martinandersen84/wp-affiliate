<?php

namespace WPAffiliate\App\Services;

defined('ABSPATH') or exit;

use WPAffiliate\App\Exception\ModelNotFoundException;
use WPAffiliate\App\Traits\Conditionable;
use WPAffiliate\App\Traits\useScopes;

class Database
{
    use Conditionable, useScopes;

    const AND = 'AND';
    const OR = 'AND';

    public $singleKeyword = [
        'select' => false,
        'where' => false,
        'groupBy' => false,
        'orderBy' => false,
        'having' => false,
    ];


    private $db;

    private $table;

    private $columns = null;
    private $joins = [];
    private $wheres = [];
    private $groups = [];
    private $havings = [];
    private $orders = [];
    private $limitValue = null;
    private $offsetValue = null;
    private $raw = null;

    public function __construct($table)
    {
        global $wpdb;
        $this->db = $wpdb;
        $this->table = $table;
    }

    public function select($columns = '*')
    {
        $this->columns = $columns;
        $this->singleKeyword['select'] = true;
        return $this;
    }

    /**
     * Las clausulas se guardan por separado y se montan al ejecutar, de modo
     * que el orden de las llamadas (where despues de orderBy, join despues de
     * where...) ya no rompe la SQL.
     */
    public function where($condition, $values = [])
    {
        if (!empty($values)) {
            $condition = $this->db->prepare($condition, $values);
        }

        if (!$this->clauseAdded('select')) {
            $this->select();
        }

        $this->wheres[] = [empty($this->wheres) ? '' : 'AND', $condition];
        $this->singleKeyword['where'] = true;

        return $this;
    }

    public function orWhere($condition, $values = [])
    {
        if (!empty($values)) {
            $condition = $this->db->prepare($condition, $values);
        }

        if (!$this->clauseAdded('select')) {
            $this->select();
        }

        if (empty($this->wheres)) {
            throw new \Exception('Where Clause Not Added');
        }

        $this->wheres[] = ['OR', $condition];

        return $this;
    }

    public function join($table, $onCondition, $type = 'INNER')
    {
        if (!$this->clauseAdded('select')) {
            $this->select();
        }

        $this->joins[] = "$type JOIN $table ON $onCondition";
        return $this;
    }

    public function leftJoin($table, $onCondition)
    {
        return $this->join($table, $onCondition, 'LEFT');
    }

    public function rightJoin($table, $onCondition)
    {
        return $this->join($table, $onCondition, 'RIGHT');
    }

    public function orderBy($column, $direction = 'ASC')
    {
        $this->orders[] = "$column $direction";
        $this->singleKeyword['orderBy'] = true;
        return $this;
    }

    public function having($sql)
    {
        $this->havings[] = $sql;
        $this->singleKeyword['having'] = true;
        return $this;
    }

    public function groupBy($column)
    {
        $this->groups[] = $column;
        $this->singleKeyword['groupBy'] = true;

        return $this;
    }

    public function limit($limit)
    {
        $this->limitValue = (int)$limit;
        return $this;
    }

    public function offset($offset)
    {
        $this->offsetValue = (int)$offset;
        return $this;
    }

    /**
     * Monta la consulta SELECT a partir de las clausulas acumuladas.
     */
    public function buildQuery($withLimit = true)
    {
        if ($this->raw !== null) {
            return $this->raw;
        }

        if ($this->columns === null) {
            $this->select();
        }

        $sql = "SELECT {$this->columns} FROM {$this->table}";

        if ($this->joins) {
            $sql .= ' ' . implode(' ', $this->joins);
        }

        if ($this->wheres) {
            $parts = [];

            foreach ($this->wheres as [$bool, $condition]) {
                $parts[] = trim($bool . ' ' . $condition);
            }

            $sql .= ' WHERE ' . implode(' ', $parts);
        }

        if ($this->groups) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groups);
        }

        if ($this->havings) {
            $sql .= ' HAVING ' . implode(' AND ', $this->havings);
        }

        if ($this->orders) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }

        if ($withLimit && $this->limitValue !== null) {
            $sql .= ' LIMIT ' . (int)$this->limitValue;

            if ($this->offsetValue !== null) {
                $sql .= ' OFFSET ' . (int)$this->offsetValue;
            }
        }

        return $sql;
    }

    public function get()
    {
        $results = $this->db->get_results($this->buildQuery());

        return $this->processResults($results, 'get_results');
    }

    public function find($id)
    {
        if (!$this->hasClauses()) {
            $this->select()->where("id = %d", [$id]);
        }

        return $this->getSingleRow();
    }

    public function getSingleRow()
    {
        $this->limit(1);

        $results = $this->db->get_results($this->buildQuery());

        if (is_iterable($results) && count($results) > 0) {
            $result = $results[0];
        } else {
            $result = $results;
        }

        return $this->processResults($result, 'get_results');
    }

    public function first()
    {

        return $this->getSingleRow();
    }

    public function firstOrFail()
    {
        $this->limit(1);

        $row = $this->db->get_row($this->buildQuery());

        return $this->processResults($row, 'get_row');
    }

    public function findOrFail($id)
    {
        if (!$this->hasClauses()) {
            $this->select()->where("id = %d", [$id]);
        }

        $row = $this->db->get_row($this->buildQuery());

        return $this->processResults($row, 'get_row');
    }

    public function findBy($key, $value)
    {
        if (!$this->hasClauses()) {
            $this->select()->where("{$key} = %s", [$value]);
        }

        return $this->getSingleRow();
    }


    public function all()
    {
        return $this->select($this->table)->get();
    }

    public function rawQuery($sql)
    {
        $this->raw = $sql;
        return $this;
    }

    /**
     * Si ya se ha definido alguna parte de la consulta.
     */
    private function hasClauses()
    {
        return $this->raw !== null || $this->columns !== null || $this->wheres || $this->joins;
    }

    public function create($data)
    {
        $result = $this->db->insert($this->table, $data);
        return $this->processResults($result, 'insert');
    }

    public function createMany($data)
    {
        $query = $this->bulkInsert($this->table, $data);

        $result = $this->db->query($query);

        return $this->processResults($result, 'query');
    }

    public function update($data, $where, $format = null, $whereFormat = null)
    {
        $result = $this->db->update($this->table, $data, $where, $format, $whereFormat);
        return $this->processResults($result, 'update');
    }

    public function delete($conditions)
    {
        $results = $this->db->delete($this->table, $conditions);
        return $this->processResults($results, 'delete');
    }

    public function toSql($dump = true)
    {
        return $this->buildQuery();
    }

    public function dd()
    {
        //die
        die;
    }

    public function dump()
    {
        //dump
    }

    public function lastInsertedId()
    {
        global $wpdb;
        return $wpdb->insert_id;
    }

    public function clauseAdded($keyword)
    {
        return $this->singleKeyword[$keyword];
    }

    /**
     * @throws \Exception
     */
    public function count()
    {
        $row = $this->db->get_row('SELECT COUNT(*) as count from (' . $this->buildQuery(false) . ') as temp');

        $row = $this->processResults($row, 'get_row');

        return $row->count;
    }

    /**
     * @throws \Exception
     */
    public function processResults($results, $method)
    {
        $errorType = false;
        switch ($method) {
            case 'get_var':
            case 'get_row':
                $errorType = null;
                break;
            case 'get_results':
            case 'update':
            case 'insert':
            case 'query':
            case 'delete':
                $errorType = false;
                break;
        }

        return $this->resultOrException($results, $errorType);
    }

    public function resultOrException($results, $errorType)
    {
        if ($results === $errorType) {
            $error = $this->db->last_error;
            /*
             * Here we throw the error it will be catched in the nearest try/catch block.
             */
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new \Exception($error);
        }

        return $results;
    }

    /**
     * Transacciones reales. En el plugin original estos tres metodos estaban
     * vacios: si algo fallaba a medias, lo anterior se quedaba guardado.
     *
     * Con llamadas anidadas solo cuenta la de fuera: en MySQL, un segundo
     * START TRANSACTION confirma el primero.
     */
    private static $transactionDepth = 0;

    public static function beginTransaction()
    {
        global $wpdb;

        if (self::$transactionDepth === 0) {
            $wpdb->query('START TRANSACTION');
        }

        self::$transactionDepth++;
    }

    public static function commit()
    {
        global $wpdb;

        if (self::$transactionDepth === 0) {
            return;
        }

        self::$transactionDepth--;

        if (self::$transactionDepth === 0) {
            $wpdb->query('COMMIT');
        }
    }

    /**
     * Deshace todo, tambien lo de las llamadas de fuera.
     */
    public static function rollBack()
    {
        global $wpdb;

        if (self::$transactionDepth === 0) {
            return;
        }

        self::$transactionDepth = 0;
        $wpdb->query('ROLLBACK');

        // Un cupon creado y deshecho no debe seguir en la cache.
        if (class_exists('WC_Cache_Helper')) {
            \WC_Cache_Helper::invalidate_cache_group('coupons');
        }
    }

    public function prepareQuery($query, $bindings = [])
    {
        return $this->db->prepare($query, $bindings);
    }

    public function getWpLastError()
    {
        return $this->db->last_error;
    }

    public function bulkInsert($table, $rows)
    {
        $columns = array_keys($rows[0]);
        asort($columns);
        $columnList = '`' . implode('`, `', $columns) . '`';

        // Start building SQL, initialise data and placeholder arrays
        $sql = "INSERT INTO `$table` ($columnList) VALUES\n";
        $placeholders = array();
        $data = array();

        // Build placeholders for each row, and add values to data array
        foreach ($rows as $row) {
            ksort($row);
            $rowPlaceholders = array();

            foreach ($row as $key => $value) {
                $data[] = $value;
                $rowPlaceholders[] = '%s';
            }

            $placeholders[] = '(' . implode(', ', $rowPlaceholders) . ')';
        }

        // Stitch all rows together
        $sql .= implode(",\n", $placeholders);

        // Run the query.  Returns number of affected rows.
        return $this->db->prepare($sql, $data);
    }

    public static function table($table)
    {
        return new static($table);
    }
}
