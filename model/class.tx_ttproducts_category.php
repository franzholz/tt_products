<?php
/***************************************************************
*  Copyright notice
*
*  (c) 2012-2026 Franz Holzinger (franz@ttproducts.de)
*  All rights reserved
*
*  This script is part of the TYPO3 project. The TYPO3 project is
*  free software; you can redistribute it and/or modify
*  it under the terms of the GNU General Public License as published by
*  the Free Software Foundation; either version 2 of the License or
*  (at your option) any later version.
*
*  The GNU General Public License can be found at
*  http://gnu.org.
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
 * functions for the category
 *
 * @author  Franz Holzinger <franz@ttproducts.de>
 *
 * @maintainer	Franz Holzinger <franz@ttproducts.de>
 *
 *
 */
use JambageCom\Div2007\Utility\ExtensionUtility;
use JambageCom\Div2007\Utility\TableUtility;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;
use JambageCom\TtProducts\Database\Db;
use JambageCom\TtProducts\Api\RequestApi;

class tx_ttproducts_category extends tx_ttproducts_category_base
{
    public $tt_products_email;	// object of the type TableDb
    public $tableconf;
    protected $tableAlias = 'cat';

    /**
     * initialization with table object and language table.
     */
    public function init(
        $funcTablename
    ): bool {
        $tablename = $funcTablename;

        $result = parent::init($funcTablename);

        if ($result) {
            $cnf = GeneralUtility::makeInstance('tx_ttproducts_config');
            $this->tableconf = $cnf->getTableConf($funcTablename);
            $tableObj = $this->getTableObj();
            if (isset($GLOBALS['TCA'][$tableObj->getName()]['columns']['sorting'])) {
                $tableObj->addDefaultFieldArray(['sorting' => 'sorting']);
            }
            $tablename = $this->getTablename();
            $tableObj->setTCAFieldArray($tablename);

            if (ExtensionManagementUtility::isLoaded('mbi_products_categories')) {
                $extensionInfo = ExtensionUtility::getExtensionInfo('mbi_products_categories');
                if (version_compare($extensionInfo['version'], '0.5.0', '>=')) {
                    $tableDesc = $cnf->getTableDesc($funcTablename);
                    $tablesObj = GeneralUtility::makeInstance('tx_ttproducts_tables');
                    $funcTablenameArray = GeneralUtility::trimExplode(',', $tableDesc['leafFuncTables']);
                    $prodFuncTablename = $funcTablenameArray[0];
                    if (!$prodFuncTablename) {
                        $prodFuncTablename = 'tt_products';
                    }
                    $prodOb = $tablesObj->get($prodFuncTablename, false);
                    $prodTableDesc = $cnf->getTableDesc($prodFuncTablename);
                    $prodtablename = $prodOb->getTablename();
                    $categoryField = ($prodTableDesc['category'] ?? 'category');
                    $rcArray = TableUtility::getForeignTableInfo($prodtablename, $categoryField);
                    $this->setMMTablename($rcArray['mmtable']);
                }
            }

            $parentField = '';
            if ($funcTablename == 'tt_products_cat') {
                $parentField = 'parent_category';
            } elseif ($funcTablename == 'tx_dam_cat') {
                $parentField = 'parent_id';
            }

            if (ExtensionManagementUtility::isLoaded('mbi_products_categories')) {
                $this->parentField = $parentField;
                if ($funcTablename == 'tt_products_cat') {
                    $this->referenceField = 'reference_category';
                }
            }

            if ($this->bUseLanguageTable($this->tableconf) && ($funcTablename == 'tt_products_cat')) {
                $this->getTableObj()->setLanguage($this->config['LLkey']);
                $langTable = 'tt_products_cat_language'; // TODO: DAM alternative language
                $tableObj->setLangName($langTable);
                $tableObj->setTCAFieldArray($this->getTableObj()->langname);
            }

            if (isset($this->tableconf['language.']) && isset($this->tableconf['language.']['type']) && $this->tableconf['language.']['type'] == 'csv' && isset($this->tableconf['language.']['file'])) {
                $tableObj->initLanguageFile($this->tableconf['language.']['file']);
            }

            if (isset($this->tableconf['language.']) && isset($this->tableconf['language.']['marker.'])) {
                $tableObj->initMarkerFile($this->tableconf['language.']['marker.']['file']);
            }
        }

        return $result;
    } // init

