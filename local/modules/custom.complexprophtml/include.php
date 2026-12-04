<?php

use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses('custom.complexprophtml', [
  'Custom\\ComplexPropHtml\\CIBlockPropertyComplexPropHtml' => 'lib/CIBlockPropertyComplexPropHtml.php',
]);
