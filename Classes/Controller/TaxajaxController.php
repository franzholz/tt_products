<?php

namespace JambageCom\TtProducts\Controller;

/***************************************************************
*  Copyright notice
*
*  (c) 2007-2026 Kasper Skårhøj (kasperYYYY@typo3.com)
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
 * main class for taxajax
 *
 * @author  Kasper Skårhøj <kasperYYYY@typo3.com>
 * @author  Franz Holzinger <franz@ttproducts.de>
 *
 * @maintainer	Franz Holzinger <franz@ttproducts.de>
 *
 */

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Http\NullResponse;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScriptFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\RootlineUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

use JambageCom\TtProducts\Api\ParameterApi;

class TaxajaxController
{
    public function __construct(
        private readonly FrontendTypoScriptFactory $typoScriptFactory
    ) {}

    /**
     * @return ResponseInterface
     */
    public function processRequest(
        ServerRequestInterface $request
    ) {
        // ******************************************************
        // Start with tt_products
        // ******************************************************
        $typoScriptConfig = [];

        $frontendTypoScript = $request->getAttribute('frontend.typoscript');
        if ($frontendTypoScript === null || !$frontendTypoScript->hasSetup()) {
            $frontendTypoScript = $this->createFrontendTypoScript($request);
            if ($frontendTypoScript !== null) {
                $request = $request->withAttribute('frontend.typoscript', $frontendTypoScript);
                $GLOBALS['TYPO3_REQUEST'] = $request;
            }
        }
        GeneralUtility::makeInstance(ParameterApi::class)->setRequest($request);

        if ($frontendTypoScript !== null && $frontendTypoScript->hasSetup()) {
            $typoScriptConfig = $frontendTypoScript->getSetupArray();
        }

        $conf = $typoScriptConfig['plugin.'][TT_PRODUCTS_EXT . '.'] ?? null;

        if (!isset($conf)) {
            throw new \RuntimeException('Error in tt_products: No plugin setup found!', 1720723255);
        }

        $config = [];
        $config['LLkey'] = '';

        // tt_products specific parts

        // Make instance:
        $ajax = GeneralUtility::makeInstance('tx_ttproducts_ajax');
        $ajax->init();

        $SOBE = GeneralUtility::makeInstance('tx_ttproducts_db');
        $errorCode = '';
        $tmp = '';
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);
        $cObj->start([]);

        $SOBE->init($conf, $config, $request, $ajax, $tmp, $cObj, $errorCode);

        if (!empty($request->getParsedBody()['xajax'] ?? $_POST['xajax'] ?? null)) {
            $ajax->taxajax->processRequests($request);

            $SOBE->destruct();
            exit;
        }

        $SOBE->main();
        $SOBE->printContent();
        $SOBE->destruct();

        return new NullResponse();
    }

    protected function createFrontendTypoScript(ServerRequestInterface $request)
    {
        $site = $request->getAttribute('site');
        if (!$site instanceof Site) {
            return null;
        }

        $pageInformation = $request->getAttribute('frontend.page.information');
        $rootLine = $pageInformation?->getRootLine() ?? [];
        $sysTemplateRows = $pageInformation?->getSysTemplateRows() ?? [];

        if ($rootLine === []) {
            $routing = $request->getAttribute('routing');
            $pageId = (int)($request->getQueryParams()['id'] ?? 0);
            if ($pageId === 0 && is_object($routing) && method_exists($routing, 'getPageId')) {
                $pageId = (int)$routing->getPageId();
            }
            if ($pageId === 0) {
                $pageId = $site->getRootPageId();
            }

            $rootLine = GeneralUtility::makeInstance(RootlineUtility::class, $pageId)->get();
        }

        $expressionMatcherVariables = [
            'request' => $request,
            'pageId' => $rootLine[0]['uid'] ?? $site->getRootPageId(),
            'page' => $rootLine[0] ?? [],
            'fullRootLine' => $rootLine,
            'site' => $site,
            'siteLanguage' => $request->getAttribute('language') ?? $site->getDefaultLanguage(),
        ];

        $frontendTypoScript = $this->typoScriptFactory->createSettingsAndSetupConditions(
            $site,
            $sysTemplateRows,
            $expressionMatcherVariables,
            null
        );

        return $this->typoScriptFactory->createSetupConfigOrFullSetup(
            true,
            $frontendTypoScript,
            $site,
            $sysTemplateRows,
            $expressionMatcherVariables,
            '0',
            null,
            null
        );
    }
}
