<?php

declare(strict_types=1);

namespace JambageCom\TtProducts\Api;

/***************************************************************
 *  Copyright notice
 *
 *  (c) 2020 Franz Holzinger <franz@ttproducts.de>
 *  All rights reserved
 *
 *  This script is part of the Typo3 project. The Typo3 project is
 *  free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  The GNU General Public License can be found at
 *  http://www.gnu.org/copyleft/gpl.html.
 *  A copy is found in the textfile GPL.txt and important notices to the license
 *  from the author is found in LICENSE.txt distributed with these scripts.
 *
 *
 *  This script is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  This copyright notice MUST APPEAR in all copies of the script!
 ***************************************************************/
/**
 * Part of the tt_products (Shop System) extension.
 *
 * functions for the view
 *
 * @author  Franz Holzinger <franz@ttproducts.de>
 *
 */
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use JambageCom\TtProducts\Database\Db;


// replacement for the former class tx_ttproducts_model_control
//
class ParameterApi implements SingletonInterface
{
    protected $piVars = [];
    protected $piVarsDefault = [];
    protected $andVars = [];

    protected $controlVar = 'ctrl';
    protected $parameterTable = [
        'a' => 'address',
        'article' => 'tt_products_articles',
        'cat' => 'tt_products_cat',
        'content' => 'tt_content',
        'dam' => 'tx_dam',
        'damcat' => 'tx_dam_cat',
        'dl' => 'tt_products_downloads',
        'fal' => 'sys_file_reference',
        'fg' => 'fegroup',
        'o' => 'sys_products_orders',
        'oa' => 'orderaddress',
        'pid' => 'pages',
        'product' => 'tt_products',
    ];

    protected $pointerParamsCodeArray = [
        'pointer' => 'CATLIST',
        'pp' => 'LIST',
    ];

    protected $basketVar = 'ttp_basket';
    protected $searchboxVar = 'searchbox';
    protected $basketParamVar = 'basket';
    protected $orderViewVar = 'orderview';
    protected $prefixId = 'tt_products';
    protected $basketIntoIdPrefix = 'basket-into-id';
    protected $basketInputErrorIdPrefix = 'basket-input-error-id';
    protected $request = null;
    protected $id = 0;

    public function setRequest(
        ServerRequestInterface $request,
    ): void
    {
        $this->request = $request;
    }

    public function getRequest(): ?ServerRequestInterface
    {
        if ($this->request === null && ($GLOBALS['TYPO3_REQUEST'] ?? null) instanceof ServerRequestInterface) {
            $this->request = $GLOBALS['TYPO3_REQUEST'];
        }
        return $this->request;
    }

    public function setId(
        int $id,
    ): void
    {
        $this->id = $id;
    }

    public function getId()
    {
        return $this->id;
    }


    public function setPiVars($value): void
    {
        $this->piVars = $value;
    }

    // if a default value is set then it will merge the current $this->piVars array onto these default values.
    public function getPiVars()
    {
        $result = $this->piVars;

        return $result;
    }

    public function getParameter($param)
    {
        $request = $this->getRequest();
        $value = $request?->getParsedBody()[$param] ?? $request?->getQueryParams()[$param] ?? null;
        return $value;
    }

    public function getPostParameter($param)
    {
        $request = $this->getRequest();
        $value = $request?->getParsedBody()[$param] ?? null;
        return $value;
    }

    public function getGetParameter($param)
    {
        $request = $this->getRequest();
        $value = $request?->getQueryParams()[$param] ?? null;
        return $value;
    }

    public function getParameterMerged($param)
    {
        $request = $this->getRequest();
        $getMergedWithPost = $request?->getQueryParams()[$param] ?? [];
        ArrayUtility::mergeRecursiveWithOverrule($getMergedWithPost, $request?->getParsedBody()[$param] ?? []);
        return $getMergedWithPost;
    }

