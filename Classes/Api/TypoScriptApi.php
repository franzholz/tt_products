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

use TYPO3\CMS\Core\TypoScript\TypoScriptStringFactory;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Part of the tt_products (Shop System) extension.
 *
 * Replacement for the removed TypoScriptParser class.
 */
class TypoScriptApi
{
    /**
     * Parses TypoScript code and merges the result over an existing setup array.
     * The operators of the TypoScript are applied to the parsed code only and not to the existing setup.
     */
    public static function mergeSetup(array $setup, string $typoScript): array
    {
        if (trim($typoScript) === '') {
            return $setup;
        }

        $name = 'ttProducts-' . strtr(md5($typoScript), '0123456789', 'ghijklmnop');
        $rootNode = GeneralUtility::makeInstance(TypoScriptStringFactory::class)
            ->parseFromStringWithIncludes($name, $typoScript);
        ArrayUtility::mergeRecursiveWithOverrule($setup, $rootNode->toArray());

        return $setup;
    }
}
