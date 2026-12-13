<?php

declare(strict_types=1);

use App\HttpHelper;
use App\Router;

/** @var string $currentPath */
/** @var string $currentFolderName */
/** @var ?string $parentPath */
/** @var list<array{title: string, path: string}> $breadcrumbs */
/** @var list<array<string, mixed>> $items */
/** @var string $csrfToken */
/** @var string $sortBy */
/** @var string $sortDir */

$router = new Router();

$sortQuery = [];
if ($sortBy !== 'name') {
  $sortQuery['sort'] = $sortBy;
}
if ($sortDir === 'desc') {
  $sortQuery['dir'] = 'desc';
}

$formatSize = static function (mixed $bytes): string {
  if ($bytes === null || $bytes === '') {
    return '—';
  }
  $value = max(0, (float) $bytes);
  if ($value === 0.0) {
    return '0 Б';
  }
  $units = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];
  $index = min((int) floor(log($value, 1024)), count($units) - 1);
  $scaled = $value / (1024 ** $index);

  return $index === 0
    ? (string) (int) round($scaled) . ' ' . $units[$index]
    : number_format($scaled, 2, ',', ' ') . ' ' . $units[$index];
};

$formatModified = static function (mixed $rawDate): string {
  if (!is_string($rawDate) || trim($rawDate) === '') {
    return '—';
  }
  try {
    $dt = new DateTimeImmutable($rawDate);
    return $dt->format('d.m.Y H:i');
  } catch (Throwable) {
    return '—';
  }
};

$fileIcon = static function (string $name, bool $isDir): array {
  if ($isDir) {
    return ['glyph' => '📁', 'kind' => 'dir'];
  }
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  return match (true) {
    in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'], true) => ['glyph' => '🖼️', 'kind' => 'image'],
    in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'], true) => ['glyph' => '🗜️', 'kind' => 'archive'],
    in_array($ext, ['pdf', 'doc', 'docx', 'txt', 'md', 'rtf'], true) => ['glyph' => '📝', 'kind' => 'doc'],
    in_array($ext, ['xls', 'xlsx', 'csv', 'ods'], true) => ['glyph' => '📊', 'kind' => 'sheet'],
    in_array($ext, ['mp3', 'wav', 'ogg', 'mp4', 'mov', 'avi', 'mkv'], true) => ['glyph' => '🎬', 'kind' => 'media'],
    in_array($ext, ['php', 'js', 'ts', 'html', 'css', 'json', 'xml', 'sql', 'py', 'sh'], true) => ['glyph' => '💻', 'kind' => 'code'],
    default => ['glyph' => '📄', 'kind' => 'file'],
  };
};

$formActionUrl = HttpHelper::e($router->buildUrl($currentPath, $sortQuery));
?>

<section class="toolbar" aria-label="Панель управления">
  <div class="toolbar__actions">
    <button type="button" class="btn btn-primary" data-open-modal="create-folder">
      Создать папку
    </button>

    <form
      method="post"
      action="<?= $formActionUrl ?>"
      enctype="multipart/form-data"
      class="upload-inline"
      data-upload-form>
      <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
      <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
      <input type="hidden" name="action" value="upload_file">
      <label class="btn btn-secondary upload-inline__trigger">
        <span>Загрузить файл</span>
        <input type="file" name="file" class="upload-inline__input" data-upload-input required>
      </label>
      <span class="upload-inline__filename" data-upload-filename hidden></span>
      <button type="submit" class="btn btn-ghost btn-sm" data-upload-submit hidden>Загрузить</button>
    </form>
  </div>

  <form method="get" action="<?= HttpHelper::e($router->buildUrl($currentPath)) ?>" class="toolbar__filters">
    <label class="sr-only" for="filter-query">Фильтр по названию</label>
    <input
      id="filter-query"
      type="search"
      class="control control-sm"
      placeholder="Поиск в папке..."
      data-filter-input>

    <label class="sr-only" for="sort-field">Поле сортировки</label>
    <select id="sort-field" name="sort" class="control control-sm">
      <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>По имени</option>
      <option value="size" <?= $sortBy === 'size' ? 'selected' : '' ?>>По размеру</option>
      <option value="modified" <?= $sortBy === 'modified' ? 'selected' : '' ?>>По дате</option>
    </select>

    <label class="sr-only" for="sort-direction">Направление сортировки</label>
    <select id="sort-direction" name="dir" class="control control-sm">
      <option value="asc" <?= $sortDir === 'asc' ? 'selected' : '' ?>>По возрастанию</option>
      <option value="desc" <?= $sortDir === 'desc' ? 'selected' : '' ?>>По убыванию</option>
    </select>

    <button type="submit" class="btn btn-ghost btn-sm">Применить</button>
  </form>
