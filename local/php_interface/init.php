<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
  die();
}

use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;
use Only\Site\Handlers\Iblock as IblockHandler;

if (Loader::includeModule('dev.site')) {
  $eventManager = EventManager::getInstance();

  $eventManager->addEventHandler('iblock', 'OnAfterIBlockElementAdd', [IblockHandler::class, 'addLog']);
  $eventManager->addEventHandler('iblock', 'OnAfterIBlockElementUpdate', [IblockHandler::class, 'addLog']);
}