    public function getRootCat()
    {
        $result = '';
        $funcTablename = $this->getFuncTablename();
        if ($funcTablename == 'tt_products_cat') {
            $result = $this->conf['rootCategoryID'] ?? '';
        } elseif ($funcTablename == 'tx_dam_cat') {
            $result = $this->conf['rootDAMCategoryID'] ?? '';
        }

        if ($result == '') {
            $result = '0';
        }

        return $result;
    }

    public function getAllChildCats(
        $pid,
        $orderBy,
        $category = 0
    ) {
        $rowArray = [];
        if ($this->parentField != '') {
            $where = $this->parentField . '=' . intval($category);
            $rowArray = $this->get('', $pid, false, $where, '', $orderBy, '', 'uid');
        }

        $resultArray = [];
        $result = '';
        if (isset($rowArray) && is_array($rowArray)) {
            foreach ($rowArray as $row) {
                $resultArray[] = $row['uid'];
            }
            $result = implode(',', $resultArray);
        }

        return $result;
    }

    public function getRootline(
        $rootArray,
        $uid,
        $pid
    ) {
        $bRootfound = false;
        $rc = [];

        if (
            $uid &&
            $this->parentField != ''
        ) {
            $tableObj = $this->getTableObj();
            $rc = $rowArray = $this->get($uid . ' ', $pid, false);
            $orderBy = $this->tableconf['orderBy'] ?? '';
            $uidArray = GeneralUtility::trimExplode(',', (string)$uid);

            foreach ($uidArray as $actUid) {
                if (!in_array($actUid, $rootArray)) {
                    $iCount = 0;
                    $parent = 0;
                    $row = $rowArray[$actUid] ?? null;

                    while (
                        is_array($row) &&
                        ($parent = $row[$this->parentField] ?? 0) &&
                        ($iCount < 500)
                    ) {
                        $where = 'uid = ' . $parent;
                        $where .= ($pid ? ' AND pid IN (' . $pid . ')' : '');
                        $where .= $tableObj->enableFields();

                        $res =
                            $tableObj->exec_SELECTquery(
                                '*',
                                $where,
                                '',
                                Db::stripOrderBy($orderBy)
                            );
                        $row = $res->fetchAssociative();
                        $res->free();
                        if ($row) {
                            $rc[$parent] = $row;
                        }

                        if (in_array($parent, $rootArray)) {
                            $bRootfound = true;
                            break;
                        }
                        $iCount++;
                    }

                    if (!$parent || in_array($parent, $rootArray)) {
                        $bRootfound = true;
                        break;
                    }
                } else {
                    $bRootfound = true;
                }
                if ($bRootfound) {
                    break;
                }
            }
        }

        if (!$bRootfound) {
            $rc = [];
        }

        return $rc;
    }

    public function getRelated(
        $rootUids,
        $currentCat,
        $pid = 0,
        $orderBy = ''
    ) {
        $bUseReference = false;
        $relatedArray = [];
        $uidArray = $rootArray = GeneralUtility::trimExplode(',', (string)$rootUids);
        $tableObj = $this->getTableObj();
        if ($tableObj->needsInit()) {
            $tableObj->init($this->cObj, $this->getFuncTablename());
        }
        $rootLine = $this->getRootline($uidArray, $currentCat, $pid);

        if (empty($rootLine)) {
            $rootLine = [];
        }

        foreach ($rootLine as $k => $row) {
            if (!in_array($k, $uidArray)) {
                $uidArray[] = $k;
            }
        }

        $labelFieldname = $this->getLabelFieldname();
        foreach ($uidArray as $uid) {
            if (
                MathUtility::canBeInterpretedAsInteger($uid)
            ) {
                $row = $this->get($uid, $pid, in_array($uid, $rootArray), '', '', $orderBy);

                if (
                    is_array($row) &&
                    $this->referenceField != '' &&
                    !empty($row[$this->referenceField])
                ) {
                    $bUseReference = true;
                }

                $relatedArray[$uid] = $row;

                if (isset($rootLine[$uid]) || $uid == 0) {
                    if ($this->parentField) {
                        $where = $this->parentField . '=' . intval($uid);
                    } else {
                        $where = '1=1';
                    }
                    $where .= $tableObj->enableFields();

                    $res = $tableObj->exec_SELECTquery(
                        '*',
                        $where,
                        '',
                        Db::stripOrderBy($orderBy)
                    );

                    if ($res !== false) {
                        while ($row = $res->fetchAssociative()) {
                            if (
                                is_array($tableObj->langArray) &&
                                !empty($tableObj->langArray[$row[$labelFieldname]])
                            ) {
                                $row[$labelFieldname] = $tableObj->langArray[$row[$labelFieldname]];
                            }
                            $this->dataArray[$row['uid']] = $row;
                            $relatedArray[$row['uid']] = $row;

                            if (
                                $this->referenceField != '' &&
                                !empty($row[$this->referenceField])
                            ) {
                                $bUseReference = true;
                            }
                        }
                        $res->free();
                    }
                }
            }
        }
        foreach ($rootLine as $k => $row) {
            $relatedArray[$k] = $row;
        }

        if ($bUseReference && count($relatedArray)) { // remove copies of the referenced category
            $finalUidKeyArray = [];
            $fixedRelatedArray = [];
            foreach ($relatedArray as $uid => $row) {
                if (is_array($row) && !empty($row[$this->referenceField])) {
                    $uid = $row[$this->referenceField];
                    $row['uid'] = $uid;
                    unset($row[$this->referenceField]);
                }
                $finalUidKeyArray[$uid] = 1;
                if (!isset($fixedRelatedArray[$uid])) {
                    $fixedRelatedArray[$uid] = $row;
                }
            }
            $relatedArray = $fixedRelatedArray;
        }

        return $relatedArray;
    }
    public function getRowFromTitle($title)
    {
        $rc = $this->titleArray[$title] ?? null;
        if (!is_array($rc)) {
            $tableObj = $this->getTableObj();

            $where = '1=1 ' . $tableObj->enableFields();
            $where .= ' AND title=' . Db::quote($title, $tableObj->name);
            $res = $tableObj->exec_SELECTquery('*', $where);
            $row = $res->fetchAssociative();
            $res->free();
            $rc = $this->titleArray[$title] = $row;
        }

        return $rc;
    }

