<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
  die();
}

use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\TypeTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class CustomIblockGroupedListComponent extends \CBitrixComponent
{
  /**
   * Подготавливает входные параметры компонента
   *
   * @param array $arParams
   * @return array
   */
  public function onPrepareComponentParams($arParams): array
  {
    $arParams = is_array($arParams) ? $arParams : [];

    // Нормализация типов и значений по умолчанию
    $arParams['IBLOCK_TYPE'] = trim((string)($arParams['IBLOCK_TYPE'] ?? ''));
    $arParams['IBLOCK_ID'] = (int)($arParams['IBLOCK_ID'] ?? 0);
    $arParams['FILTER_NAME'] = trim((string)($arParams['FILTER_NAME'] ?? ''));
    $arParams['CACHE_TIME'] = isset($arParams['CACHE_TIME'])
      ? (int)$arParams['CACHE_TIME']
      : 3600;

    return $arParams;
  }

  /**
   * Основной метод выполнения компонента
   *
   * @return void
   */
  public function executeComponent()
  {
    if (!$this->validateParams()) {
      return;
    }

    // Ключ кеша учитывает параметры и внешний фильтр
    $additionalCacheId = [
      $this->arParams['IBLOCK_TYPE'],
      $this->arParams['IBLOCK_ID'],
      $this->arParams['FILTER_NAME'],
      $this->getExternalFilterArray(),
    ];

    if ($this->startResultCache(false, $additionalCacheId)) {
      // Получение итогового списка ID инфоблоков для выборки
      $iblockIds = $this->resolveIblockIds();

      if (empty($iblockIds)) {
        $this->abortResultCache();
        return;
      }

      // Загрузка метаданных инфоблоков и сгруппированных элементов
      $this->arResult['IBLOCKS'] = $this->fetchIblocksMeta($iblockIds);
      $this->arResult['ITEMS'] = $this->fetchGroupedItems($iblockIds);

      $this->includeComponentTemplate();
    }
  }

  /**
   * Проверяет подключение модуля iblock и базовую корректность входных параметров
   *
   * @return bool
   */
  protected function validateParams(): bool
  {
    if (!Loader::includeModule('iblock')) {
      ShowError(Loc::getMessage('CUSTOM_IBLOCK_GROUPED_LIST_ERR_MODULE'));
      return false;
    }

    if ($this->arParams['CACHE_TIME'] < 0) {
      ShowError(Loc::getMessage(
        'CUSTOM_IBLOCK_GROUPED_LIST_ERR_CACHE_TIME',
        ['#CACHE_TIME#' => (string)$this->arParams['CACHE_TIME']]
      ));
      return false;
    }

    // Валидация типа внешнего фильтра в $GLOBALS
    $filterName = $this->arParams['FILTER_NAME'];
    if ($filterName !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $filterName)) {
      if (array_key_exists($filterName, $GLOBALS) && $GLOBALS[$filterName] !== null && !is_array($GLOBALS[$filterName])) {
        ShowError(Loc::getMessage(
          'CUSTOM_IBLOCK_GROUPED_LIST_ERR_FILTER_NAME_TYPE',
          [
            '#FILTER_NAME#' => $filterName,
            '#ACTUAL_TYPE#' => gettype($GLOBALS[$filterName]),
          ]
        ));
        return false;
      }
    }

    // Проверка наличия хотя бы одного источника данных
    if ($this->arParams['IBLOCK_ID'] <= 0 && $this->arParams['IBLOCK_TYPE'] === '') {
      ShowError(Loc::getMessage(
        'CUSTOM_IBLOCK_GROUPED_LIST_ERR_SOURCE_EMPTY',
        [
          '#IBLOCK_ID#' => (string)$this->arParams['IBLOCK_ID'],
          '#IBLOCK_TYPE#' => $this->arParams['IBLOCK_TYPE'],
        ]
      ));
      return false;
    }

    return true;
  }

  /**
   * Определяет список ID инфоблоков для выборки
   *
   * @return int[]
   */
  protected function resolveIblockIds(): array
  {
    $iblockType = $this->arParams['IBLOCK_TYPE'];

    // Выбран конкретный ID инфоблока
    if ($this->arParams['IBLOCK_ID'] > 0) {
      $iblockId = $this->arParams['IBLOCK_ID'];
      $iblock = IblockTable::getRow([
        'select' => ['ID', 'IBLOCK_TYPE_ID', 'ACTIVE'],
        'filter' => ['=ID' => $iblockId],
      ]);

      if (!$iblock) {
        ShowError(Loc::getMessage(
          'CUSTOM_IBLOCK_GROUPED_LIST_ERR_IBLOCK_NOT_FOUND',
          ['#IBLOCK_ID#' => (string)$iblockId]
        ));
        return [];
      }

      $active = (string)($iblock['ACTIVE'] ?? 'N');
      if ($active !== 'Y') {
        ShowError(Loc::getMessage(
          'CUSTOM_IBLOCK_GROUPED_LIST_ERR_IBLOCK_INACTIVE',
          [
            '#IBLOCK_ID#' => (string)$iblockId,
            '#ACTIVE#' => $active,
          ]
        ));
        return [];
      }

      $actualType = (string)($iblock['IBLOCK_TYPE_ID'] ?? '');
      if ($iblockType !== '' && $actualType !== $iblockType) {
        ShowError(Loc::getMessage(
          'CUSTOM_IBLOCK_GROUPED_LIST_ERR_IBLOCK_TYPE_MISMATCH',
          [
            '#IBLOCK_ID#' => (string)$iblockId,
            '#ACTUAL_IBLOCK_TYPE#' => $actualType,
            '#IBLOCK_TYPE#' => $iblockType,
          ]
        ));
        return [];
      }

      return [(int)$iblock['ID']];
    }

    // Выбран тип инфоблока
    $typeExists = TypeTable::getRow([
      'select' => ['ID'],
      'filter' => ['=ID' => $iblockType],
    ]);

    if (!$typeExists) {
      ShowError(Loc::getMessage(
        'CUSTOM_IBLOCK_GROUPED_LIST_ERR_IBLOCK_TYPE_NOT_FOUND',
        ['#IBLOCK_TYPE#' => $iblockType]
      ));
      return [];
    }

    $rows = IblockTable::getList([
      'select' => ['ID'],
      'filter' => [
        '=IBLOCK_TYPE_ID' => $iblockType,
        '=ACTIVE' => 'Y',
      ],
      'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
    ]);

    $ids = [];
    while ($row = $rows->fetch()) {
      $id = (int)$row['ID'];
      if ($id > 0) {
        $ids[] = $id;
      }
    }

    if (empty($ids)) {
      ShowError(Loc::getMessage(
        'CUSTOM_IBLOCK_GROUPED_LIST_ERR_NO_IBLOCKS_FOR_TYPE',
        ['#IBLOCK_TYPE#' => $iblockType]
      ));
    }

    return $ids;
  }

  /**
   * Загружает метаинформацию об инфоблоках
   *
   * @param int[] $iblockIds
   * @return array<int, array<string, mixed>>
   */
  protected function fetchIblocksMeta(array $iblockIds): array
  {
    $iblocks = [];

    $rows = IblockTable::getList([
      'select' => ['ID', 'NAME', 'CODE', 'IBLOCK_TYPE_ID'],
      'filter' => ['=ID' => $iblockIds],
      'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
    ]);

    while ($iblock = $rows->fetch()) {
      $id = (int)$iblock['ID'];
      $iblocks[$id] = $iblock;
    }

    return $iblocks;
  }

  /**
   * Загружает элементы инфоблоков и группирует их по ID инфоблока в массив [IBLOCK_ID => [...]]
   *
   * @param int[] $iblockIds
   * @return array<int, array<int, array<string, mixed>>>
   */
  protected function fetchGroupedItems(array $iblockIds): array
  {
    $grouped = [];
    foreach ($iblockIds as $id) {
      $grouped[$id] = [];
    }

    $filter = $this->buildFilter($iblockIds);

    $rows = ElementTable::getList([
      'select' => [
        'ID',
        'IBLOCK_ID',
        'IBLOCK_SECTION_ID',
        'NAME',
        'CODE',
        'ACTIVE',
        'SORT',
        'PREVIEW_TEXT',
        'PREVIEW_PICTURE',
        'DETAIL_PICTURE',
        'ACTIVE_FROM',
        'DATE_CREATE',
      ],
      'filter' => $filter,
      'order' => ['IBLOCK_ID' => 'ASC', 'SORT' => 'ASC', 'ID' => 'DESC'],
    ]);

    // Добавление данных для картинки и группировка элементов по инфоблокам
    while ($item = $rows->fetch()) {
      $pictureId = (int)($item['PREVIEW_PICTURE'] ?? 0);
      if ($pictureId <= 0) {
        $pictureId = (int)($item['DETAIL_PICTURE'] ?? 0);
      }
      $item['PICTURE_FILE'] = $pictureId > 0 ? \CFile::GetFileArray($pictureId) : null;

      $itemIblockId = (int)$item['IBLOCK_ID'];
      if (array_key_exists($itemIblockId, $grouped)) {
        $grouped[$itemIblockId][] = $item;
      }
    }

    return $grouped;
  }

  /**
   * Возвращает список полей элемента инфоблока, разрешённых для фильтрации
   *
   * @return string[]
   */
  protected function getAllowedFilterFields(): array
  {
    return [
      'ID',
      'IBLOCK_ID',
      'IBLOCK_SECTION_ID',
      'CODE',
      'XML_ID',
      'NAME',
      'ACTIVE',
      'SORT',
      'PREVIEW_TEXT',
      'DETAIL_TEXT',
      'ACTIVE_FROM',
      'ACTIVE_TO',
      'DATE_CREATE',
      'TIMESTAMP_X',
      'CREATED_BY',
      'MODIFIED_BY',
    ];
  }

  /**
   * Формирует массив фильтрации
   *
   * @param int[] $iblockIds
   * @return array<string, mixed>
   */
  protected function buildFilter(array $iblockIds): array
  {
    $filter = [
      '=IBLOCK_ID' => $iblockIds,
      '=ACTIVE' => 'Y',
    ];

    $allowedFields = $this->getAllowedFilterFields();
    $allowedOperators = ['=', '!=', '>', '>=', '<', '<=', '@', '!@', '><', '%'];

    // Обработка условий из внешнего фильтра по очереди
    foreach ($this->getExternalFilterArray() as $rawKey => $value) {
      if (!is_string($rawKey) || $rawKey === '' || $value === null || $value === '') {
        continue;
      }

      [$operator, $field] = $this->parseFilterKey($rawKey, $allowedOperators);

      if ($field === '' || !in_array($field, $allowedFields, true) || $field === 'IBLOCK_ID') {
        continue;
      }

      $normalizedValue = $this->normalizeOperatorValue($operator, $value);
      if ($normalizedValue === null) {
        continue;
      }

      $filter[$operator . $field] = $normalizedValue;
    }

    return $filter;
  }

  /**
   * Разделяет ключ фильтра на оператор и имя поля
   *
   * @param string $key
   * @param string[] $allowedOperators
   * @return array{0: string, 1: string}
   */
  protected function parseFilterKey(string $key, array $allowedOperators): array
  {
    // Двухсимвольные операторы
    foreach (['!=', '>=', '<=', '!@', '><'] as $twoCharOperator) {
      if (str_starts_with($key, $twoCharOperator) && in_array($twoCharOperator, $allowedOperators, true)) {
        return [$twoCharOperator, substr($key, strlen($twoCharOperator))];
      }
    }

    // Односимвольные операторы
    $firstChar = $key[0];
    if (in_array($firstChar, ['=', '>', '<', '@', '%'], true) && in_array($firstChar, $allowedOperators, true)) {
      return [$firstChar, substr($key, 1)];
    }

    if (preg_match('/^[A-Za-z_]/', $firstChar) !== 1) {
      return ['', ''];
    }

    // Без оператора
    return ['%', $key];
  }

  /**
   * Проверяет и нормализует значение под выбранный оператор
   *
   * @param string $operator
   * @param mixed $value
   * @return mixed|null Возвращает null, если значение не подходит под оператор
   */
  protected function normalizeOperatorValue(string $operator, $value)
  {
    // Списковые операторы
    if ($operator === '@' || $operator === '!@') {
      if (!is_array($value)) {
        return null;
      }
      $cleanList = array_values(array_filter(
        $value,
        static fn($item): bool => $item !== null && $item !== ''
      ));
      return !empty($cleanList) ? $cleanList : null;
    }

    // Оператор диапазона: ровно два значения [от, до]
    if ($operator === '><') {
      if (!is_array($value) || count($value) !== 2) {
        return null;
      }
      [$from, $to] = array_values($value);
      if ($from === null || $from === '' || $to === null || $to === '') {
        return null;
      }
      return [$from, $to];
    }

    // Массив для обычного оператора
    if (is_array($value)) {
      $cleanList = array_values(array_filter(
        $value,
        static fn($item): bool => $item !== null && $item !== ''
      ));
      return !empty($cleanList) ? $cleanList : null;
    }

    return $value;
  }

  /**
   * Возвращает массив внешнего фильтра из $GLOBALS по имени FILTER_NAME
   *
   * @return array<string|int, mixed>
   */
  protected function getExternalFilterArray(): array
  {
    $filterName = $this->arParams['FILTER_NAME'];
    if ($filterName === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $filterName)) {
      return [];
    }

    $externalFilter = $GLOBALS[$filterName] ?? null;
    return is_array($externalFilter) ? $externalFilter : [];
  }
}
