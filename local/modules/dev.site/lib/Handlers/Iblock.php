<?php

namespace Only\Site\Handlers;

use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;

class Iblock
{
  public const LOG_IBLOCK_CODE = 'LOG';
  /**
   * true - при повторном событии обновляем существующий элемент лога (если найден), иначе создаём новый.
   * false - всегда добавляем новый элемент лога.
   */
  public const UPDATE_EXISTING_LOG = true;

  public static function addLog(&$arFields): void
  {
    if (!Loader::includeModule('iblock')) {
      return;
    }

    $sourceIblockId = (int)($arFields['IBLOCK_ID'] ?? 0);
    $elementId = (int)($arFields['ID'] ?? 0);
    if ($sourceIblockId <= 0 || $elementId <= 0) {
      return;
    }

    // Получаем данные исходного инфоблока и исключаем сам инфоблок LOG во избежание цикла
    $sourceIblock = IblockTable::getList([
      'select' => ['ID', 'NAME', 'CODE'],
      'filter' => ['=ID' => $sourceIblockId],
      'limit' => 1,
    ])->fetch();

    if (!$sourceIblock) {
      return;
    }

    $sourceCode = (string)($sourceIblock['CODE'] ?? '');
    $sourceName = (string)($sourceIblock['NAME'] ?? '');
    if ($sourceCode === self::LOG_IBLOCK_CODE) {
      return;
    }

    // Находим целевой инфоблок LOG и дочитываем актуальные поля элемента
    $logIblock = IblockTable::getList([
      'select' => ['ID'],
      'filter' => ['=CODE' => self::LOG_IBLOCK_CODE],
      'limit' => 1,
    ])->fetch();

    if (!$logIblock) {
      return;
    }
    $logIblockId = (int)$logIblock['ID'];

    $element = ElementTable::getList([
      'select' => ['ID', 'NAME', 'IBLOCK_SECTION_ID', 'DATE_CREATE', 'TIMESTAMP_X'],
      'filter' => [
        '=IBLOCK_ID' => $sourceIblockId,
        '=ID' => $elementId,
      ],
      'limit' => 1,
    ])->fetch();

    if (!$element) {
      return;
    }

    // Находим или создаём в LOG раздел с именем и кодом исходного инфоблока
    $sectionCode = $sourceCode !== ''
      ? $sourceCode
      : \CUtil::translit($sourceName, 'ru', ['replace_space' => '_', 'replace_other' => '_']);

    $sectionFilter = [
      '=IBLOCK_ID' => $logIblockId,
      '=NAME' => $sourceName,
    ];
    if ($sectionCode !== '') {
      $sectionFilter['=CODE'] = $sectionCode;
    }

    $logSection = SectionTable::getList([
      'select' => ['ID'],
      'filter' => $sectionFilter,
      'limit' => 1,
    ])->fetch();

    if ($logSection) {
      $logSectionId = (int)$logSection['ID'];
    } else {
      $sectionObject = new \CIBlockSection();
      $logSectionId = (int)$sectionObject->Add([
        'IBLOCK_ID' => $logIblockId,
        'NAME' => $sourceName,
        'CODE' => $sectionCode,
        'ACTIVE' => 'Y',
      ]);
      if ($logSectionId <= 0) {
        return;
      }
    }

    // Собираем путь: Инфоблок -> Разделы (от родителя к ребёнку) -> Элемент
    $sectionChain = self::getSectionChain((int)($element['IBLOCK_SECTION_ID'] ?? 0));
    $pathParts = array_merge([$sourceName], $sectionChain, [(string)$element['NAME']]);
    $previewText = implode(' -> ', $pathParts);

    $dateActiveFrom = !empty($element['TIMESTAMP_X'])
      ? (string)$element['TIMESTAMP_X']
      : (!empty($element['DATE_CREATE']) ? (string)$element['DATE_CREATE'] : (new DateTime())->toString());

    $logFields = [
      'IBLOCK_ID' => $logIblockId,
      'IBLOCK_SECTION_ID' => $logSectionId,
      'NAME' => (string)$elementId,
      'ACTIVE' => 'Y',
      'DATE_ACTIVE_FROM' => $dateActiveFrom,
      'PREVIEW_TEXT' => $previewText,
    ];
    $elementObject = new \CIBlockElement();

    if (self::UPDATE_EXISTING_LOG) {
      // Режим 1: ищем существующую запись лога по ID исходного элемента (в NAME) и обновляем её
      $existingLogElement = ElementTable::getList([
        'select' => ['ID'],
        'filter' => [
          '=IBLOCK_ID' => $logIblockId,
          '=IBLOCK_SECTION_ID' => $logSectionId,
          '=NAME' => (string)$elementId,
        ],
        'order' => ['ID' => 'DESC'],
        'limit' => 1,
      ])->fetch();

      if ($existingLogElement) {
        $elementObject->Update((int)$existingLogElement['ID'], $logFields);
        return;
      }
    }

    // Режим 2 (или если при включённом обновлении запись ещё не создавалась): добавляем новый элемент
    $elementObject->Add($logFields);
  }

