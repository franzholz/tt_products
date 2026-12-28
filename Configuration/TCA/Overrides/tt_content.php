<?php

declare(strict_types=1);

defined('TYPO3') || die('Access denied.');

use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/*
 * The plugins are registered as content elements (CType). The sub type list_type
 * has been removed in TYPO3 14. The CType registration is also possible in TYPO3 13.4.
 * The signature of addPlugin() differs between both versions.
 */
call_user_func(static function (string $extensionKey): void {
    $languageSubpath = '/Resources/Private/Language/';
    $isTypo3v14 = GeneralUtility::makeInstance(Typo3Version::class)->getMajorVersion() >= 14;

    $plugins = [
        'plugin' => [
            'label' => 'LLL:EXT:' . $extensionKey . $languageSubpath . 'locallang_db.xlf:tt_content.list_type_pi1',
            'flexform' => 'flexform_ds_pi1.xml',
        ],
        'pi_int' => [
            'label' => 'LLL:EXT:' . $extensionKey . $languageSubpath . 'PiInt/locallang_db.xlf:tt_content.list_type_pi_int',
            'flexform' => 'flexform_ds_pi_int.xml',
        ],
    ];

    if (ExtensionManagementUtility::isLoaded('searchbox')) {
        $plugins['pi_search'] = [
            'label' => 'LLL:EXT:' . $extensionKey . $languageSubpath . 'PiSearch/locallang_db.xlf:tt_content.list_type_pi_search',
            'flexform' => 'flexform_ds_pi_search.xml',
        ];
    }

    foreach ($plugins as $key => $plugin) {
        $cType = $extensionKey . '_' . $key;
        $flexForm = 'FILE:EXT:' . $extensionKey . '/Configuration/FlexForms/' . $plugin['flexform'];
        $item = [
            'label' => $plugin['label'],
            'value' => $cType,
            'icon' => 'tt-products-wizard',
            'group' => 'plugins',
        ];

        if ($isTypo3v14) {
            ExtensionManagementUtility::addPlugin($item, $flexForm);
        } else {
            ExtensionManagementUtility::addPlugin($item, 'CType', $extensionKey);
            $GLOBALS['TCA']['tt_content']['types'][$cType]['columnsOverrides']['pi_flexform']['config']['ds'] = $flexForm;
            ExtensionManagementUtility::addToAllTCAtypes(
                'tt_content',
                '--div--;core.form.tabs:plugin, pi_flexform',
                $cType,
                'after:palette:headers'
            );
        }

        // the layout field is not used by the plugins
        $GLOBALS['TCA']['tt_content']['types'][$cType]['showitem'] = preg_replace(
            '/(^|,)\s*layout\s*(,|$)/',
            '$1$2',
            (string)($GLOBALS['TCA']['tt_content']['types'][$cType]['showitem'] ?? '')
        );
    }
}, 'tt_products');
