<?php

declare(strict_types=1);

use JambageCom\TtProducts\Controller\Module\ToolsController;

/*
 * The former sub modules of the module "web_func" do not exist anymore in TYPO3 13 and 14.
 * The wizards are now one backend module of its own below the module "Web".
 */
return [
    'web_ttproducts' => [
        'parent' => 'web',
        'position' => ['after' => 'web_info'],
        'access' => 'admin',
        'path' => '/module/web/tt-products',
        'iconIdentifier' => 'tt-products-wizard',
        'labels' => [
            'title' => 'LLL:EXT:tt_products/Resources/Private/Language/locallang.xlf:module.title',
            'description' => 'LLL:EXT:tt_products/Resources/Private/Language/locallang.xlf:module.description',
            'shortDescription' => 'LLL:EXT:tt_products/Resources/Private/Language/locallang.xlf:module.title',
        ],
        'routes' => [
            '_default' => [
                'target' => ToolsController::class . '::handleRequest',
            ],
        ],
    ],
];