    // formerly getParamsTableArray and getParamsTable
    public function getParameterTable($parameter = '')
    {
        $result = false;

        if ($parameter != '') {
            if (
                isset($this->parameterTable[$parameter])
            ) {
                $result = $this->parameterTable[$parameter];
            }
        } else {
            $result = $this->parameterTable;
        }

        return $result;
    }

    public function getPiVarValue($funcTablename)
    {
        $piVars = $this->getPiVars();
        $piVar = $this->getPiVar($funcTablename);
        $result = false;

        if (
            isset($piVars) &&
            is_array($piVars) &&
            isset($piVars[$piVar])
        ) {
            $result = $piVars[$piVar];
        }

        return $result;
    }

    public function getTagName($uid, $fieldname)
    {
        $result = $this->getBasketVar() . '[' . $uid . '][' . $fieldname . ']';

        return $result;
    }

    // neu Anfang variant
    public static function determineRegExpDelimiter($delimiter)
    {
        $regexpDelimiter = $delimiter;
        if ($delimiter == ';') {
            // 			$regexpDelimiter = '[.semicolon.]';
            // Leads to MYSQL ERROR:
            // Got error 'POSIX collating elements are not supported at offset 46' from regexp

            $regexpDelimiter = ';';
        }
        switch ($delimiter) {
            case ';':
                // 				$regexpDelimiter = '[.semicolon.]';
                // Leads to MYSQL ERROR:
                // Got error 'POSIX collating elements are not supported at offset 46' from regexp
                break;
            case '\n':
                $regexpDelimiter = '[\n]';
                break;
        }

        return $regexpDelimiter;
    }
    // neu Ende variant

    public function getBasketIntoIdPrefix()
    {
        return $this->basketIntoIdPrefix;
    }

    public function getBasketInputErrorIdPrefix()
    {
        return $this->basketInputErrorIdPrefix;
    }

    /**
     * If internal TypoScript property "_DEFAULT_PI_VARS." is set then it will merge the current $this->piVars array onto these default values.
     * Store the internal TypoScript property "_DEFAULT_PI_VARS." if set.
     */
    public function setPiVarDefaults($piVarsDefault): void
    {
        if (
            isset($piVarsDefault) &&
            is_array($piVarsDefault)
        ) {
            $this->piVarsDefault = $piVarsDefault;
        }
    }

    public function getPiVarDefaults()
    {
        return $this->piVarsDefault;
    }

    public function setPrefixId($prefixId): void
    {
        $this->prefixId = $prefixId;
    }

    public function getPrefixId()
    {
        return $this->prefixId;
    }

    public function getPiVar($funcTablename)
    {
        $paramsTableArray = $this->getParameterTable();
        $result = array_search($funcTablename, $paramsTableArray);

        return $result;
    }

    public function setAndVar($k, $v): void
    {
        if (isset($this->andVars[$k])) {
            $this->andVars[$k] .= ',' . $v;
        } else {
            $this->andVars[$k] = $v;
        }
    }

    public function getAndVar($k)
    {
        $result = false;

        if (isset($this->andVars[$k])) {
            $result = $this->andVars[$k];
        }

        return $result;
    }

    // neu Ende

    public function getPointerPiVar($theCode)
    {
        $pointerParamsTableArray = $this->getPointerParamsCodeArray();
        $result = array_search($theCode, $pointerParamsTableArray);

        return $result;
    }

    public function getPointerParamsCodeArray()
    {
        return $this->pointerParamsCodeArray;
    }

    public function getBasketVar()
    {
        return $this->basketVar;
    }

    public function getBasketParamVar()
    {
        return $this->basketParamVar;
    }

    public function getSearchboxVar()
    {
        return $this->searchboxVar;
    }

    public function getControlVar()
    {
        return $this->controlVar;
    }

    public function getOrderViewVar()
    {
        return $this->orderViewVar;
    }

    public function getControlArray()
    {
        $piVars = $this->getPiVars();
        $allValueArray = [];
        $resultArray = [];
        $controlVar = $this->getControlVar();

        if (isset($piVars[$controlVar]) && is_array($piVars[$controlVar])) {
            $resultArray = $piVars[$controlVar];
        }
        return $resultArray;
    }

