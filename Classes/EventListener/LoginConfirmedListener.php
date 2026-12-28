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

use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * Part of the tt_products (Shop System) extension.
 *
 * Processing after a login with the felogin extension. It replaces the removed
 * hook $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['felogin']['login_confirmed'].
 * The event class belongs to the optional system extension felogin.
 */
#[AsEventListener(identifier: 'tt-products/login-confirmed', event: \TYPO3\CMS\FrontendLogin\Event\LoginConfirmedEvent::class)]
final class LoginConfirmedListener
{
    public function __invoke(object $event): void
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if ($request === null) {
            return;
        }

        $typoScript = $request->getAttribute('frontend.typoscript');
        $conf = $typoScript ? ($typoScript->getSetupArray()['plugin.']['tt_products.'] ?? null) : null;
        $feUserRecord = $request->getAttribute('frontend.user')?->user ?? null;

        if (is_array($feUserRecord)) {
            \tx_ttproducts_control_memo::copySession2Feuser(null, null, $conf, $feUserRecord);
        }

        $recs = \tx_ttproducts_control_basket::getStoredRecs();

        if (is_array($recs)) {
            unset($recs['personinfo'], $recs['delivery']);
            \tx_ttproducts_control_basket::setStoredRecs($recs);
        }
    }
}
