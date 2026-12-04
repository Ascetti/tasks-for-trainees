<?php

namespace Custom\ComplexPropHtml;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Loader;

Loc::loadMessages(__FILE__);

class CIBlockPropertyComplexPropHtml
{
  private const UPLOAD_SUBDIR = 'custom_complexprophtml';

  private static bool $showedCss = false;
  private static bool $showedJs = false;

  public static function GetUserTypeDescription(): array
  {
    return [
      'PROPERTY_TYPE' => 'S',
      'USER_TYPE' => 'COMPLEX_PROP_HTML',
      'DESCRIPTION' => Loc::getMessage('CUSTOM_COMPLEXPROPHTML_TYPE_DESC'),
      'GetPropertyFieldHtml' => [self::class, 'GetPropertyFieldHtml'],
      'ConvertToDB' => [self::class, 'ConvertToDB'],
      'ConvertFromDB' => [self::class, 'ConvertFromDB'],
      'GetSettingsHTML' => [self::class, 'GetSettingsHTML'],
      'PrepareSettings' => [self::class, 'PrepareSettings'],
      'GetLength' => [self::class, 'GetLength'],
    ];
  }

  public static function GetSettingsHTML(array $arProperty, array $strHTMLControlName, array &$arPropertyFields): string
  {
    $arPropertyFields = [
      'USER_TYPE_SETTINGS_TITLE' => Loc::getMessage('CUSTOM_COMPLEXPROPHTML_SETTINGS_TITLE'),
      'HIDE' => [
        'ROW_COUNT',
        'COL_COUNT',
        'DEFAULT_VALUE',
        'SEARCHABLE',
        'SMART_FILTER',
        'WITH_DESCRIPTION',
        'FILTRABLE',
        'MULTIPLE_CNT',
        'IS_REQUIRED',
      ],
      'SET' => [
        'MULTIPLE_CNT' => 1,
        'SMART_FILTER' => 'N',
        'FILTRABLE' => 'N',
      ],
    ];

    $inputPrefix = (string)($strHTMLControlName['NAME'] ?? '');
    $fields = self::getPreparedFields($arProperty);

    self::showSettingAssets($inputPrefix);

    $html = '<tr><td colspan="2" align="center">';
    $html .= '<table id="cph-settings-table" class="internal cph-settings-table">';
    $html .= '<tr class="heading cph-setting-heading">';
    $html .= '<td>' . Loc::getMessage('CUSTOM_COMPLEXPROPHTML_FIELD_CODE') . '</td>';
    $html .= '<td>' . Loc::getMessage('CUSTOM_COMPLEXPROPHTML_FIELD_TITLE') . '</td>';
    $html .= '<td>' . Loc::getMessage('CUSTOM_COMPLEXPROPHTML_FIELD_SORT') . '</td>';
    $html .= '<td>' . Loc::getMessage('CUSTOM_COMPLEXPROPHTML_FIELD_TYPE') . '</td>';
    $html .= '</tr>';

    foreach ($fields as $code => $field) {
      $safeCode = htmlspecialcharsbx((string)$code);
      $safeTitle = htmlspecialcharsbx((string)$field['TITLE']);
      $safeSort = (int)$field['SORT'];
      $fieldNamePrefix = $inputPrefix . '[FIELDS][' . $safeCode . ']';

      $html .= '<tr valign="top" class="cph-setting-row">';
      $html .= '<td><input type="text" class="cph-inp-code" size="20" value="' . $safeCode . '"></td>';
      $html .= '<td><input type="text" class="cph-inp-title" size="35" name="' . $fieldNamePrefix . '[TITLE]" value="' . $safeTitle . '"></td>';
      $html .= '<td><input type="text" class="cph-inp-sort" size="6" name="' . $fieldNamePrefix . '[SORT]" value="' . $safeSort . '"></td>';
      $html .= '<td><select class="cph-inp-type" name="' . $fieldNamePrefix . '[TYPE]">' . self::getTypeOptionsHtml((string)$field['TYPE']) . '</select></td>';
      $html .= '</tr>';
    }

    $html .= '<tr valign="top" class="cph-setting-row">';
    $html .= '<td><input type="text" class="cph-inp-code" size="20" value=""></td>';
    $html .= '<td><input type="text" class="cph-inp-title" size="35" value=""></td>';
    $html .= '<td><input type="text" class="cph-inp-sort" size="6" value="500"></td>';
    $html .= '<td><select class="cph-inp-type">' . self::getTypeOptionsHtml('string') . '</select></td>';
    $html .= '</tr>';

    $html .= '</table>';
    $html .= '<div class="cph-setting-actions">';
    $html .= '<input type="button" value="' . htmlspecialcharsbx((string)Loc::getMessage('CUSTOM_COMPLEXPROPHTML_BTN_ADD_FIELD')) . '" onclick="cphAddSettingRow()">';
    $html .= '</div>';
    $html .= '</td></tr>';

    return $html;
  }