    public function getBasketExtRaw()
    {
        $basketVar = $this->getBasketVar();
        $result = $this->getParameter($basketVar);

        return $result;
    }

    public function getTableConfArrays(
        $cObj,
        array $functableArray,
        $theCode,
        array &$tableConfArray,
        array &$viewConfArray
    ): void {
        $tablesObj = GeneralUtility::makeInstance('tx_ttproducts_tables');

        foreach ($functableArray as $ft) {
            if ($ft != '') {
                $tableObj = $tablesObj->get($ft, 0);
                if (is_object($tableObj)) {
                    if (!isset($tableConfArray[$ft])) {
                        $tableConfArray[$ft] = $tableObj->getTableConf($theCode);
                    }
                    if (isset($tableConfArray[$ft]['view.'])) {
                        $viewConfArray[$ft] = $tableConfArray[$ft]['view.'];
                    }
                }
            }
        }

        if (isset($viewConfArray) && is_array($viewConfArray)) {
            $controlArray = $this->getControlArray();

            $typeArray = ['sortSelect', 'filterSelect', 'filterInput'];
            $typeSelectArray = ['sortSelect', 'filterSelect'];

            foreach ($viewConfArray as $ftname => $funcViewConfArray) {
                foreach ($typeArray as $type) {
                    if (isset($controlArray[$type]) && is_array($controlArray[$type])) {
                        if (in_array($type, $typeSelectArray)) {
                            $fitArray = [];
                            foreach ($controlArray[$type] as $k => $v) {
                                if ($v != '') {
                                    $valueArray = $funcViewConfArray[$type . '.'][$k . '.']['valueArray.'];
                                    $bFitValueArray = [];
                                    foreach ($valueArray as $valueConf) {
                                        if (
                                            isset($valueConf['field']) &&
                                            $valueConf['value'] == $v &&
                                            !$bFitValueArray[$v]
                                        ) {
                                            $fitArray[] = [
                                                'delimiter' => $valueConf['delimiter'],
                                                'field' => $valueConf['field'],
                                                'key' => $valueConf['key'],
                                                'key.' => $valueConf['key.'],
                                            ];
                                            $bFitValueArray[$v] = true;
                                        }
                                    }
                                }
                            }

                            switch ($type) {
                                case 'sortSelect':
                                    if (
                                        is_array($fitArray) && count($fitArray)
                                    ) {
                                        $fieldArray = [];
                                        foreach ($fitArray as $fitRow) {
                                            $fieldArray[] = $fitRow['field'];
                                        }
                                        $tableConfArray[$ftname]['orderBy'] = implode(',', $fieldArray);
                                    }
                                    break;
                                case 'filterSelect':
                                    foreach ($fitArray as $fitRow) {
                                        $field = $fitRow['field'];
                                        if ($field != '' && isset($fitRow['key'])) {
                                            if (
                                                isset($tableConfArray[$ftname]['filter.']['where.']['field.'][$field])
                                            ) {
                                                $preFilter = '(' . $tableConfArray[$ftname]['filter.']['where.']['field.'][$field] . ') AND (';
                                            } else {
                                                $preFilter = '';
                                            }

                                            if (isset($fitRow['key.'])) {
                                                $key = $cObj->stdWrap($fitRow['key'], $fitRow['key.']);
                                            } else {
                                                $key = $fitRow['key'];
                                            }

                                            $tableConfArray[$ftname]['filter.']['where.']['field.'][$field] = $preFilter . $key . ($preFilter != '' ? ')' : '');

                                            if (!empty($fitRow['delimiter'])) {
                                                $tableConfArray[$ftname]['filter.']['delimiter.']['field.'][$field] = $fitRow['delimiter'];
                                            }
                                        }
                                    }
                                    break;
                            }
                        } elseif ($type == 'filterInput') {
                            foreach ($controlArray[$type] as $k => $v) {
                                if ($v != '') {
                                    $fitRow = $funcViewConfArray[$type . '.'][$k . '.'];
                                    $field = $fitRow['field'];
                                    $tableConfArray[$ftname]['filter.']['where.']['field.'][$field] = $v;
                                    if (!empty($fitRow['delimiter'])) {
                                        $tableConfArray[$ftname]['filter.']['delimiter.']['field.'][$field] = $fitRow['delimiter'];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    public function getTableVars(
        $searchFunctablename,
        &$searchTablename,
        &$searchAlias,
        &$tableAliasArray,
        &$bUseSearchboxArray,
        &$enableFieldArray
    ): void {
        if ($searchFunctablename != '') {
            $tablesObj = GeneralUtility::makeInstance('tx_ttproducts_tables');
            $tableObj = $tablesObj->get($searchFunctablename, false);
            $searchTablename = $tableObj->getTablename();
            $searchAlias = $tableObj->getAlias();

            if ($searchTablename != '' && $searchAlias != '') {
                $tableAliasArray[$searchTablename] = $searchAlias;
                $bUseSearchboxArray[$searchFunctablename] = true;
            }
            $enableFieldArray = $tableObj->getTableObj()->getEnableFieldArray();
        }
    }

    public function getWhereByFields(
        $tablename,
        $alias,
        $aliasPostfix,
        $fields,
        $sword,
        $delimiter
    ) {
        $rc = false;
        $fieldArray = GeneralUtility::trimExplode(',', $fields);
        if (isset($fieldArray) && is_array($fieldArray)) {
            $rcArray = [];
            // neu Anfang variant
            $regexpDelimiter = static::determineRegExpDelimiter($delimiter);
            // neu Ende variant

            foreach ($fieldArray as $field) {
                $rcArray[] =
                $alias . $aliasPostfix . '.' . $field . ' REGEXP ' .
                Db::quote(
                    '^([[:print:]]*[' . $regexpDelimiter . '])*(' . $sword . ')([[:print:]]*[[:blank:]]*)*([' . $regexpDelimiter . '][[:print:]]*)*$',
                                                   $tablename
                );
            }
            $rc = implode(' OR ', $rcArray);
        }

        return $rc;
    }

    public function getSearchInfo(
        $cObj,
        array $searchVars,
        $funcTablename,
        $tablename,
        &$searchboxWhere,
        &$bUseSearchboxArray,
        &$sqlTableArray,
        &$sqlTableIndex,
        &$latest
    ): void {
        $tablesObj = GeneralUtility::makeInstance('tx_ttproducts_tables');
        $cnf = GeneralUtility::makeInstance('tx_ttproducts_config');

        $paramsTableArray = $this->getParameterTable();
        $searchParamArray = [];
        $searchFieldArray = [];
        $tableAliasArray = [];
        $enableFieldArray = [];
        if (isset($searchVars['latest'])) {
            $latest = $searchVars['latest'];
        }

        $aliasPostfix = '';
        if ($sqlTableIndex) {
            $aliasPostfix = ($sqlTableIndex + 1);
        }

        if (isset($searchVars['uid'])) {
            $contentObj = $tablesObj->get('tt_content', false);
            $contentRow = $contentObj->get($searchVars['uid']);

            if (!empty($contentRow['pi_flexform'])) {
                $contentRow['pi_flexform'] = GeneralUtility::xml2array($contentRow['pi_flexform']);
                $searchObj = GeneralUtility::makeInstance('tx_ttproducts_control_search');	// fetch and store it as persistent object
                $controlConfig = $searchObj->getControlConfig($cObj, $cnf->conf, $contentRow);

                self::getTableVars(
                    $controlConfig['local_table'],
                    $searchTablename,
                    $searchAlias,
                    $tableAliasArray,
                    $bUseSearchboxArray,
                    $enableFieldArray
                );

                $delimiter = '';
                $searchboxWhere =
                $this->getWhereByFields(
                    $searchTablename,
                    $searchAlias,
                    $aliasPostfix,
                    $controlConfig['fields'],
                    $searchVars['sword'],
                    $delimiter
                );
            }
        }

        $tmpArray = [];
        $tmpArray[0] = (is_array($searchVars['local']) ? key($searchVars['local']) : $searchVars['local']);
        if (is_array($searchVars['local'])) {
            $tmpArray[0] = key($searchVars['local']);
            $localParam = current($searchVars['local']);
            if (is_array($localParam)) {
                $tmpArray[1] = key($localParam);
            } else {
                $tmpArray[1] = $localParam;
            }
        } else {
            $tmpArray[0] = $searchVars['local'];
        }
        $searchParamArray['local'] = $tmpArray[0];
        $searchParamArray['foreign'] = $searchVars['foreign'];
        $searchFieldArray['local'] = $tmpArray[1];
        $searchFieldArray['foreign'] = '';

        if (self::getPiVar($funcTablename) == $searchParamArray['local']) {
            $sqlTableArray['from'] = [];
            $sqlTableArray['join'] = [];
            $sqlTableArray['local'] = [];
            $sqlTableArray['where'] = [];

            $loopArray = ['local', 'foreign'];
            $bUseSearchboxCat = false;
            $theTable = $cnf->getTableName($paramsTableArray[$searchParamArray['local']]);

            foreach ($loopArray as $position) {
                $positionSearchVars = [];
                $foundKey = 0;

                if ($position == 'local' && isset($keyFieldArray[$searchFieldArray['local']]) && ExtensionManagementUtility::isLoaded('searchbox')) {	// Todo
                    $modelObj = GeneralUtility::makeInstance('tx_searchbox_model');

                    $fullKeyFieldArray = $modelObj->getKeyFieldArray($tablename, '', '-', $searchFieldArray['local'], '1', $tmpCount);
                } elseif (isset($fullKeyFieldArray)) {
                    unset($fullKeyFieldArray);
                }

                foreach ($searchVars as $k => $v) {
                    $searchKey = $k;
                    $searchValue = $v;
                    if (is_array($v)) {
                        $tmpK = key($v);
                        $tmpArray = current($v);
                        $searchKey .= '|' . $tmpK;
                        if (is_array($tmpArray)) {
                            $tmpK = key($tmpArray);
                            $tmpArray = current($tmpArray);
                            $searchKey .= '|' . $tmpK;
                        }
                        $searchValue = $tmpArray;
                    }

                    if ($searchKey == $positionSearchVars[$position] || (is_array($searchParamArray[$position]) && key($searchParamArray[$position]) == $k || !is_array($searchParamArray[$position]) && $searchParamArray[$position] == $k)) {
                        if (substr($searchValue, 0, 1) == '\'' && substr($searchValue, -1) == '\'') {
                            $searchValue = substr($searchValue, 1, strlen($searchValue) - 2);
                        }
                        if (isset($fullKeyFieldArray) && is_array($fullKeyFieldArray)) {
                            $tmpArray = GeneralUtility::trimExplode('|', $searchKey);

                            if ($tmpArray[1] == $searchFieldArray[$position] && isset($fullKeyFieldArray[$searchValue])) {
                                $searchValue = $fullKeyFieldArray[$searchValue];
                            }
                        }
                        $positionSearchVars[$searchKey] = $searchValue;
                        if (!$foundKey) {
                            $foundKey = $k;
                        }
                    }
                }

                if (
                    isset($searchVars[$position]) &&
                    isset($positionSearchVars) &&
                    is_array($positionSearchVars) &&
                    count($positionSearchVars) &&
                    $searchVars[$foundKey] != 'all'
                ) {
                    $positionSearchKey = key($positionSearchVars);
                    $positionSearchValue = current($positionSearchVars);
                    $partArray = GeneralUtility::trimExplode('|', $positionSearchKey);
                    $delimiter = ($partArray[2] ?? '');
                    $searchTablename = '';
                    $searchParam = $partArray[0];
                    $searchField = $partArray[1];
                    self::getTableVars(
                        $paramsTableArray[$searchParam],
                        $searchTablename,
                        $searchAlias,
                        $tableAliasArray,
                        $bUseSearchboxArray,
                        $enableFieldArray
                    );

                    if ($searchTablename != '') {
                        $field = ($searchField != '' && isset($GLOBALS['TCA'][$searchTablename]['columns'][$searchField]) ? $searchField : 'title');
                        $configArray = $GLOBALS['TCA'][$searchTablename]['columns'][$field]['config'];

                        if (isset($configArray) && is_array($configArray) || in_array($field, $enableFieldArray)) {
                            if ($configArray['eval'] == 'date') {
                                $searchboxWhere = 'YEAR(' . $searchAlias . $aliasPostfix . '.' . $field . ')=' . Db::quote($positionSearchValue, $searchTablename);
                            } else {
                                if ($delimiter != '') {
                                    if ($searchVars['query'] == 'IN') {
                                        $valueArray = [];
                                        $tmpParamArray = GeneralUtility::trimExplode(',', $positionSearchValue);
                                        foreach ($tmpParamArray as $param => $v) {
                                            if ($v != '') {
                                                $valueArray[] = Db::quote($v, $searchTablename);
                                            }
                                        }
                                        $searchboxWhereArray = [];
                                        foreach ($valueArray as $v) {
                                            $searchboxWhereArray[] = $searchAlias . $aliasPostfix . '.' . $field . ' REGEXP ' . Db::quote('.*[' . $delimiter . ']*' . $positionSearchValue . '[' . $delimiter . ']*.*', $searchTablename);
                                        }
                                        $searchboxWhere = implode(' OR ', $searchboxWhereArray);
                                        // TODO
                                    } else {
                                        $searchboxWhere =
                                        $this->getWhereByFields(
                                            $searchTablename,
                                            $searchAlias,
                                            $aliasPostfix,
                                            $field,
                                            $positionSearchValue,
                                            $delimiter
                                        );
                                    }
                                } else {
                                    if ($searchVars['query'] == 'IN') {
                                        $valueArray = [];
                                        $tmpParamArray = GeneralUtility::trimExplode(',', $positionSearchValue);
                                        foreach ($tmpParamArray as $param => $v) {
                                            if ($v != '') {
                                                $valueArray[] = $v;
                                            }
                                        }
                                        $searchboxWhereArray = [];
                                        foreach ($valueArray as $v) {
                                            $searchboxWhereArray[] = $searchAlias . $aliasPostfix . '.' . $field . ' LIKE ' . Db::quote($v . '%', $searchTablename);
                                        }
                                        $searchboxWhere = '(' . implode(' OR ', $searchboxWhereArray) . ')';
                                    } else {
                                        $searchboxWhere = $searchAlias . $aliasPostfix . '.' . $field . ' LIKE ' . Db::quote($positionSearchValue . '%', $searchTablename);
                                    }
                                }
                            }
                            $newSqlTableArray = [];
                            if ($position == 'foreign') {
                                $foreignTableInfo = $tablesObj->getForeignTableInfo($theTable, $searchFieldArray['local']);
                                $foreignTableInfo['table_field'] = $searchFieldArray['local'];
                                $tablesObj->prepareSQL($foreignTableInfo, $tableAliasArray, $aliasPostfix, $newSqlTableArray);
                            }
                            $sqlTableArray[$position][$sqlTableIndex] = $cnf->getTableName($paramsTableArray[$searchParam]);
                            if (!empty($foreignTableInfo['where'])) {
                                $sqlTableArray['where'][$sqlTableIndex] = $foreignTableInfo['where'];
                            }
                            if (isset($newSqlTableArray) && is_array($newSqlTableArray)) {
                                foreach ($sqlTableArray as $k => $tmpArray) {
                                    if (isset($newSqlTableArray[$k])) {
                                        $sqlTableArray[$k][$sqlTableIndex] = $newSqlTableArray[$k];
                                    }
                                }
                            }
                            $sqlTableIndex++;
                        }
                    }
                }
            }
        }
    }
}
