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

use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;

/**
 * Part of the tt_products (Shop System) extension.
 *
 * Replacement for TYPO3\CMS\Frontend\Resource\FilePathSanitizer which does not exist anymore in TYPO3 14.
 */
class FileApi
{
    /**
     * Returns the path of a file relative to the public path of the TYPO3 site.
     * Paths with EXT: are resolved to the public resource of the extension.
     * An empty string is returned if the file is not allowed or does not exist.
     */
    public static function sanitize(string $fileName): string
    {
        $fileName = trim($fileName);
        if ($fileName === '') {
            return '';
        }

        // TYPO3 13.4
        $legacyClass = \TYPO3\CMS\Frontend\Resource\FilePathSanitizer::class;
        if (class_exists($legacyClass)) {
            try {
                return (string)GeneralUtility::makeInstance($legacyClass)->sanitize($fileName);
            } catch (\Throwable) {
                return '';
            }
        }

        // TYPO3 14
        if (str_starts_with($fileName, 'EXT:')) {
            try {
                $uri = PathUtility::getSystemResourceUri($fileName, RequestApi::getRequest());

                return ltrim($uri->getPath(), '/');
            } catch (\Throwable) {
                return '';
            }
        }

        $absoluteFileName = GeneralUtility::getFileAbsFileName($fileName);
        if ($absoluteFileName === '' || !is_file($absoluteFileName)) {
            return '';
        }

        return PathUtility::stripPathSitePrefix($absoluteFileName);
    }
}