  public static function PrepareSettings(array $arProperty): array
  {
    $rawSettings = $arProperty['USER_TYPE_SETTINGS'] ?? [];
    $rawFields = is_array($rawSettings) && isset($rawSettings['FIELDS']) && is_array($rawSettings['FIELDS'])
      ? $rawSettings['FIELDS']
      : [];

    $allowedTypes = array_keys(self::getAvailableTypes());
    $preparedFields = [];

    foreach ($rawFields as $code => $item) {
      if (!is_array($item)) {
        continue;
      }

      $cleanCode = preg_replace('/[^A-Z0-9_]/', '', strtoupper(trim((string)$code)));
      $title = trim((string)($item['TITLE'] ?? ''));
      $type = (string)($item['TYPE'] ?? 'string');
      $sort = isset($item['SORT']) && $item['SORT'] !== '' ? (int)$item['SORT'] : 500;

      if ($cleanCode === '' || $title === '') {
        continue;
      }

      if (!in_array($type, $allowedTypes, true)) {
        $type = 'string';
      }

      $preparedFields[$cleanCode] = [
        'CODE' => $cleanCode,
        'TITLE' => $title,
        'SORT' => $sort,
        'TYPE' => $type,
      ];
    }

    uasort($preparedFields, static function (array $a, array $b): int {
      if ($a['SORT'] === $b['SORT']) {
        return strcmp($a['CODE'], $b['CODE']);
      }
      return $a['SORT'] <=> $b['SORT'];
    });

    return [
      'FIELDS' => $preparedFields,
    ];
  }

  public static function ConvertToDB(array $arProperty, array $arValue): array
  {
    $result = [
      'VALUE' => '',
      'DESCRIPTION' => (string)($arValue['DESCRIPTION'] ?? ''),
    ];

    $rawValue = $arValue['VALUE'] ?? [];
    if (is_string($rawValue) && $rawValue !== '') {
      $decoded = json_decode($rawValue, true);
      $rawValue = is_array($decoded) ? $decoded : [];
    }

    if (!is_array($rawValue)) {
      return $result;
    }

    $fields = self::getPreparedFields($arProperty);
    $savedData = [];

    foreach ($fields as $code => $field) {
      $type = $field['TYPE'];
      $subValue = $rawValue[$code] ?? null;

      if ($type === 'file') {
        $fileId = self::prepareFileValue($subValue);
        if ($fileId !== null) {
          $savedData[$code] = $fileId;
        }
        continue;
      }

      if ($type === 'html') {
        $htmlStr = '';

        if (is_string($subValue) && trim($subValue) !== '') {
          $htmlStr = trim($subValue);
        } elseif (!empty($_POST) && is_array($_POST)) {
          $propId = (string)($arProperty['ID'] ?? '');
          if ($propId !== '') {
            $prefix = 'PROP' . $propId;
            $suffix = 'VALUE' . $code;

            foreach ($_POST as $postKey => $postVal) {
              if (
                is_string($postKey)
                && is_scalar($postVal)
                && str_starts_with($postKey, $prefix)
                && str_ends_with($postKey, $suffix)
              ) {
                $candidate = trim((string)$postVal);
                if ($candidate !== '') {
                  $htmlStr = $candidate;
                  break;
                }
              }
            }
          }
        }

        if ($htmlStr !== '') {
          $savedData[$code] = $htmlStr;
        }
        continue;
      }

      $strVal = is_scalar($subValue) ? trim((string)$subValue) : '';
      if ($strVal !== '') {
        $savedData[$code] = $strVal;
      }
    }

    if (!empty($savedData)) {
      $encoded = json_encode($savedData, JSON_UNESCAPED_UNICODE);
      if ($encoded !== false) {
        $result['VALUE'] = $encoded;
      }
    }

    return $result;
  }

