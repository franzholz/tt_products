<?php

declare(strict_types=1);

namespace JambageCom\TtProducts\Updates\Typo3v13;

use TYPO3\CMS\Install\Attribute\UpgradeWizard;
use TYPO3\CMS\Install\Updates\AbstractListTypeToCTypeUpdate;

/**
 * Migrates the plugins of tt_products from CType "list" with the sub type list_type
 * to their own content element types (CType).
 *
 * This wizard is only available in TYPO3 13.4. The column list_type does not exist
 * anymore in TYPO3 14. Therefore this wizard must be executed in TYPO3 13.4
 * before the upgrade to TYPO3 14.
 */
#[UpgradeWizard('ttProducts_migrateListTypeWizard')]
final class ListTypeToCTypeUpdater extends AbstractListTypeToCTypeUpdate
{
    public function getTitle(): string
    {
        return 'EXT:tt_products - Migrate the plugins from list_type to CType';
    }

    public function getDescription(): string
    {
        return 'The plugins of the shop system tt_products are now content element types of their own. '
            . 'The existing content elements of the type "General Plugin" are migrated.';
    }

    protected function getListTypeToCTypeMapping(): array
    {
        return [
            '5' => 'tt_products_plugin',
            'tt_products_pi_int' => 'tt_products_pi_int',
            'tt_products_pi_search' => 'tt_products_pi_search',
        ];
    }
}
