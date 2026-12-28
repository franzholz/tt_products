<?php

declare(strict_types=1);

namespace JambageCom\TtProducts\EventListener;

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
*  This script is distributed in the hope that it will be useful,
*  but WITHOUT ANY WARRANTY; without even the implied warranty of
*  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
*  GNU General Public License for more details.
*
*  This copyright notice MUST APPEAR in all copies of the script!
***************************************************************/

use JambageCom\TtProducts\Api\ParameterApi;
use JambageCom\TtProducts\Database\Db;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent;

/**
 * Part of the tt_products (Shop System) extension.
 *
 * Sets the page title of the product single view. It replaces the removed hooks
 * $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['tslib/class.tslib_fe.php']['contentPostProc-*'].
 * It is only active if $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['tt_products']['hook.']['setPageTitle'] is set.
 */
#[AsEventListener(identifier: 'tt-products/set-page-title', event: AfterCacheableContentIsGeneratedEvent::class)]
final class PageTitleListener
{
    public function __invoke(AfterCacheableContentIsGeneratedEvent $event): void
    {
        $extensionConfiguration = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['tt_products'] ?? [];
        if (empty($extensionConfiguration['hook.']['setPageTitle'])) {
            return;
        }

        $request = $event->getRequest();
        $typoScript = $request->getAttribute('frontend.typoscript');
        $conf = $typoScript ? ($typoScript->getSetupArray()['plugin.']['tt_products.'] ?? null) : null;
        if (empty($conf['substitutePagetitle'])) {
            return;
        }

        $parameterApi = GeneralUtility::makeInstance(ParameterApi::class);
        $piVars = $parameterApi->getPiVars();
        $funcTablename = 'tt_products';
        $piVar = $parameterApi->getPiVar($funcTablename);
        $productUid = 0;

        if (is_array($piVars) && isset($piVars[$piVar])) {
            $productUid = (int)$piVars[$piVar];
        }

        if (!$productUid) {
            return;
        }

        $row = Db::selectSingleRow(
            'title,subtitle',
            $funcTablename,
            'uid=' . $productUid
        );

        if (empty($row)) {
            return;
        }

        $pageTitle = '';
        switch ((int)$conf['substitutePagetitle']) {
            case 1:
                $pageTitle = $row['title'];
                break;
            case 2:
                $pageTitle = $row['subtitle'] ?: $row['title'];
                break;
            case 12:
                $pageTitle = $row['title'] . ' / ' . $row['subtitle'];
                break;
            case 21:
                $pageTitle = $row['subtitle'] . ' / ' . $row['title'];
                break;
            case 3:
                $pageInformation = $request->getAttribute('frontend.page.information');
                $titleArray = [];
                foreach (array_reverse($pageInformation ? $pageInformation->getRootLine() : []) as $page) {
                    if (!empty($page['title'])) {
                        $titleArray[] = $page['title'];
                    }
                }
                $pageTitle = implode(' : ', $titleArray);
                break;
        }

        if ($pageTitle === '') {
            return;
        }

        $replace = static fn (string $content): string => (string)preg_replace(
            '#<title>.*</title>#',
            '<title>' . htmlspecialchars($pageTitle) . '</title>',
            $content
        );

        if (method_exists($event, 'setContent')) {
            // TYPO3 14
            $event->setContent($replace($event->getContent()));
        } else {
            // TYPO3 13
            $controller = $event->getController();
            $controller->content = $replace($controller->content);
        }
    }
}
