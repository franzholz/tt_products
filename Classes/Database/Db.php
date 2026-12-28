<?php

declare(strict_types=1);

namespace JambageCom\TtProducts\Database;

/***************************************************************
*  Copyright notice
*
*  (c) 2026 Franz Holzinger (franz@ttproducts.de)
*  All rights reserved
*
*  This script is part of the TYPO3 project. The TYPO3 project is
*  free software; you can redistribute it and/or modify
*  it under the terms of the GNU General Public License as published by
*  the Free Software Foundation; either version 2 of the License, or
*  (at your option) any later version.
*
*  The GNU General Public License can be found at
*  http://www.gnu.org/copyleft/gpl.html.
*
*  This script is distributed in the hope that it will be useful,
*  but WITHOUT ANY WARRANTY; without even the implied warranty of
*  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
*  GNU General Public License for more details.
*
*  This copyright notice MUST APPEAR in all copies of the script!
***************************************************************/

use Doctrine\DBAL\Result;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Part of the tt_products (Shop System) extension.
 *
 * Thin database layer based on Doctrine DBAL. It replaces the removed
 * $GLOBALS['TYPO3_DB'] (extension typo3db_legacy) and keeps the semantic of the
 * old methods: the WHERE, GROUP BY and ORDER BY parts are still handed over as
 * prepared SQL strings which already contain quoted values and enable fields.
 * Therefore no frontend restrictions are added here.
 *
 * Differences to the legacy API:
 *  - a select returns a Doctrine\DBAL\Result instead of a result resource
 *    (use fetchAssociative(), fetchNumeric(), fetchAllAssociative(), free())
 *  - errors are thrown as exceptions instead of being returned as false
 */
class Db
{
    /** connection which has been used for the last insert */
    protected static ?Connection $lastInsertConnection = null;

    protected static function getConnectionPool(): ConnectionPool
    {
        return GeneralUtility::makeInstance(ConnectionPool::class);
    }