</section>

<div class="explorer-panel">
  <nav class="breadcrumbs" aria-label="Хлебные крошки">
    <?php $lastIdx = count($breadcrumbs) - 1; ?>
    <?php foreach ($breadcrumbs as $idx => $crumb): ?>
      <?php if ($idx > 0): ?>
        <div class="breadcrumbs__chevron" aria-hidden="true">❯</div>
      <?php endif; ?>
      <?php if ($idx === $lastIdx || $crumb['path'] === $currentPath): ?>
        <span class="breadcrumbs__current" aria-current="page"><?= HttpHelper::e($crumb['title']) ?></span>
      <?php else: ?>
        <a class="breadcrumbs__link" href="<?= HttpHelper::e($router->buildUrl($crumb['path'], $sortQuery)) ?>">
          <?= HttpHelper::e($crumb['title']) ?>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>

  <?php if ($currentPath !== '/'): ?>
    <div class="dir-toolbar" aria-label="Текущая директория">
      <?php if ($parentPath !== null): ?>
        <a
          class="icon-action"
          href="<?= HttpHelper::e($router->buildUrl($parentPath, $sortQuery)) ?>"
          title="Назад"
          aria-label="Назад">⬅</a>
      <?php endif; ?>

      <h2 class="dir-toolbar__title"><?= HttpHelper::e($currentFolderName) ?></h2>

      <div class="dir-toolbar__actions">
        <button
          type="button"
          class="icon-action"
          title="Действия с текущей папкой"
          aria-label="Действия с текущей папкой"
          aria-expanded="false"
          data-menu-trigger="folder"
          data-path="<?= HttpHelper::e($currentPath) ?>"
          data-name="<?= HttpHelper::e($currentFolderName) ?>"
          data-parent="<?= HttpHelper::e($parentPath ?? '/') ?>"
          data-is-dir="1"
          data-is-current="1">⋮</button>
      </div>
    </div>
  <?php endif; ?>

  <main class="explorer-body">
    <?php if ($items === []): ?>
      <div class="empty-state">
        <p class="empty-state__title">Папка пуста</p>
        <p class="empty-state__text">Здесь пока нет файлов и папок.</p>
      </div>
    <?php else: ?>
      <ul class="resource-list" data-resource-list>
        <?php foreach ($items as $item): ?>
          <?php
          $isDir = ($item['type'] ?? '') === 'dir';
          $itemPath = (string) ($item['path'] ?? '/');
          $itemName = (string) ($item['name'] ?? '');
          $icon = $fileIcon($itemName, $isDir);
          $openUrl = $isDir ? $router->buildUrl($itemPath, $sortQuery) : '';
          $downloadUrl = $router->buildUrl($itemPath, ['action' => 'download']);
          ?>
          <li
            class="resource-row <?= $isDir ? 'resource-row-dir' : 'resource-row-file' ?>"
            data-search-name="<?= HttpHelper::e(mb_strtolower($itemName)) ?>"
            <?= $isDir ? 'data-folder-url="' . HttpHelper::e($openUrl) . '"' : '' ?>>
            <div class="resource-row__info">
              <span class="resource-row__icon" aria-hidden="true">
                <?= HttpHelper::e($icon['glyph']) ?>
              </span>
              <?php if ($isDir): ?>
                <a class="resource-row__name resource-row__name-dir" href="<?= HttpHelper::e($openUrl) ?>">
                  <?= HttpHelper::e($itemName) ?>
                </a>
              <?php else: ?>
                <span class="resource-row__name"><?= HttpHelper::e($itemName) ?></span>
              <?php endif; ?>
            </div>

            <div class="resource-row__meta">
              <span class="resource-row__date"><?= HttpHelper::e($formatModified($item['modified'] ?? null)) ?></span>
              <span class="resource-row__size"><?= HttpHelper::e(!$isDir ? $formatSize($item['size'] ?? null) : '—') ?></span>
              <div class="resource-row__actions">
                <a
                  class="row-btn"
                  href="<?= HttpHelper::e($downloadUrl) ?>"
                  title="Скачать"
                  aria-label="Скачать <?= HttpHelper::e($itemName) ?>">↓</a>
                <button
                  type="button"
                  class="row-btn"
                  title="Действия"
                  aria-label="Действия для <?= HttpHelper::e($itemName) ?>"
                  data-menu-trigger="item"
                  data-path="<?= HttpHelper::e($itemPath) ?>"
                  data-name="<?= HttpHelper::e($itemName) ?>"
                  data-parent="<?= HttpHelper::e($currentPath) ?>"
                  data-is-dir="<?= $isDir ? '1' : '0' ?>"
                  data-is-current="0">⋮</button>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </main>