  public static function ConvertFromDB(array $arProperty, array $arValue): array
  {
    $rawValue = $arValue['VALUE'] ?? '';

    if (is_string($rawValue) && $rawValue !== '') {
      $decoded = json_decode($rawValue, true);
      $arValue['VALUE'] = is_array($decoded) ? $decoded : [];
    } elseif (!is_array($rawValue)) {
      $arValue['VALUE'] = [];
    }

    return $arValue;
  }

  public static function GetLength(array $arProperty, array $arValue): int
  {
    $val = $arValue['VALUE'] ?? null;

    if (is_string($val)) {
      if ($val === '') {
        return 0;
      }
      $decoded = json_decode($val, true);
      $val = is_array($decoded) ? $decoded : [];
    }

    if (!is_array($val)) {
      return 0;
    }

    foreach ($val as $item) {
      if (is_array($item) && !empty($item)) {
        return 1;
      }
      if (is_scalar($item) && trim((string)$item) !== '') {
        return 1;
      }
    }

    return 0;
  }

  protected static function getAvailableTypes(): array
  {
    return [
      'string' => Loc::getMessage('CUSTOM_COMPLEXPROPHTML_TYPE_STRING'),
      'text' => Loc::getMessage('CUSTOM_COMPLEXPROPHTML_TYPE_TEXT'),
      'html' => Loc::getMessage('CUSTOM_COMPLEXPROPHTML_TYPE_HTML'),
      'date' => Loc::getMessage('CUSTOM_COMPLEXPROPHTML_TYPE_DATE'),
      'file' => Loc::getMessage('CUSTOM_COMPLEXPROPHTML_TYPE_FILE'),
      'element' => Loc::getMessage('CUSTOM_COMPLEXPROPHTML_TYPE_ELEMENT'),
    ];
  }

  protected static function getPreparedFields(array $arProperty): array
  {
    $prepared = self::PrepareSettings($arProperty);
    return $prepared['FIELDS'] ?? [];
  }

  private static function getTypeOptionsHtml(string $selectedType): string
  {
    $html = '';
    foreach (self::getAvailableTypes() as $code => $label) {
      $selected = ($code === $selectedType) ? ' selected' : '';
      $html .= '<option value="' . htmlspecialcharsbx($code) . '"' . $selected . '>' . htmlspecialcharsbx((string)$label) . '</option>';
    }
    return $html;
  }

  public static function GetPropertyFieldHtml(array $arProperty, array $arValue, array $strHTMLControlName): string
  {
    $fields = self::getPreparedFields($arProperty);
    if (empty($fields)) {
      return '<div class="cph-empty-settings">' . Loc::getMessage('CUSTOM_COMPLEXPROPHTML_NO_FIELDS') . '</div>';
    }

    self::showEditorAssets();

    $values = $arValue['VALUE'] ?? [];
    if (is_string($values) && $values !== '') {
      $decoded = json_decode($values, true);
      $values = is_array($decoded) ? $decoded : [];
    }
    if (!is_array($values)) {
      $values = [];
    }

    $controlName = (string)($strHTMLControlName['VALUE'] ?? '');
    $html = '<div class="cph-field-wrapper">';

    foreach ($fields as $code => $field) {
      $fieldTitle = htmlspecialcharsbx((string)$field['TITLE']);
      $fieldType = (string)$field['TYPE'];
      $subName = $controlName . '[' . $code . ']';
      $subValue = $values[$code] ?? '';

      $html .= '<div class="cph-sub-row" data-code="' . htmlspecialcharsbx((string)$code) . '">';
      $html .= '<div class="cph-sub-title">' . $fieldTitle . ':</div>';
      $html .= '<div class="cph-sub-control">';

      $html .= match ($fieldType) {
        'text' => self::renderTextarea($subName, $subValue),
        'html' => self::renderHtmlEditor($subName, $subValue, $code, $arProperty),
        'date' => self::renderDate($subName, $subValue),
        'file' => self::renderFile($subName, $subValue),
        'element' => self::renderElement($subName, $subValue, $arProperty),
        default => self::renderString($subName, $subValue),
      };

      $html .= '</div>';
      $html .= '</div>';
    }

    $html .= '</div>';

    return $html;
  }