    /**
     * Returns the connection for the first table name of a FROM part.
     * The part may contain aliases and joins.
     */
    public static function getConnection(string $table = ''): Connection
    {
        $connectionPool = static::getConnectionPool();
        $tablename = '';
        if (preg_match('/^\s*`?([a-zA-Z0-9_]+)`?/', $table, $matches)) {
            $tablename = $matches[1];
        }

        if ($tablename !== '') {
            return $connectionPool->getConnectionForTable($tablename);
        }

        return $connectionPool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME);
    }

    /**
     * Replacement for exec_SELECTquery.
     */
    public static function select(
        string $fields,
        string $table,
        string $where = '',
        string $groupBy = '',
        string $orderBy = '',
        string|int $limit = ''
    ): Result {
        $sql = 'SELECT ' . $fields . ' FROM ' . $table;
        $where = trim($where);
        $groupBy = static::stripGroupBy($groupBy);
        $orderBy = static::stripOrderBy($orderBy);
        $limit = trim((string)$limit);

        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        if ($groupBy !== '') {
            $sql .= ' GROUP BY ' . $groupBy;
        }
        if ($orderBy !== '') {
            $sql .= ' ORDER BY ' . $orderBy;
        }
        if ($limit !== '') {
            $sql .= ' LIMIT ' . $limit;
        }

        return static::getConnection($table)->executeQuery($sql);
    }

    /**
     * Replacement for exec_SELECTgetRows.
     *
     * @param string $uidIndexField if set, the rows are indexed by the value of this field
     */
    public static function selectRows(
        string $fields,
        string $table,
        string $where = '',
        string $groupBy = '',
        string $orderBy = '',
        string|int $limit = '',
        string $uidIndexField = ''
    ): array {
        $result = static::select($fields, $table, $where, $groupBy, $orderBy, $limit);
        $rows = [];

        while ($row = $result->fetchAssociative()) {
            if ($uidIndexField !== '') {
                $rows[$row[$uidIndexField]] = $row;
            } else {
                $rows[] = $row;
            }
        }
        $result->free();

        return $rows;
    }

    /**
     * Replacement for exec_SELECTgetSingleRow.
     *
     * @return array|false the first row or false if there is none
     */
    public static function selectSingleRow(
        string $fields,
        string $table,
        string $where = '',
        string $groupBy = '',
        string $orderBy = '',
        bool $numIndex = false
    ): array|false {
        $result = static::select($fields, $table, $where, $groupBy, $orderBy, '1');
        $row = $numIndex ? $result->fetchNumeric() : $result->fetchAssociative();
        $result->free();

        return $row;
    }

    /**
     * Replacement for exec_INSERTquery.
     *
     * @return int the number of inserted rows
     */
    public static function insert(string $table, array $fields): int
    {
        $connection = static::getConnection($table);
        $affected = $connection->insert($table, $fields);
        static::$lastInsertConnection = $connection;

        return $affected;
    }

    /**
     * Replacement for sql_insert_id.
     */
    public static function lastInsertId(): int
    {
        $connection = static::$lastInsertConnection ?? static::getConnection();

        return (int)$connection->lastInsertId();
    }

    /**
     * Replacement for exec_UPDATEquery.
     *
     * @param bool|string|array $noQuoteFields true or a list of fields whose values are SQL expressions
     *                                         (e.g. 'inStock-1') and must not be bound as string values
     *
     * @return int the number of affected rows
     */
    public static function update(
        string $table,
        string $where,
        array $fields,
        bool|string|array $noQuoteFields = false
    ): int {
        if ($fields === []) {
            return 0;
        }
        if (is_string($noQuoteFields)) {
            $noQuoteFields = GeneralUtility::trimExplode(',', $noQuoteFields, true);
        }

        $queryBuilder = static::getConnection($table)->createQueryBuilder();
        $queryBuilder->update($table);

        foreach ($fields as $field => $value) {
            $isExpression =
                $noQuoteFields === true ||
                (is_array($noQuoteFields) && in_array((string)$field, $noQuoteFields, true));
            $queryBuilder->set((string)$field, $value, !$isExpression);
        }

        if (trim($where) !== '') {
            $queryBuilder->where($where);
        }

        return (int)$queryBuilder->executeStatement();
    }

    /**
     * Replacement for exec_DELETEquery.
     *
     * @return int the number of deleted rows
     */
    public static function delete(string $table, string $where): int
    {
        $connection = static::getConnection($table);
        $sql = 'DELETE FROM ' . $connection->quoteIdentifier($table);

        if (trim($where) !== '') {
            $sql .= ' WHERE ' . $where;
        }

        return (int)$connection->executeStatement($sql);
    }

    /**
     * Replacement for fullQuoteStr. The result contains the surrounding quotes.
     */
    public static function quote(mixed $value, string $table = ''): string
    {
        return static::getConnection($table)->quote((string)$value);
    }

    /**
     * Replacement for quoteStr. The result is escaped but has no surrounding quotes.
     */
    public static function quoteStr(mixed $value, string $table = ''): string
    {
        $quoted = static::quote($value, $table);

        return substr($quoted, 1, -1);
    }

    /**
     * Replacement for fullQuoteArray.
     *
     * @param bool|string|array $noQuote true or a list of keys which must not be quoted
     */
    public static function quoteArray(
        array $values,
        string $table = '',
        bool|string|array $noQuote = false,
        bool $allowNull = false
    ): array {
        if (is_string($noQuote)) {
            $noQuote = GeneralUtility::trimExplode(',', $noQuote);
        }

        foreach ($values as $key => $value) {
            if (
                $noQuote === true ||
                (is_array($noQuote) && in_array((string)$key, $noQuote, true))
            ) {
                continue;
            }

            if ($allowNull && $value === null) {
                $values[$key] = 'NULL';
            } else {
                $values[$key] = static::quote($value, $table);
            }
        }

        return $values;
    }

    /**
     * Replacement for cleanIntArray.
     *
     * @return int[]
     */
    public static function cleanIntArray(array $values): array
    {
        return array_map('intval', $values);
    }

    /**
     * Replacement for listQuery: searches a value inside of a comma separated list field.
     */
    public static function listQuery(string $field, mixed $value, string $table = ''): string
    {
        $connection = static::getConnection($table);
        $pattern = substr($connection->quote((string)$value), 1, -1);
        $patternForLike = addcslashes($pattern, '%_');

        return '(' .
            $field . ' LIKE \'%,' . $patternForLike . ',%\' OR ' .
            $field . ' LIKE \'%,' . $patternForLike . '\' OR ' .
            $field . ' LIKE \'' . $patternForLike . ',%\' OR ' .
            $field . '=\'' . $pattern . '\')';
    }

    /**
     * Replacement for stripOrderBy.
     */
    public static function stripOrderBy(string $str): string
    {
        return trim((string)preg_replace('/^(?:ORDER[[:space:]]*BY[[:space:]]*)+/i', '', trim($str)));
    }

    /**
     * Replacement for stripGroupBy.
     */
    public static function stripGroupBy(string $str): string
    {
        return trim((string)preg_replace('/^(?:GROUP[[:space:]]*BY[[:space:]]*)+/i', '', trim($str)));
    }
}
