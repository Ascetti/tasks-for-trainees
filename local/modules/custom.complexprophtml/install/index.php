<?php

use Bitrix\Main\EventManager;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

Loc::loadMessages(__FILE__);

class custom_complexprophtml extends CModule
{
  public $MODULE_ID = 'custom.complexprophtml';
  public $MODULE_VERSION;
  public $MODULE_VERSION_DATE;
  public $MODULE_NAME;
  public $MODULE_DESCRIPTION;
  public $PARTNER_NAME;
  public $PARTNER_URI;

  public function __construct()
  {
    $arModuleVersion = [];
    include __DIR__ . '/version.php';

    if (is_array($arModuleVersion) && array_key_exists('VERSION', $arModuleVersion)) {
      $this->MODULE_VERSION = $arModuleVersion['VERSION'] ?? '1.0.0';
      $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'] ?? '2026-11-27 00:00:00';
    }

    $this->MODULE_NAME = Loc::getMessage('CUSTOM_COMPLEXPROPHTML_MODULE_NAME');
    $this->MODULE_DESCRIPTION = Loc::getMessage('CUSTOM_COMPLEXPROPHTML_MODULE_DESC');
    $this->PARTNER_NAME = Loc::getMessage('CUSTOM_COMPLEXPROPHTML_PARTNER_NAME');
    $this->PARTNER_URI = 'https://example.com';
  }

  public function DoInstall(): void
  {
    global $APPLICATION;

    if (!ModuleManager::isModuleInstalled('iblock')) {
      $APPLICATION->ThrowException(
        Loc::getMessage('CUSTOM_COMPLEXPROPHTML_INSTALL_ERROR_MODULES')
      );
      return;
    }

    $this->InstallDB();
    $this->InstallEvents();
    $this->InstallFiles();

    ModuleManager::registerModule($this->MODULE_ID);
  }

  public function DoUninstall(): void
  {
    $this->UnInstallFiles();
    $this->UnInstallEvents();
    $this->UnInstallDB();

    ModuleManager::unRegisterModule($this->MODULE_ID);
  }

  public function InstallDB(): bool
  {
    return true;
  }

  public function UnInstallDB(): bool
  {
    return true;
  }

  public function InstallFiles(): bool
  {
    return true;
  }

  public function UnInstallFiles(): bool
  {
    return true;
  }

  public function getEvents(): array
  {
    return [
      [
        'FROM_MODULE' => 'iblock',
        'EVENT' => 'OnIBlockPropertyBuildList',
        'TO_CLASS' => 'Custom\\ComplexPropHtml\\CIBlockPropertyComplexPropHtml',
        'TO_METHOD' => 'GetUserTypeDescription',
      ],
    ];
  }

  public function InstallEvents(): bool
  {
    $eventManager = EventManager::getInstance();

    foreach ($this->getEvents() as $arEvent) {
      $eventManager->registerEventHandler(
        $arEvent['FROM_MODULE'],
        $arEvent['EVENT'],
        $this->MODULE_ID,
        $arEvent['TO_CLASS'],
        $arEvent['TO_METHOD']
      );
    }

    return true;
  }

  public function UnInstallEvents(): bool
  {
    $eventManager = EventManager::getInstance();

    foreach ($this->getEvents() as $arEvent) {
      $eventManager->unregisterEventHandler(
        $arEvent['FROM_MODULE'],
        $arEvent['EVENT'],
        $this->MODULE_ID,
        $arEvent['TO_CLASS'],
        $arEvent['TO_METHOD']
      );
    }

    return true;
  }
}
