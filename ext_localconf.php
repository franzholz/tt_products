<?php

defined('TYPO3') || die('Access denied.');

call_user_func(function ($extensionKey): void {
    if (!defined('TT_PRODUCTS_EXT')) {
        define('TT_PRODUCTS_EXT', 'tt_products');
    }

    if (!defined('TT_PRODUCTS_SESSION')) {
        define('TT_PRODUCTS_SESSION', 'TX_TTPRODUCTS');
    }

    if (!defined('PATH_BE_TTPRODUCTS')) {
        define('PATH_BE_TTPRODUCTS', \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::extPath($extensionKey));
    }

    if (!defined('PATH_FE_TTPRODUCTS_REL')) {
        define(
            'PATH_FE_TTPRODUCTS_REL',
            \TYPO3\CMS\Core\Utility\PathUtility::stripPathSitePrefix(
                \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::extPath($extensionKey)
            )
        );
    }

    if (!defined('ADDONS_EXT')) {
        define('ADDONS_EXT', 'addons_tt_products');
    }

    if (!defined('POOL_EXT')) {
        define('POOL_EXT', 'pool');
    }

    // aliases of the upgrade wizard interfaces for TYPO3 13.4
    require_once PATH_BE_TTPRODUCTS . 'Resources/Private/Php/UpgradeWizardAliases.php';

    // The autoloader does not work in ext_localconf.php and in the folder Configuratin/TCA
    require_once PATH_BE_TTPRODUCTS . 'control/class.tx_ttproducts_control_address.php';
    require_once PATH_BE_TTPRODUCTS . 'Classes/Domain/Model/Dto/EmConfiguration.php';

    if (\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::isLoaded(POOL_EXT)) {
        $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['ext/pool/mod_main/index.php']['addClass'][] = 'EXT:' . $extensionKey . '/hooks/class.tx_ttproducts_hooks_pool.php:&tx_ttproducts_hooks_pool';
    }

    if (!defined('TT_PRODUCTS_DIV_DLOG')) {
        define('TT_PRODUCTS_DIV_DLOG', '0');	// for development error logging
    }

    if (
        \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::isLoaded('taxajax')
    ) {
        $GLOBALS['TYPO3_CONF_VARS']['FE']['taxajax_include'][$extensionKey] = \JambageCom\TtProducts\Controller\TaxajaxController::class . '::processRequest';
    }

    $extensionConfiguration = [];
    $originalConfiguration = [];

    $extensionConfiguration = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(
        \TYPO3\CMS\Core\Configuration\ExtensionConfiguration::class
    )->get($extensionKey);

    if (
        isset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey]) &&
        is_array($GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey])
    ) {
        $originalConfiguration = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey];
    }

    if (
        !isset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey]['exclude']) ||
        !is_array($GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey]['exclude'])
    ) {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey]['exclude'] = [];
    }

    if (
        isset($extensionConfiguration) && is_array(
            $extensionConfiguration
        )
    ) {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey] =
            array_merge($extensionConfiguration, $originalConfiguration);
    } elseif (!isset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey])) {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey] = [];
    }

    $extensionConfiguration = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey];

    if (isset($extensionConfiguration) && is_array($extensionConfiguration)) {
        if (
            isset($extensionConfiguration['exclude']) && is_array($extensionConfiguration['exclude'])
        ) {
            $excludeArray = [];
            foreach ($extensionConfiguration['exclude'] as $tablename => $excludefields) {
                if ($excludefields != '' && is_string($excludefields)) {
                    $excludeArray[$tablename] = \TYPO3\CMS\Core\Utility\GeneralUtility::trimExplode(',', $excludefields);
                }
            }

            if (count($excludeArray)) {
                $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey]['exclude'] = $excludeArray;
            }
        }
    }


    if (\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::isLoaded('patch10011')) {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['patch10011']['includeLibs'][$extensionKey] =
        \JambageCom\TtProducts\UserFunc\MatchCondition::class;
    }

    $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['ws_flexslider']['listAction'][$extensionKey] = 'EXT:' . $extensionKey . '/hooks/class.tx_ttproducts_ws_flexslider.php:&tx_ttproducts_ws_flexslider';

    $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['transactor']['listener'][$extensionKey] = \JambageCom\TtProducts\Hooks\TransactorListener::class;

    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['tce']['formevals'][\JambageCom\Div2007\Hooks\Evaluation\Double6::class] = '';

    // The plugins are content elements of their own (CType). The list_type sub types do not exist anymore in TYPO3 14.
    // The plugin classes are called by the USER objects of the TypoScript.
    $contentElementTypoScript = '
# Setting ' . $extensionKey . ' plugin TypoScript
plugin.tx_ttproducts_pi_int = USER_INT
plugin.tx_ttproducts_pi_int.userFunc = tx_ttproducts_pi_int->main

tt_content.tt_products_plugin =< lib.contentElement
tt_content.tt_products_plugin {
    templateName = Generic
    20 =< plugin.tt_products
}

tt_content.tt_products_pi_int =< lib.contentElement
tt_content.tt_products_pi_int {
    templateName = Generic
    20 =< plugin.tx_ttproducts_pi_int
}
';

    if (\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::isLoaded('searchbox')) {
        $contentElementTypoScript .= '
plugin.tx_ttproducts_pi_search = USER_INT
plugin.tx_ttproducts_pi_search.userFunc = tx_ttproducts_pi_search->main

tt_content.tt_products_pi_search =< lib.contentElement
tt_content.tt_products_pi_search {
    templateName = Generic
    20 =< plugin.tx_ttproducts_pi_search
}
';
    }

    \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addTypoScript(
        $extensionKey,
        'setup',
        $contentElementTypoScript,
        'defaultContentRendering'
    );

    $addressExtKey = '';

    $addressTable = tx_ttproducts_control_address::getAddressTablename($addressExtKey);

    $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey]['addressTable'] = $addressTable;

    $GLOBALS['TYPO3_CONF_VARS']['LOG']['JambageCom']['TtProducts']['Api']['writerConfiguration'][\TYPO3\CMS\Core\Log\LogLevel::WARNING] = [
        // configuration for WARNING severity, including all
        // levels with higher severity (ERROR, CRITICAL, EMERGENCY)
        // add a SyslogWriter
        \TYPO3\CMS\Core\Log\Writer\SyslogWriter::class => [],
    ];

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1613165400] = [
        'nodeName' => 'orderedProductsElement',
        'priority' => 40,
        'class' => \JambageCom\TtProducts\Form\Element\OrderedProductsElement::class,
    ];
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1613221454] = [
        'nodeName' => 'orderHtmlElement',
        'priority' => 40,
        'class' => \JambageCom\TtProducts\Form\Element\OrderHtmlElement::class,
    ];
    $excludedParameters = [
        'tt_products[sword]',
        'sword',
        'tt_products[activity][verify]',
        'tt_products[backPID]',
    ];
    $GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'] =
        array_merge($GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'], $excludedParameters);
}, 'tt_products');