  private static function buildEditorIdFromName(string $subName): string
  {
    $clean = (string)preg_replace('/[^a-zA-Z0-9_]+/', '_', $subName);
    $clean = trim($clean, '_');

    return $clean !== '' ? 'cph_' . $clean : 'cph_editor_default';
  }

  private static function findHtmlValueInRequest(string $propId, string $code): ?string
  {
    if ($propId === '' || $code === '') {
      return null;
    }

    $sources = [];
    if (!empty($_POST) && is_array($_POST)) {
      $sources[] = $_POST;
    }
    if (!empty($_REQUEST) && is_array($_REQUEST)) {
      $sources[] = $_REQUEST;
    }

    $prefix = 'PROP' . $propId;
    $suffix = 'VALUE' . $code;

    foreach ($sources as $source) {
      foreach ($source as $key => $val) {
        if (
          is_string($key)
          && is_scalar($val)
          && str_starts_with($key, $prefix)
          && str_ends_with($key, $suffix)
        ) {
          $strVal = (string)$val;
          if (trim($strVal) !== '') {
            return $strVal;
          }
        }
      }
    }

    return null;
  }

  private static function resolveHtmlDraftValue(string $code, array $arProperty, mixed $subValue): string
  {
    if (is_string($subValue) && trim($subValue) !== '') {
      return $subValue;
    }

    $propId = (string)($arProperty['ID'] ?? '');
    $fromRequest = self::findHtmlValueInRequest($propId, $code);
    if ($fromRequest !== null) {
      return $fromRequest;
    }

    return is_scalar($subValue) ? (string)$subValue : '';
  }

  private static function renderHtmlEditor(string $subName, mixed $subValue, string $code, array $arProperty): string
  {
    if (!Loader::includeModule('fileman')) {
      return self::renderTextarea($subName, $subValue);
    }

    $htmlContent = self::resolveHtmlDraftValue($code, $arProperty, $subValue);
    $editorId = self::buildEditorIdFromName($subName);

    ob_start();
    \CFileMan::AddHTMLEditorFrame(
      $subName,
      $htmlContent,
      $editorId . '_type',
      'html',
      [
        'height' => 260,
        'width' => '100%',
      ],
      'N',
      0,
      '',
      '',
      $editorId,
      true,
      false,
      [
        'toolbar_config' => 'admin',
        'saveProp' => false,
        'site' => defined('SITE_ID') ? SITE_ID : 's1',
      ]
    );

    return (string)ob_get_clean();
  }

  private static function renderString(string $subName, mixed $subValue): string
  {
    $val = is_scalar($subValue) ? (string)$subValue : '';
    return '<input type="text" name="' . htmlspecialcharsbx($subName) . '" value="' . htmlspecialcharsbx($val) . '" size="50">';
  }

  private static function renderTextarea(string $subName, mixed $subValue): string
  {
    $val = is_scalar($subValue) ? (string)$subValue : '';
    return '<textarea name="' . htmlspecialcharsbx($subName) . '" rows="5" cols="55">' . htmlspecialcharsbx($val) . '</textarea>';
  }

  private static function renderDate(string $subName, mixed $subValue): string
  {
    $val = is_scalar($subValue) ? (string)$subValue : '';

    if (class_exists('\CAdminCalendar')) {
      $calendar = \CAdminCalendar::CalendarDate($subName, $val, 20, true);
      return '<div class="cph-date-control">' . $calendar . '</div>';
    }

    return '<input type="text" name="' . htmlspecialcharsbx($subName) . '" value="' . htmlspecialcharsbx($val) . '" size="20">';
  }

