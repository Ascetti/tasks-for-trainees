<?php
// Подключаем ядро Битрикса
require_once($_SERVER['DOCUMENT_ROOT'] . "/bitrix/modules/main/include/prolog_before.php");

// Только для администраторов
if (!$USER->IsAdmin()) {
  LocalRedirect('/');
}

// Подключаем модуль инфоблоков
\Bitrix\Main\Loader::includeModule('iblock');

// Динамически находим ID инфоблока по символьному коду 'VACANCIES'
$iblockCode = 'VACANCIES';
$iblockTypeId = 'CONTENT_RU';
$IBLOCK_ID = 0;

$res = Bitrix\Iblock\IblockTable::getList([
  'filter' => ['CODE' => $iblockCode, 'IBLOCK_TYPE_ID' => $iblockTypeId],
  'select' => ['ID']
]);
if ($row = $res->fetch()) {
  $IBLOCK_ID = (int)$row['ID'];
}

if (!$IBLOCK_ID) {
  die("Ошибка: Инфоблок с кодом {$iblockCode} не найден! Проверьте, выполнена ли миграция.");
}

echo "Найден инфоблок VACANCIES с ID: {$IBLOCK_ID}<br><hr>";

$el = new CIBlockElement;
$arPropsMap = [];

// Собираем «словарь» всех списочных свойств (Enum)
$rsProp = CIBlockPropertyEnum::GetList(
  ["SORT" => "ASC", "VALUE" => "ASC"],
  ['IBLOCK_ID' => $IBLOCK_ID]
);
while ($arProp = $rsProp->Fetch()) {
  $propCode = $arProp['PROPERTY_CODE'];
  $propValueClean = mb_strtolower(trim($arProp['VALUE']));
  $arPropsMap[$propCode][$propValueClean] = $arProp['ID'];
}

// Собираем карту существующих вакансий по составному ключу (Название + Офис + Локация)
$existingVacancies = [];
$rsExisting = CIBlockElement::GetList(
  [],
  ['IBLOCK_ID' => $IBLOCK_ID],
  false,
  false,
  ['ID', 'NAME', 'PROPERTY_OFFICE', 'PROPERTY_LOCATION']
);
while ($item = $rsExisting->Fetch()) {
  $key = mb_strtolower(trim($item['NAME'])) . '|' . mb_strtolower(trim($item['PROPERTY_OFFICE_VALUE'])) . '|' . mb_strtolower(trim($item['PROPERTY_LOCATION_VALUE']));
  $existingVacancies[$key] = (int)$item['ID'];
}

// Открываем CSV-файл
$csvFile = __DIR__ . '/vacancy.csv';
if (!file_exists($csvFile)) {
  die("Ошибка: Файл vacancy.csv не найден в директории парсера.");
}

