<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * The wizard for the migration of list_type to CType only works in TYPO3 13.4
 * because it needs a class which does not exist in TYPO3 14.
 */
return static function (ContainerConfigurator $containerConfigurator, ContainerBuilder $containerBuilder): void {
    if (!class_exists(\TYPO3\CMS\Install\Updates\AbstractListTypeToCTypeUpdate::class)) {
        return;
    }

    $services = $containerConfigurator->services();
    $services
        ->defaults()
        ->autowire()
        ->autoconfigure()
        ->private();
    $services->load('JambageCom\\TtProducts\\Updates\\Typo3v13\\', __DIR__ . '/../Classes/Updates/Typo3v13/');
};