  private static function renderFile(string $subName, mixed $subValue): string
  {
    $fileId = 0;
    if (is_array($subValue) && isset($subValue['ID'])) {
      $fileId = (int)$subValue['ID'];
    } elseif (is_scalar($subValue) && (int)$subValue > 0) {
      $fileId = (int)$subValue;
    }

    $safeName = htmlspecialcharsbx($subName);
    $html = '<div class="cph-file-control">';

    if ($fileId > 0 && Loader::includeModule('main')) {
      $arFile = \CFile::GetFileArray($fileId);
      if (is_array($arFile)) {
        $fileName = htmlspecialcharsbx((string)($arFile['ORIGINAL_NAME'] ?? $arFile['FILE_NAME'] ?? ('#' . $fileId)));
        $fileSrc = htmlspecialcharsbx((string)($arFile['SRC'] ?? ''));

        $html .= '<div class="cph-file-current">';
        if ($fileSrc !== '') {
          $html .= '<a href="' . $fileSrc . '" target="_blank">' . $fileName . '</a> ';
        } else {
          $html .= '<span>' . $fileName . '</span> ';
        }
        $html .= '<input type="hidden" name="' . $safeName . '[OLD_ID]" value="' . $fileId . '">';
        $html .= '<label><input type="checkbox" name="' . $safeName . '[DEL]" value="Y"> '
          . htmlspecialcharsbx((string)Loc::getMessage('CUSTOM_COMPLEXPROPHTML_FILE_DELETE'))
          . '</label>';
        $html .= '</div>';
      }
    }

    $html .= '<input type="file" name="' . $safeName . '">';
    $html .= '</div>';

    return $html;
  }

  private static function prepareFileValue(mixed $subValue): ?int
  {
    if (!Loader::includeModule('main')) {
      return null;
    }

    if (is_array($subValue) && isset($subValue['name']) && (string)$subValue['name'] !== '') {
      $fileArray = $subValue;
      $fileArray['MODULE_ID'] = 'iblock';
      $oldId = isset($subValue['OLD_ID']) ? (int)$subValue['OLD_ID'] : 0;

      if ($oldId > 0) {
        \CFile::Delete($oldId);
      }

      $newId = (int)\CFile::SaveFile($fileArray, self::UPLOAD_SUBDIR);
      return $newId > 0 ? $newId : null;
    }

    if (is_array($subValue)) {
      $oldId = isset($subValue['OLD_ID']) ? (int)$subValue['OLD_ID'] : 0;
      $isDelete = (($subValue['DEL'] ?? '') === 'Y');

      if ($oldId > 0 && $isDelete) {
        \CFile::Delete($oldId);
        return null;
      }

      return $oldId > 0 ? $oldId : null;
    }

    if (is_scalar($subValue) && (int)$subValue > 0) {
      return (int)$subValue;
    }

    return null;
  }

  private static function renderElement(string $subName, mixed $subValue, array $arProperty): string
  {
    $elementId = is_scalar($subValue) ? trim((string)$subValue) : '';
    $safeName = htmlspecialcharsbx($subName);
    $safeValue = htmlspecialcharsbx($elementId);

    $linkHtml = '';
    $numericId = (int)$elementId;

    if ($numericId > 0 && Loader::includeModule('iblock')) {
      $res = \CIBlockElement::GetList(
        [],
        ['ID' => $numericId],
        false,
        ['nPageSize' => 1],
        ['ID', 'IBLOCK_ID', 'IBLOCK_TYPE_ID', 'NAME']
      );
      if ($arElement = $res->Fetch()) {
        $editUrl = '/bitrix/admin/iblock_element_edit.php'
          . '?IBLOCK_ID=' . (int)$arElement['IBLOCK_ID']
          . '&ID=' . (int)$arElement['ID']
          . '&type=' . urlencode((string)$arElement['IBLOCK_TYPE_ID'])
          . '&lang=' . urlencode((string)(defined('LANGUAGE_ID') ? LANGUAGE_ID : 'ru'));

        $elName = htmlspecialcharsbx((string)($arElement['NAME'] ?? ''));
        $linkHtml = ' <a class="cph-element-link" target="_blank" href="' . htmlspecialcharsbx($editUrl) . '">' . $elName . '</a>';
      }
    }

    $popupUrl = '/bitrix/admin/iblock_element_search.php'
      . '?lang=' . urlencode((string)(defined('LANGUAGE_ID') ? LANGUAGE_ID : 'ru'))
      . '&IBLOCK_ID=0'
      . '&n=' . urlencode($safeName)
      . '&k=';

    return '<div class="cph-element-control">'
      . '<input type="text" name="' . $safeName . '" id="' . $safeName . '" value="' . $safeValue . '" size="10" placeholder="ID">'
      . ' <input type="button" value="..." onclick="jsUtils.OpenWindow(\'' . htmlspecialcharsbx($popupUrl) . '\', 900, 700);">'
      . $linkHtml
      . '</div>';
  }