</div>

<!-- Контекстное меню -->
<div class="context-menu" role="menu" hidden data-context-menu>
  <a class="context-menu__item" role="menuitem" href="#" data-ctx-download>Скачать</a>
  <button type="button" class="context-menu__item" role="menuitem" data-ctx-action="rename">Переименовать</button>
  <button type="button" class="context-menu__item" role="menuitem" data-ctx-action="copy">Копировать</button>
  <button type="button" class="context-menu__item" role="menuitem" data-ctx-action="move">Переместить</button>
  <button type="button" class="context-menu__item" role="menuitem" data-ctx-action="replace" data-ctx-file-only>Заменить</button>
  <button type="button" class="context-menu__item context-menu__item-danger" role="menuitem" data-ctx-action="delete">Удалить</button>
</div>

<!-- Единое модальное окно для действий -->
<div class="modal-overlay" hidden data-modal-overlay>
  <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="disk-modal-title" data-modal-dialog>
    <div class="modal-dialog__header">
      <h2 class="modal-dialog__title" id="disk-modal-title" data-modal-title>Действие</h2>
      <button type="button" class="modal-dialog__close" aria-label="Закрыть" data-modal-close>×</button>
    </div>

    <form method="post" action="<?= $formActionUrl ?>" class="modal-dialog__form" data-modal-form novalidate>
      <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
      <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
      <input type="hidden" name="action" value="" data-modal-action>
      <input type="hidden" name="source_path" value="" data-modal-source>
      <input type="hidden" name="target_path" value="" data-modal-target>

      <div class="modal-dialog__body">
        <p class="modal-dialog__text" data-modal-text hidden></p>

        <div class="modal-field" data-modal-group="text" hidden>
          <label class="modal-field__label" for="disk-modal-input" data-modal-input-label>Значение</label>
          <input id="disk-modal-input" type="text" name="" class="control" data-modal-input>
          <p class="modal-field__hint" data-modal-hint hidden></p>
          <p class="modal-field__error" role="alert" data-modal-error hidden></p>
        </div>

        <div class="modal-field" data-modal-group="file" hidden>
          <label class="modal-field__label" for="disk-modal-file">Выберите файл</label>
          <input id="disk-modal-file" type="file" name="replacement_file" class="control" data-modal-file>
          <p class="modal-field__error" role="alert" data-modal-file-error hidden></p>
        </div>
      </div>

      <div class="modal-dialog__footer">
        <button type="button" class="btn btn-ghost" data-modal-cancel>Отмена</button>
        <button type="submit" class="btn btn-primary" data-modal-submit>Сохранить</button>
      </div>
    </form>
  </div>
</div>
