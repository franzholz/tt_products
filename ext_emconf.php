<?php

// Extension Manager/Repository config file for ext "tt_products".

$EM_CONF[$_EXTKEY] = [
  'title' => 'Shop System',
  'description' => 'Advanced versions for recent TYPO3 at www.ttproducts.de. Shop with listing in multiple languages, with order tracking, product variants, support for transactor extension, bill, creditpoint and voucher system.',
  'state' => 'stable',
  'version' => '2.17.0',
  'manual' => true,
  'author' => 'Franz Holzinger',
  'author_company' => 'jambage.com',
  'author_email' => 'franz@ttproducts.de',
  'category' => 'plugin',
  'autoload' => [
    'psr-4' => [
      'JambageCom\\TtProducts\\' => 'Classes',
    ],
    'classmap' => [
      'api',
      'control',
      'eid',
      'hooks',
      'lib',
      'marker',
      'model',
      'pi1',
      'pi_int',
      'pi_search',
      'view',
    ],
  ],
  'constraints' => [
    'depends' => [
        'php' => '8.2.0-8.5.99',
        'div2007' => '2.4.11-2.4.99',
        'filelist' => '13.4.0-14.3.99',
        'table' => '1.0.1-1.0.99',
        'tsparser' => '1.0.0-1.0.99',
        'typo3' => '13.4.0-14.3.99',
    ],
    'conflicts' => [
    ],
    'suggests' => [
      'addons_em' => '0.9.0-0.0.0',
      'static_info_tables' => '',
      'static_info_tables_taxes' => '0.7.0-0.8.99',
      'taxajax' => '1.4.0-0.0.0',
    ],
  ],
];
