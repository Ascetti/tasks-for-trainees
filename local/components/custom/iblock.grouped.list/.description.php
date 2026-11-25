<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
  die();
}

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

$arComponentDescription = [
  'NAME' => Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_NAME'),
  'DESCRIPTION' => Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_DESCRIPTION'),
  'CACHE_PATH' => 'Y',
  'PATH' => [
    'ID' => 'custom_components',
    'NAME' => Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_SECTION_NAME'),
  ],
];