  private static function showSettingAssets(string $inputPrefix): void
  {
    if (!self::$showedCss) {
      self::$showedCss = true;
      echo '<style>
            .cph-settings-table { margin: 8px auto; border-collapse: collapse; }
            .cph-settings-table td { padding: 5px 8px; }
            .cph-setting-actions { margin-top: 8px; text-align: center; }
        </style>';
    }

    if (!self::$showedJs) {
      self::$showedJs = true;
      $safePrefix = \CUtil::JSEscape($inputPrefix);
      echo '<script>
            function cphAddSettingRow() {
                var table = document.getElementById("cph-settings-table");
                if (!table) {
                    return;
                }
                var rows = table.querySelectorAll("tr.cph-setting-row");
                if (!rows.length) {
                    return;
                }
                var lastRow = rows[rows.length - 1];
                var clone = lastRow.cloneNode(true);

                var codeInp = clone.querySelector(".cph-inp-code");
                var titleInp = clone.querySelector(".cph-inp-title");
                var sortInp = clone.querySelector(".cph-inp-sort");
                var typeSel = clone.querySelector(".cph-inp-type");

                if (codeInp) { codeInp.value = ""; }
                if (titleInp) { titleInp.value = ""; titleInp.removeAttribute("name"); }
                if (sortInp) { sortInp.value = "500"; sortInp.removeAttribute("name"); }
                if (typeSel) { typeSel.selectedIndex = 0; typeSel.removeAttribute("name"); }

                table.appendChild(clone);
            }

            (function() {
                var prefix = "' . $safePrefix . '";
                document.addEventListener("change", function(event) {
                    var target = event.target;
                    if (!target || !target.classList || !target.classList.contains("cph-inp-code")) {
                        return;
                    }
                    var row = target.closest("tr.cph-setting-row");
                    if (!row || !prefix) {
                        return;
                    }
                    var cleanCode = target.value.toUpperCase().replace(/[^A-Z0-9_]/g, "");
                    target.value = cleanCode;

                    var titleInp = row.querySelector(".cph-inp-title");
                    var sortInp = row.querySelector(".cph-inp-sort");
                    var typeSel = row.querySelector(".cph-inp-type");

                    if (cleanCode !== "") {
                        var baseName = prefix + "[FIELDS][" + cleanCode + "]";
                        if (titleInp) { titleInp.name = baseName + "[TITLE]"; }
                        if (sortInp) { sortInp.name = baseName + "[SORT]"; }
                        if (typeSel) { typeSel.name = baseName + "[TYPE]"; }
                    } else {
                        if (titleInp) { titleInp.removeAttribute("name"); }
                        if (sortInp) { sortInp.removeAttribute("name"); }
                        if (typeSel) { typeSel.removeAttribute("name"); }
                    }
                });
            })();
        </script>';
    }
  }

  private static function showEditorAssets(): void
  {
    if (!self::$showedCss) {
      self::$showedCss = true;
      echo '<style>
            .cph-field-wrapper { padding: 6px 0; }
            .cph-sub-row { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 10px; }
            .cph-sub-title { min-width: 150px; font-weight: normal; }
            .cph-sub-control { flex: 1 1 auto; }
            .cph-element-link { margin-left: 6px; }
            .cph-empty-settings { color: #808080; font-style: italic; }
        </style>';
    }

    if (!self::$showedJs) {
      self::$showedJs = true;
      echo '<script>
            document.addEventListener("click", function(event) {
                var toggleBtn = event.target.closest ? event.target.closest(".cph-toggle") : null;
                if (toggleBtn) {
                    event.preventDefault();
                    var wrapper = toggleBtn.closest(".cph-field-wrapper");
                    if (wrapper) {
                        wrapper.classList.toggle("cph-collapsed");
                        var rows = wrapper.querySelectorAll(".cph-sub-row");
                        var hidden = wrapper.classList.contains("cph-collapsed");
                        rows.forEach(function(r) {
                            r.style.display = hidden ? "none" : "";
                        });
                    }
                }
            });
        </script>';
    }
  }
}
