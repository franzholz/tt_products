<?php

declare(strict_types=1);

namespace JambageCom\TtProducts\Controller\Module;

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

use JambageCom\TtProducts\Utility\CreateLanguagesUtility;
use JambageCom\TtProducts\Utility\ImportFalUtility;
use JambageCom\TtProducts\Utility\MoveItemsUtility;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Part of the tt_products (Shop System) extension.
 *
 * Backend module with the wizards which have been sub modules of "web_func":
 * move items, create records in alternative languages and import images into the FAL.
 */
#[AsController]
final class ToolsController
{
    private const ACTIONS = [
        'move' => [
            'languageFile' => 'Modfunc/locallang_modfunc1.xlf',
            'menuLabel' => 'moduleFunction.tx_ttproducts_modfunc1',
        ],
        'languages' => [
            'languageFile' => 'Modfunc/locallang_modfunc2.xlf',
            'menuLabel' => 'moduleFunction.tx_ttproducts_modfunc2',
        ],
        'fal' => [
            'languageFile' => 'Modfunc/locallang_modfunc3.xlf',
            'menuLabel' => 'moduleFunction.tx_ttproducts_modfunc3',
        ],
    ];

    private const LANGUAGE_PATH = 'LLL:EXT:tt_products/Resources/Private/Language/';

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly UriBuilder $uriBuilder
    ) {}

    public function handleRequest(ServerRequestInterface $request): ResponseInterface
    {
        $queryParams = $request->getQueryParams();
        $body = $request->getParsedBody();
        $body = is_array($body) ? $body : [];

        $id = (int)($body['id'] ?? $queryParams['id'] ?? 0);
        $action = (string)($body['action'] ?? $queryParams['action'] ?? 'move');
        if (!isset(self::ACTIONS[$action])) {
            $action = 'move';
        }
        $execute = $request->getMethod() === 'POST' && !empty($body['execute']);

        $languageFile = self::LANGUAGE_PATH . self::ACTIONS[$action]['languageFile'] . ':';

        $assigns = [
            'id' => $id,
            'action' => $action,
            'LLPrefix' => $languageFile,
            'menu' => $this->getMenu($id, $action),
            'formAction' => (string)$this->uriBuilder->buildUriFromRoute('web_ttproducts', ['id' => $id, 'action' => $action]),
            'finished' => false,
            'information' => '',
            'move' => ['destination' => '', 'age' => ''],
        ];

        if ($id > 0 && $execute) {
            $assigns['finished'] = true;
            $assigns['information'] = match ($action) {
                'languages' => $this->createLanguages($id),
                'fal' => $this->importFal($id),
                default => $this->moveItems($id, is_array($body['move'] ?? null) ? $body['move'] : []),
            };
        }

        $moduleTemplate = $this->moduleTemplateFactory->create($request);
        $moduleTemplate->setTitle($this->translate(self::LANGUAGE_PATH . 'locallang.xlf:module.title'));
        $moduleTemplate->assignMultiple($assigns);

        return $moduleTemplate->renderResponse('Tools/Wizard');
    }

    protected function getMenu(int $id, string $currentAction): array
    {
        $menu = [];
        foreach (self::ACTIONS as $action => $configuration) {
            $menu[] = [
                'title' => $this->translate(self::LANGUAGE_PATH . 'locallang.xlf:' . $configuration['menuLabel']),
                'uri' => (string)$this->uriBuilder->buildUriFromRoute('web_ttproducts', ['id' => $id, 'action' => $action]),
                'active' => $action === $currentAction,
            ];
        }

        return $menu;
    }

    protected function moveItems(int $id, array $move): string
    {
        $file = self::LANGUAGE_PATH . self::ACTIONS['move']['languageFile'] . ':';
        if (!isset($move['destination'], $move['age'])) {
            return $this->translate($file . 'nothing');
        }

        $infoArray = [];
        $moveItems = GeneralUtility::makeInstance(MoveItemsUtility::class);
        $result = $moveItems->moveAll($infoArray, $id, (int)$move['destination'], (int)$move['age']);
        if (!$result) {
            return $this->translate($file . 'nothing');
        }

        $information = '';
        foreach (['tt_products', 'tt_products_articles'] as $table) {
            $count = (int)($infoArray['rows'][$table] ?? 0);
            if ($count > 0) {
                $information .= sprintf(
                    $this->translate($file . 'moved_table'),
                    $count,
                    $this->translate(self::LANGUAGE_PATH . 'locallang_db.xlf:' . $table)
                ) . '<br>';
            }
        }

        return $information !== '' ? $information : $this->translate($file . 'nothing_moved');
    }

    protected function createLanguages(int $id): string
    {
        $file = self::LANGUAGE_PATH . self::ACTIONS['languages']['languageFile'] . ':';
        $infoArray = [];
        $errorLanguageCodeArray = [];
        $createLanguages = GeneralUtility::makeInstance(CreateLanguagesUtility::class);
        $result = $createLanguages->createAll($infoArray, $errorLanguageCodeArray, $id);
        $information = '';

        if ($result) {
            foreach (['tt_products_texts'] as $table) {
                $count = (int)($infoArray['rows'][$table] ?? 0);
                if ($count > 0) {
                    $information .= sprintf(
                        $this->translate($file . 'created_table'),
                        $count,
                        $this->translate(self::LANGUAGE_PATH . 'locallang_db.xlf:' . $table)
                    ) . '<br>';
                }
            }

            return $information !== '' ? $information : $this->translate($file . 'no_alternative_product');
        }

        foreach ($errorLanguageCodeArray as $codeArray) {
            $code = $codeArray['code'] ?? '';
            $parameter = $codeArray['parameter'] ?? '';
            if ($code === 'no_texts') {
                $information .= $this->translate($file . $code);
            } elseif ($code === 'no_alternative_product') {
                $information .= sprintf($this->translate($file . $code), htmlspecialchars((string)$parameter));
            }
        }

        return $information;
    }

    protected function importFal(int $id): string
    {
        $file = self::LANGUAGE_PATH . self::ACTIONS['fal']['languageFile'] . ':';
        $infoArray = [];
        $result = ImportFalUtility::importAll($infoArray, $id);
        $number = 0;
        if (is_array($infoArray)) {
            foreach ($infoArray as $count) {
                $number += is_numeric($count) ? (int)$count : 0;
            }
        }

        return $result ? sprintf($this->translate($file . 'imported_number'), $number) : '';
    }

    protected function translate(string $key): string
    {
        $languageService = $GLOBALS['LANG'] ?? null;

        return $languageService instanceof LanguageService ? $languageService->sL($key) : $key;
    }
}
