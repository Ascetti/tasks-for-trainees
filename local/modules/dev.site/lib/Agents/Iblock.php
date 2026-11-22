<?php

namespace Only\Site\Agents;

use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

class Iblock
{
  public const LOG_IBLOCK_CODE = 'LOG';
  public const KEEP_LAST_COUNT = 10;
  public const DELETE_BATCH_LIMIT = 10000;

  public static function clearOldLogs(): string
  {
    $agentCall = '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';

    if (!Loader::includeModule('iblock')) {
      return $agentCall;
    }

    $logIblock = IblockTable::getList([
      'select' => ['ID'],
      'filter' => ['=CODE' => self::LOG_IBLOCK_CODE],
      'limit' => 1,
    ])->fetch();

    if (!$logIblock) {
      return $agentCall;
    }

    $logIblockId = (int)$logIblock['ID'];
    if ($logIblockId <= 0) {
      return $agentCall;
    }

    $oldElementsResult = ElementTable::getList([
      'select' => ['ID', 'TIMESTAMP_X'],
      'filter' => ['=IBLOCK_ID' => $logIblockId],
      'order' => [
        'TIMESTAMP_X' => 'DESC',
        'ID' => 'DESC',
      ],
      'offset' => self::KEEP_LAST_COUNT,
      'limit' => self::DELETE_BATCH_LIMIT,
    ]);

    while ($oldElement = $oldElementsResult->fetch()) {
      $elementId = (int)$oldElement['ID'];
      if ($elementId > 0) {
        \CIBlockElement::Delete($elementId);
      }
    }

    return $agentCall;
  }

  public static function example()
  {
    global $DB;
    if (\Bitrix\Main\Loader::includeModule('iblock')) {
      $iblockId = \Only\Site\Helpers\IBlock::getIblockID('QUARRIES_SEARCH', 'SYSTEM');
      $format = $DB->DateFormatToPHP(\CLang::GetDateFormat('SHORT'));
      $rsLogs = \CIBlockElement::GetList(['TIMESTAMP_X' => 'ASC'], [
        'IBLOCK_ID' => $iblockId,
        '<TIMESTAMP_X' => date($format, strtotime('-1 months')),
      ], false, false, ['ID', 'IBLOCK_ID']);
      while ($arLog = $rsLogs->Fetch()) {
        \CIBlockElement::Delete($arLog['ID']);
      }
    }
    return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
  }
}