  /**
   * Рекурсивно собирает имена разделов от верхнего родителя к текущему разделу.
   *
   * @param int $sectionId
   * @param array<int, bool> $visited
   * @return string[]
   */
  private static function getSectionChain(int $sectionId, array $visited = []): array
  {
    if ($sectionId <= 0 || isset($visited[$sectionId])) {
      return [];
    }

    $visited[$sectionId] = true;

    $section = SectionTable::getList([
      'select' => ['ID', 'NAME', 'IBLOCK_SECTION_ID'],
      'filter' => ['=ID' => $sectionId],
      'limit' => 1,
    ])->fetch();

    if (!$section) {
      return [];
    }

    $chain = [];
    if (!empty($section['IBLOCK_SECTION_ID'])) {
      $chain = self::getSectionChain((int)$section['IBLOCK_SECTION_ID'], $visited);
    }

    $chain[] = (string)$section['NAME'];
    return $chain;
  }

  function OnBeforeIBlockElementAddHandler(&$arFields)
  {
    $iQuality = 95;
    $iWidth = 1000;
    $iHeight = 1000;
    /*
      * Получаем пользовательские свойства
    */
    $dbIblockProps = \Bitrix\Iblock\PropertyTable::getList(array(
      'select' => array('*'),
      'filter' => array('IBLOCK_ID' => $arFields['IBLOCK_ID'])
    ));
    /*
      * Выбираем только свойства типа ФАЙЛ (F)
    */
    $arUserFields = [];
    while ($arIblockProps = $dbIblockProps->Fetch()) {
      if ($arIblockProps['PROPERTY_TYPE'] == 'F') {
        $arUserFields[] = $arIblockProps['ID'];
      }
    }
    /*
      * Перебираем и масштабируем изображения
    */
    foreach ($arUserFields as $iFieldId) {
      foreach ($arFields['PROPERTY_VALUES'][$iFieldId] as &$file) {
        if (!empty($file['VALUE']['tmp_name'])) {
          $sTempName = $file['VALUE']['tmp_name'] . '_temp';
          $res = \CAllFile::ResizeImageFile(
            $file['VALUE']['tmp_name'],
            $sTempName,
            array("width" => $iWidth, "height" => $iHeight),
            BX_RESIZE_IMAGE_PROPORTIONAL_ALT,
            false,
            $iQuality
          );
          if ($res) {
            rename($sTempName, $file['VALUE']['tmp_name']);
          }
        }
      }
    }

    if ($arFields['CODE'] == 'brochures') {
      $RU_IBLOCK_ID = \Only\Site\Helpers\IBlock::getIblockID('DOCUMENTS', 'CONTENT_RU');
      $EN_IBLOCK_ID = \Only\Site\Helpers\IBlock::getIblockID('DOCUMENTS', 'CONTENT_EN');
      if ($arFields['IBLOCK_ID'] == $RU_IBLOCK_ID || $arFields['IBLOCK_ID'] == $EN_IBLOCK_ID) {
        \CModule::IncludeModule('iblock');
        $arFiles = [];
        foreach ($arFields['PROPERTY_VALUES'] as $id => &$arValues) {
          $arProp = \CIBlockProperty::GetByID($id, $arFields['IBLOCK_ID'])->Fetch();
          if ($arProp['PROPERTY_TYPE'] == 'F' && $arProp['CODE'] == 'FILE') {
            $key_index = 0;
            while (isset($arValues['n' . $key_index])) {
              $arFiles[] = $arValues['n' . $key_index++];
            }
          } elseif ($arProp['PROPERTY_TYPE'] == 'L' && $arProp['CODE'] == 'OTHER_LANG' && $arValues[0]['VALUE']) {
            $arValues[0]['VALUE'] = null;
            if (!empty($arFiles)) {
              $OTHER_IBLOCK_ID = $RU_IBLOCK_ID == $arFields['IBLOCK_ID'] ? $EN_IBLOCK_ID : $RU_IBLOCK_ID;
              $arOtherElement = \CIBlockElement::GetList(
                [],
                [
                  'IBLOCK_ID' => $OTHER_IBLOCK_ID,
                  'CODE' => $arFields['CODE']
                ],
                false,
                false,
                ['ID']
              )
                ->Fetch();
              if ($arOtherElement) {
                /** @noinspection PhpDynamicAsStaticMethodCallInspection */
                \CIBlockElement::SetPropertyValues($arOtherElement['ID'], $OTHER_IBLOCK_ID, $arFiles, 'FILE');
              }
            }
          } elseif ($arProp['PROPERTY_TYPE'] == 'E') {
            $elementIds = [];
            foreach ($arValues as &$arValue) {
              if ($arValue['VALUE']) {
                $elementIds[] = $arValue['VALUE'];
                $arValue['VALUE'] = null;
              }
            }
            if (!empty($arFiles && !empty($elementIds))) {
              $rsElement = \CIBlockElement::GetList(
                [],
                [
                  'IBLOCK_ID' => \Only\Site\Helpers\IBlock::getIblockID('PRODUCTS', 'CATALOG_' . $RU_IBLOCK_ID == $arFields['IBLOCK_ID'] ? '_RU' : '_EN'),
                  'ID' => $elementIds
                ],
                false,
                false,
                ['ID', 'IBLOCK_ID', 'NAME']
              );
              while ($arElement = $rsElement->Fetch()) {
                /** @noinspection PhpDynamicAsStaticMethodCallInspection */
                \CIBlockElement::SetPropertyValues($arElement['ID'], $arElement['IBLOCK_ID'], $arFiles, 'FILE');
              }
            }
          }
        }
      }
    }
  }
}