    public function getParent(
        $uid = '0',
        $pid = 0,
        $bStore = true,
        $where_clause = '',
        $groupBy = '',
        $orderBy = '',
        $limit = '',
        $fields = '',
        $bCount = false,
        $aliasPostfix = ''
    ) {
        $result = false;

        $row = $this->get(
            $uid,
            $pid,
            $bStore,
            $where_clause,
            $groupBy,
            $orderBy,
            $limit,
            $fields,
            $bCount,
            $aliasPostfix
        );
        if (
            isset($row) &&
            is_array($row) &&
            isset($row[$this->parentField])
        ) {
            $result =
                $this->get(
                    $row[$this->parentField],
                    $pid,
                    $bStore,
                    $where_clause,
                    $groupBy,
                    $orderBy,
                    $limit,
                    $fields,
                    $bCount,
                    $aliasPostfix
                );
        }

        return $result;
    }

    public function getRowCategory($row)
    {
        $rc = $row['category'] ?? null;

        return $rc;
    }

    public function getRowPid($row)
    {
        $rc = $row['pid'] ?? null;

        return $rc;
    }

    public function getParamDefault(
        $theCode,
        $cat
    ) {
        if (!$cat) {
            $cnf = GeneralUtility::makeInstance('tx_ttproducts_config');
            $catConfig = '';

            if ($this->getFuncTablename() == 'tt_products_cat') {
                $cat = $cnf->conf['defaultCategoryID'] ?? '';
                $catConfig = $cnf->config['defaultCategoryID'] ?? '';
            }

            if ($this->getFuncTablename() == 'tx_dam_cat') {
                $cat = $cnf->conf['defaultDAMCategoryID'] ?? '';
                $catConfig = $cnf->config['defaultDAMCategoryID'] ?? '';
            }

            if (strlen((string)$catConfig)) {
                if (strlen((string)$cat)) {
                    $cat .= ',' . $catConfig;
                } else {
                    $cat = $catConfig;
                }
            }
        }

        if ($cat) {
            $tableConf = $this->getTableConf($theCode);
            $catArray = GeneralUtility::intExplode(',', (string)$cat);
            $catArray = array_unique($catArray);

            if (
                !empty($tableConf['special.']) &&
                isset($tableConf['special.']['all']) &&
                (
                    MathUtility::canBeInterpretedAsInteger($tableConf['special.']['all']) &&
                    in_array($tableConf['special.']['all'], $catArray) ||
                    $tableConf['special.']['all'] == 'all'
                )
            ) {
                $cat = '';	// no filter shall be used
            } elseif (
                !empty($tableConf['special.']) &&
                isset($tableConf['special.']['no']) &&
                MathUtility::canBeInterpretedAsInteger($tableConf['special.']['no']) &&
                in_array($tableConf['special.']['no'], $catArray)
            ) {
                $cat = '0';	// no products shall be shown
            } else {
                $cat = implode(',', $catArray);
            }
        }

        return $cat;
    }

