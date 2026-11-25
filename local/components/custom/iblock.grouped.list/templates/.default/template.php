<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
  die();
}

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;

/** @var array $arResult */
/** @var array $arParams */
/** @var CBitrixComponentTemplate $this */

Loc::loadMessages(__FILE__);
?>

<pre> <?php print_r($arResult) ?> </pre>

<div class="igl-wrapper">
  <?php if (empty($arResult['ITEMS'])): ?>
    <div class="igl-empty-state">
      <?= HtmlFilter::encode(Loc::getMessage('CUSTOM_IGL_EMPTY_GROUPS')) ?>
    </div>
  <?php else: ?>
    <?php foreach ($arResult['ITEMS'] as $iblockId => $items): ?>
      <?php
      $iblockId = (int)$iblockId;
      $iblockMeta = $arResult['IBLOCKS'][$iblockId] ?? [];
      $iblockTitle = (string)($iblockMeta['NAME'] ?? ('Инфоблок #' . $iblockId));
      $itemsCount = is_array($items) ? count($items) : 0;
      ?>
      <section class="igl-group">
        <header class="igl-group__header">
          <div class="igl-group__title-wrap">
            <h2 class="igl-group__title"><?= HtmlFilter::encode($iblockTitle) ?></h2>
            <!-- <span class="igl-group__badge">ID <?= $iblockId ?></span> -->
          </div>
          <span class="igl-group__count">
            <?= HtmlFilter::encode(Loc::getMessage('CUSTOM_IGL_ITEMS_COUNT', ['#COUNT#' => (string)$itemsCount])) ?>
          </span>
        </header>
        <?php if (empty($items)): ?>
          <div class="igl-group__empty">
            <?= HtmlFilter::encode(Loc::getMessage('CUSTOM_IGL_EMPTY_ITEMS')) ?>
          </div>
        <?php else: ?>
          <div class="igl-grid">
            <?php foreach ($items as $item): ?>
              <?php
              $name = (string)($item['NAME'] ?? '');
              $previewText = trim(strip_tags((string)($item['PREVIEW_TEXT'] ?? '')));
              $picture = is_array($item['PICTURE_FILE'] ?? null) ? $item['PICTURE_FILE'] : null;
              $pictureSrc = !empty($picture['SRC']) ? (string)$picture['SRC'] : '';
              $dateFormatted = '';
              $rawDate = $item['ACTIVE_FROM'] ?? $item['DATE_CREATE'] ?? null;
              if ($rawDate instanceof \Bitrix\Main\Type\DateTime) {
                $dateFormatted = $rawDate->format('d.m.Y');
              } elseif (is_string($rawDate) && $rawDate !== '') {
                $dateFormatted = FormatDate('d.m.Y', MakeTimeStamp($rawDate));
              }
              ?>
              <article class="igl-card">
                <div class="igl-card__media">
                  <?php if ($pictureSrc !== ''): ?>
                    <img
                      class="igl-card__img"
                      src="<?= HtmlFilter::encode($pictureSrc) ?>"
                      alt="<?= HtmlFilter::encode($name) ?>"
                      loading="lazy">
                  <?php else: ?>
                    <div class="igl-card__placeholder" aria-hidden="true">
                      <span class="igl-card__placeholder-icon">◫</span>
                      <span class="igl-card__placeholder-text">
                        <?= HtmlFilter::encode(Loc::getMessage('CUSTOM_IGL_NO_IMAGE')) ?>
                      </span>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="igl-card__body">
                  <?php if ($dateFormatted !== ''): ?>
                    <time class="igl-card__date"><?= HtmlFilter::encode($dateFormatted) ?></time>
                  <?php endif; ?>
                  <h3 class="igl-card__title"><?= HtmlFilter::encode($name) ?></h3>
                  <?php if ($previewText !== ''): ?>
                    <p class="igl-card__text"><?= HtmlFilter::encode($previewText) ?></p>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
