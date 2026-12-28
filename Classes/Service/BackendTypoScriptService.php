<?php

declare(strict_types=1);

namespace JambageCom\TtProducts\Service;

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

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Site\Entity\NullSite;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\TypoScript\IncludeTree\SysTemplateRepository;
use TYPO3\CMS\Core\TypoScript\IncludeTree\SysTemplateTreeBuilder;
use TYPO3\CMS\Core\TypoScript\IncludeTree\Traverser\IncludeTreeTraverser;
use TYPO3\CMS\Core\TypoScript\IncludeTree\Visitor\IncludeTreeAstBuilderVisitor;
use TYPO3\CMS\Core\TypoScript\IncludeTree\Visitor\IncludeTreeSetupConditionConstantSubstitutionVisitor;
use TYPO3\CMS\Core\TypoScript\Tokenizer\LossyTokenizer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\RootlineUtility;

/**
 * Part of the tt_products (Shop System) extension.
 *
 * Provides the TypoScript setup of a page in the backend. It replaces the removed class TemplateService.
 *
 * Limitation: All conditions are treated like they would be fulfilled because there is no frontend request
 * in the backend. The constants are substituted.
 */
#[Autoconfigure(public: true)]
final class BackendTypoScriptService
{
    public function __construct(
        private readonly SysTemplateRepository $sysTemplateRepository,
        private readonly SysTemplateTreeBuilder $treeBuilder,
        private readonly LossyTokenizer $tokenizer,
        private readonly IncludeTreeTraverser $traverser,
        private readonly ContainerInterface $container
    ) {}

    public function getSetup(int $pageId, ?ServerRequestInterface $request = null): array
    {
        $rootLine = GeneralUtility::makeInstance(RootlineUtility::class, $pageId)->get();
        $rows = $this->sysTemplateRepository->getSysTemplateRowsByRootline($rootLine, $request);
        if ($rows === []) {
            return [];
        }

        try {
            $site = GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId($pageId);
        } catch (SiteNotFoundException) {
            $site = new NullSite();
        }

        // constants
        $constantsTree = $this->treeBuilder->getTreeBySysTemplateRowsAndSite('constants', $rows, $this->tokenizer, $site);
        $constantsVisitor = $this->container->get(IncludeTreeAstBuilderVisitor::class);
        $this->traverser->traverse($constantsTree, [$constantsVisitor]);
        $flatConstants = $constantsVisitor->getAst()->flatten();

        // setup
        $setupTree = $this->treeBuilder->getTreeBySysTemplateRowsAndSite('setup', $rows, $this->tokenizer, $site);
        $substitutionVisitor = $this->container->get(IncludeTreeSetupConditionConstantSubstitutionVisitor::class);
        $substitutionVisitor->setFlattenedConstants($flatConstants);
        $setupVisitor = $this->container->get(IncludeTreeAstBuilderVisitor::class);
        $setupVisitor->setFlatConstants($flatConstants);
        $this->traverser->traverse($setupTree, [$substitutionVisitor, $setupVisitor]);

        return $setupVisitor->getAst()->toArray();
    }
}
