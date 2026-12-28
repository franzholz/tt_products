<?php

declare(strict_types=1);

/*
 * Compatibility for the upgrade wizard API:
 * TYPO3 14 moved the interfaces to the namespace TYPO3\CMS\Core\Upgrades.
 * TYPO3 13.4 only knows them in TYPO3\CMS\Install\Updates. The wizards of
 * tt_products are written against the new names, so they are aliased on 13.
 */
(static function (): void {
    $aliases = [
        'UpgradeWizardInterface',
        'ChattyInterface',
        'ConfirmableInterface',
        'Confirmation',
        'DatabaseUpdatedPrerequisite',
    ];

    foreach ($aliases as $name) {
        $new = 'TYPO3\\CMS\\Core\\Upgrades\\' . $name;
        $old = 'TYPO3\\CMS\\Install\\Updates\\' . $name;

        if (
            !interface_exists($new) &&
            !class_exists($new) &&
            (interface_exists($old) || class_exists($old))
        ) {
            class_alias($old, $new);
        }
    }
})();