    public function getChildUidArray($uid)
    {
        $rcArray = [];

        return $rcArray;
    }

    /**
     * Getting all sub categories from internal array
     * This must be overwritten by other classes who support multiple categories
     * getPrepareCategories must have been called before.
     */
    public function getSubcategories($row)
    {
        return [];
    }

    public function getRelationArray(
        $dataArray,
        $excludeCats = '',
        $rootUids = '',
        $allowedCats = ''
    ) {
        $relationArray = [];
        $rootArray = GeneralUtility::trimExplode(',', (string)$rootUids);
        $catArray = GeneralUtility::trimExplode(',', (string)$allowedCats);
        $excludeArray = GeneralUtility::trimExplode(',', (string)$excludeCats);
        foreach ($excludeArray as $cat) {
            $excludeKey = array_search($cat, $catArray);
            if ($excludeKey !== false) {
                unset($catArray[$excludeKey]);
            }
        }

        if (is_array($dataArray) && !empty($dataArray)) {
            foreach ($dataArray as $row) {	// separate loop to keep the sorting order
                if (!empty($row)) {
                    $relationArray[$row['uid']] = [];
                }
            }

            foreach ($dataArray as $row) {
                $uid = 0;
                if (!empty($row)) {
                    $uid = $row['uid'];
                }
                if (
                    (!$uid) ||
                    (
                        $allowedCats &&
                        !in_array($uid, $catArray)
                    ) ||
                    (
                        $excludeCats &&
                        in_array($uid, $excludeArray)
                    )
                ) {
                    continue;
                }
                foreach ($row as $field => $value) {
                    $relationArray[$uid][$field] = $value;
                }

                $parentId = '';
                if ($this->parentField != '' && isset($row[$this->parentField])) {
                    $parentId = $row[$this->parentField];
                }

                if (
                    (!$parentId) ||
                    (
                        $allowedCats &&
                        !in_array($parentId, $catArray)
                    ) ||
                    (
                        $excludeCats &&
                        in_array($parentId, $excludeArray)
                    )
                ) {
                    $parentId = 0;
                }

                $relationArray[$uid]['parent_category'] = $parentId;

                if (
                    $parentId &&
                    isset($dataArray[$parentId]) &&
                    !in_array($uid, $rootArray) &&
                    !in_array($parentId, $excludeArray)
                ) {
                    if (
                        !isset($relationArray[$parentId]['child_category'])
                    ) {
                        $relationArray[$parentId]['child_category'] = [];
                    }
                    $relationArray[$parentId]['child_category'][] = (int)$uid;
                }
            }
        }

        return $relationArray;
    }

    // returns the Path of all categories above, separated by '/'
    public function getPath($uid)
    {
        $rc = '';

        return $rc;
    }

    public function getFirstDiscount(
        $discount,
        $bDiscountDisable,
        $cat,
        $pid = 0
    ) {
        $result = 0;

        if (!$bDiscountDisable) {
            if ($discount > 0) {
                $result = $discount;
            } else {
                $rootCat = $this->getRootCat();
                $rootArray = GeneralUtility::trimExplode(',', (string)$rootCat);
                $rootLine = $this->getRootline($rootArray, $cat, $pid);

                if (is_array($rootLine) && count($rootLine)) {
                    foreach ($rootLine as $catFromLine => $catRow) {
                        if (!empty($catRow['discount_disable'])) {
                            $result = 0;
                            break;
                        }

                        if (($catRow['discount'] ?? 0) > 0) {
                            $result = $catRow['discount'];
                            break;
                        }
                    }
                }
            }
        }

        return $result;
    }

    public function getMaxDiscount(
        $discount,
        $bDiscountDisable,
        $catArray,
        $pid = 0
    ) {
        $maxDiscount = 0;

        if (!$bDiscountDisable) {
            $maxDiscount = floatval($discount);
            $rootCat = $this->getRootCat();
            $rootArray = GeneralUtility::trimExplode(',', (string)$rootCat);

            foreach ($catArray as $cat) {
                $rootLine = $this->getRootline($rootArray, $cat, $pid);

                if (is_array($rootLine) && count($rootLine)) {
                    foreach ($rootLine as $catFromLine => $catRow) {
                        if ($maxDiscount < ($catRow['discount'] ?? 0)) {
                            $maxDiscount = $catRow['discount'];
                        }
                    }
                }
            }
        }

        return $maxDiscount;
    }
}
