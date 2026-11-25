<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
  die();
}

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

$arIblockTypes = [];
$arIblocks = [
  '' => Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_PARAM_IBLOCK_ID_ALL'),
];

$selectedIblockType = trim((string)($arCurrentValues['IBLOCK_TYPE'] ?? ''));

if (Loader::includeModule('iblock')) {
  // Список типов инфоблоков
  $dbTypes = \CIBlockType::GetList(['SORT' => 'ASC'], ['ACTIVE' => 'Y']);
  while ($arType = $dbTypes->Fetch()) {
    $typeId = (string)$arType['ID'];
    $arTypeLang = \CIBlockType::GetByIDLang($typeId, LANGUAGE_ID);
    $typeName = $arTypeLang['NAME'] ?: $typeId;
    $arIblockTypes[$typeId] = '[' . $typeId . '] ' . $typeName;
  }

  // Список инфоблоков (если выбран тип — фильтруем по нему, иначе — все активные)
  $iblockFilter = ['=ACTIVE' => 'Y'];
  if ($selectedIblockType !== '') {
    $iblockFilter['=IBLOCK_TYPE_ID'] = $selectedIblockType;
  }

  $iblockRows = IblockTable::getList([
    'select' => ['ID', 'NAME', 'IBLOCK_TYPE_ID'],
    'filter' => $iblockFilter,
    'order' => ['SORT' => 'ASC', 'NAME' => 'ASC'],
  ]);

  while ($iblock = $iblockRows->fetch()) {
    $id = (int)$iblock['ID'];
    $name = (string)$iblock['NAME'];
    $arIblocks[$id] = '[' . $id . '] ' . $name;
  }
}

$arComponentParameters = [
  'GROUPS' => [
    'BASE_SOURCE' => [
      'NAME' => Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_GROUP_BASE'),
      'SORT' => 100,
    ],
    'FILTER_SETTINGS' => [
      'NAME' => Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_GROUP_FILTER'),
      'SORT' => 200,
    ],
  ],
  'PARAMETERS' => [
    'IBLOCK_TYPE' => [
      'PARENT' => 'BASE_SOURCE',
      'NAME' => Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_PARAM_IBLOCK_TYPE'),
      'TYPE' => !empty($arIblockTypes) ? 'LIST' : 'STRING',
      'VALUES' => $arIblockTypes,
      'ADDITIONAL_VALUES' => 'Y',
      'REFRESH' => 'Y',
      'DEFAULT' => '',
    ],
    'IBLOCK_ID' => [
      'PARENT' => 'BASE_SOURCE',
      'NAME' => Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_PARAM_IBLOCK_ID'),
      'TYPE' => 'LIST',
      'VALUES' => $arIblocks,
      'ADDITIONAL_VALUES' => 'Y',
      'REFRESH' => 'N',
      'DEFAULT' => '',
    ],
    'FILTER_NAME' => [
      'PARENT' => 'FILTER_SETTINGS',
      'NAME' => Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_PARAM_FILTER_NAME'),
      'TYPE' => 'STRING',
      'DEFAULT' => '',
    ],
    'CACHE_TIME' => [
      'DEFAULT' => 3600,
    ],
  ],
];
