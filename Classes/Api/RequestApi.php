<?php

declare(strict_types=1);

namespace JambageCom\TtProducts\Api;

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

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

/**
 * Part of the tt_products (Shop System) extension.
 *
 * Access to the frontend data of the current request. It replaces the usage of
 * $GLOBALS['TSFE'] which does not exist anymore in TYPO3 14.
 */
class RequestApi
{
    /** keys of the header data which have been added already */
    protected static array $headerDataKeys = [];

    public static function getRequest(): ?ServerRequestInterface
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;

        return $request instanceof ServerRequestInterface ? $request : null;
    }

    public static function getPageId(): int
    {
        $request = static::getRequest();
        $pageInformation = $request?->getAttribute('frontend.page.information');
        if ($pageInformation) {
            return (int)$pageInformation->getId();
        }
        $routing = $request?->getAttribute('routing');
        if ($routing && method_exists($routing, 'getPageId')) {
            return (int)$routing->getPageId();
        }

        return 0;
    }

    /**
     * Returns the page type as number.
     */
    public static function getPageType(): int
    {
        $routing = static::getRequest()?->getAttribute('routing');
        if ($routing && method_exists($routing, 'getPageType')) {
            return (int)$routing->getPageType();
        }

        return 0;
    }

    public static function getPageRecord(): array
    {
        $pageInformation = static::getRequest()?->getAttribute('frontend.page.information');

        return $pageInformation ? $pageInformation->getPageRecord() : [];
    }

    public static function getRootLine(): array
    {
        $pageInformation = static::getRequest()?->getAttribute('frontend.page.information');

        return $pageInformation ? $pageInformation->getRootLine() : [];
    }

    public static function getPageRepository(): PageRepository
    {
        return GeneralUtility::makeInstance(PageRepository::class);
    }

    public static function getFrontendUser(): ?FrontendUserAuthentication
    {
        $frontendUser = static::getRequest()?->getAttribute('frontend.user');

        return $frontendUser instanceof FrontendUserAuthentication ? $frontendUser : null;
    }

    /**
     * Returns the record of the logged in frontend user or null if nobody is logged in.
     */
    public static function getFeUserRecord(): ?array
    {
        $user = static::getFrontendUser()?->user;

        return is_array($user) ? $user : null;
    }

    /**
     * Returns the titles of the groups of the logged in frontend user.
     *
     * @return string[] the keys are the uids of the groups
     */
    public static function getFeUserGroupTitles(): array
    {
        $aspect = GeneralUtility::makeInstance(Context::class)->getAspect('frontend.user');

        return $aspect->getGroupNames();
    }

    /**
     * Checks if the cookie of the frontend session has been sent by the browser.
     */
    public static function isSessionCookieSet(): bool
    {
        $cookieName = (string)($GLOBALS['TYPO3_CONF_VARS']['FE']['cookieName'] ?? 'fe_typo_user');
        $cookie = static::getRequest()?->getCookieParams()[$cookieName] ?? '';

        return $cookie !== '';
    }

    public static function getRemoteAddress(): string
    {
        $normalizedParams = static::getRequest()?->getAttribute('normalizedParams');

        return $normalizedParams ? $normalizedParams->getRemoteAddress() : (string)($_SERVER['REMOTE_ADDR'] ?? '');
    }

    /**
     * Returns the URL of the site including the path and a trailing slash.
     */
    public static function getSiteUrl(): string
    {
        $normalizedParams = static::getRequest()?->getAttribute('normalizedParams');

        return $normalizedParams ? $normalizedParams->getSiteUrl() : '/';
    }

    public static function getSessionData(string $key): mixed
    {
        return static::getFrontendUser()?->getKey('ses', $key);
    }

    /**
     * Stores data into the frontend user session and saves it at once.
     */
    public static function setSessionData(string $key, mixed $value, bool $store = true): void
    {
        $frontendUser = static::getFrontendUser();
        if ($frontendUser === null) {
            return;
        }
        $frontendUser->setKey('ses', $key, $value);
        if ($store) {
            $frontendUser->storeSessionData();
        }
    }

    /**
     * Returns a value of the TypoScript config array (config.*).
     */
    public static function getConfigValue(string $key, mixed $default = ''): mixed
    {
        $typoScript = static::getRequest()?->getAttribute('frontend.typoscript');
        if (!$typoScript) {
            return $default;
        }

        try {
            $config = $typoScript->getConfigArray();
        } catch (\Throwable) {
            return $default;
        }

        return $config[$key] ?? $default;
    }

    public static function translate(string $key): string
    {
        $request = static::getRequest();
        $language = $request?->getAttribute('language');
        if ($language instanceof SiteLanguage) {
            $languageService = GeneralUtility::makeInstance(LanguageServiceFactory::class)
                ->createFromSiteLanguage($language);
        } else {
            $languageService = $GLOBALS['LANG'] ?? null;
        }

        return $languageService instanceof LanguageService ? $languageService->sL($key) : $key;
    }

    /**
     * Adds header data to the page. A key is only used once.
     */
    public static function addHeaderData(string $key, string $content): void
    {
        if (isset(static::$headerDataKeys[$key])) {
            return;
        }
        static::$headerDataKeys[$key] = true;
        GeneralUtility::makeInstance(PageRenderer::class)->addHeaderData($content);
    }
}