if (($handle = fopen($csvFile, "r")) !== false) {
  $rowNum = 1;
  $addedCount = 0;
  $updatedCount = 0;

  while (($data = fgetcsv($handle, 10000, ",")) !== false) {
    // Пропускаем шапку таблицы
    if ($rowNum == 1) {
      $rowNum++;
      continue;
    }
    $rowNum++;

    // Пропускаем пустые строки
    if (empty($data[3])) {
      continue;
    }

    $PROP = [];

    // Сохраняем сырые очищенные данные для ключа и свойств
    $rawOffice   = trim(preg_replace('/\s+/', ' ', $data[1]));
    $rawLocation = trim(preg_replace('/\s+/', ' ', $data[2]));
    $rawName     = trim($data[3]);

    // Маппинг колонок CSV на свойства инфоблока
    $PROP['OFFICE'] = $rawOffice;
    $PROP['LOCATION'] = $rawLocation;
    $PROP['REQUIRE'] = trim($data[4]);
    $PROP['DUTY'] = trim($data[5]);
    $PROP['CONDITIONS'] = trim($data[6]);
    $PROP['SALARY_VALUE'] = trim($data[7]);
    $PROP['TYPE'] = trim($data[8]);
    $PROP['ACTIVITY'] = trim($data[9]);
    $PROP['SCHEDULE'] = trim($data[10]);
    $PROP['FIELD'] = trim($data[11]);
    $PROP['EMAIL'] = trim($data[12]);
    $PROP['DATE'] = date('d.m.Y H:i:s');

    // Обработка множественных полей (разбор строго по точкам • в любом месте текста через любые пробелы)
    foreach (['REQUIRE', 'DUTY', 'CONDITIONS'] as $multCode) {
      if (!empty($PROP[$multCode])) {
        $rawText = str_replace(["\r\n", "\r"], "\n", $PROP[$multCode]);
        $multiValues = [];

        // Регулярное выражение: ищет точку •, перед которой могут быть любые пробелы или переносы строк
        $pattern = '/\s*\•\s*/u';
        $chunks = preg_split($pattern, $rawText);

        foreach ($chunks as $chunk) {
          $cleanLine = trim($chunk);
          // Убираем лишние внутренние переносы строк и двойные пробелы
          $cleanLine = preg_replace('/\s+/', ' ', $cleanLine);
          if (mb_strlen($cleanLine) > 2) {
            $multiValues[] = $cleanLine;
          }
        }

        if (!empty($multiValues)) {
          $PROP[$multCode] = $multiValues;
        } else {
          $PROP[$multCode] = [trim(preg_replace('/\s+/', ' ', $rawText))];
        }
      }
    }

    // Сопоставление текстовых значений со списочными ID (Enum) с поиском
    $enumProperties = ['OFFICE', 'LOCATION', 'TYPE', 'ACTIVITY', 'SCHEDULE', 'FIELD'];
    foreach ($enumProperties as $code) {
      if (!empty($PROP[$code]) && isset($arPropsMap[$code])) {
        $valClean = trim(preg_replace('/\s+/', ' ', $PROP[$code]));
        $valLower = mb_strtolower($valClean);
        $matchedId = '';

        // Точное совпадение
        if (isset($arPropsMap[$code][$valLower])) {
          $matchedId = $arPropsMap[$code][$valLower];
        } else {
          // Поиск (вхождение подстроки + similar_text)
          $highestSimilarity = 0;
          foreach ($arPropsMap[$code] as $mapVal => $mapId) {
            $mapValLower = mb_strtolower($mapVal);

            if (mb_strpos($mapValLower, $valLower) !== false || mb_strpos($valLower, $mapValLower) !== false) {
              $matchedId = $mapId;
              break;
            }

            similar_text($valLower, $mapValLower, $percent);
            if ($percent > $highestSimilarity) {
              $highestSimilarity = $percent;
              $matchedId = $mapId;
            }
          }

          if ($highestSimilarity <= 70 && empty($matchedId)) {
            $matchedId = '';
          }
        }
        $PROP[$code] = $matchedId;
      }
    }

    // Обработка зарплаты
    $salaryRaw = mb_strtolower($PROP['SALARY_VALUE']);
    $PROP['SALARY_TYPE'] = '';

    if ($salaryRaw == '-' || $salaryRaw == '') {
      $PROP['SALARY_VALUE'] = '';
    } elseif (mb_strpos($salaryRaw, 'по договоренности') !== false) {
      $PROP['SALARY_VALUE'] = '';
      if (isset($arPropsMap['SALARY_TYPE']['договорная'])) {
        $PROP['SALARY_TYPE'] = $arPropsMap['SALARY_TYPE']['договорная'];
      }
    } else {
      if (mb_strpos($salaryRaw, 'от ') === 0) {
        if (isset($arPropsMap['SALARY_TYPE']['от'])) {
          $PROP['SALARY_TYPE'] = $arPropsMap['SALARY_TYPE']['от'];
        }
        $PROP['SALARY_VALUE'] = trim(str_replace('от', '', $PROP['SALARY_VALUE']));
      } elseif (mb_strpos($salaryRaw, 'до ') === 0) {
        if (isset($arPropsMap['SALARY_TYPE']['до'])) {
          $PROP['SALARY_TYPE'] = $arPropsMap['SALARY_TYPE']['до'];
        }
        $PROP['SALARY_VALUE'] = trim(str_replace('до', '', $PROP['SALARY_VALUE']));
      } else {
        if (isset($arPropsMap['SALARY_TYPE']['='])) {
          $PROP['SALARY_TYPE'] = $arPropsMap['SALARY_TYPE']['='];
        }
      }
    }

    // Подготовка массива
    $arLoadProductArray = [
      "MODIFIED_BY" => $USER->GetID(),
      "IBLOCK_SECTION_ID" => false,
      "IBLOCK_ID" => $IBLOCK_ID,
      "PROPERTY_VALUES" => $PROP,
      "NAME" => $rawName,
      "ACTIVE" => 'Y',
    ];

    // Создание или обновление вакансии по составному ключу (Название + Офис + Локация)
    $uniqueKey = mb_strtolower($rawName) . '|' . mb_strtolower($rawOffice) . '|' . mb_strtolower($rawLocation);

    if (isset($existingVacancies[$uniqueKey])) {
      $elementId = $existingVacancies[$uniqueKey];
      if ($el->Update($elementId, $arLoadProductArray)) {
        echo "Обновлена вакансия: <b>" . htmlspecialchars($rawName) . "</b> ({$rawOffice}) [ID: {$elementId}]<br>";
        $updatedCount++;
      } else {
        echo "Ошибка при обновлении «" . htmlspecialchars($rawName) . "»: " . $el->LAST_ERROR . '<br>';
      }
    } else {
      if ($PRODUCT_ID = $el->Add($arLoadProductArray)) {
        echo "Добавлена новая вакансия: <b>" . htmlspecialchars($rawName) . "</b> ({$rawOffice}) [ID: {$PRODUCT_ID}]<br>";
        $existingVacancies[$uniqueKey] = $PRODUCT_ID;
        $addedCount++;
      } else {
        echo "Ошибка при добавлении «" . htmlspecialchars($rawName) . "»: " . $el->LAST_ERROR . '<br>';
      }
    }
  }

  fclose($handle);
  echo "<hr><b>Импорт успешно завершен!</b> Добавлено новых: {$addedCount}, Обновлено: {$updatedCount}";
} else {
  echo "Не удалось открыть файл vacancy.csv";
}
