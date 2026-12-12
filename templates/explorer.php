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
?>
<nav class="breadcrumbs" aria-label="Хлебные крошки">
  <?php foreach ($breadcrumbs as $index => $crumb): ?>
    <?php if ($index > 0): ?><span class="breadcrumbs__sep">/</span><?php endif; ?>
    <?php if ($crumb['path'] === $currentPath): ?>
      <strong class="breadcrumbs__current"><?= HttpHelper::e($crumb['title']) ?></strong>
    <?php else: ?>
      <a class="breadcrumbs__link" href="<?= HttpHelper::e($router->buildUrl($crumb['path'], $sortQuery)) ?>">
        <?= HttpHelper::e($crumb['title']) ?>
      </a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>

<section class="current-dir">
  <div class="current-dir__header">
    <?php if ($parentPath !== null): ?>
      <a class="action-link" href="<?= HttpHelper::e($router->buildUrl($parentPath, $sortQuery)) ?>">← Назад</a>
    <?php endif; ?>
    <h2 class="current-dir__title"><?= HttpHelper::e($currentFolderName) ?></h2>
  </div>

  <?php if ($currentPath !== '/'): ?>
    <div class="actions">
      <a class="action-link" href="<?= HttpHelper::e($router->buildUrl($currentPath, ['action' => 'download'])) ?>">Скачать папку</a>

      <details>
        <summary>Переименовать папку</summary>
        <div class="details-panel">
          <form method="post" action="<?= HttpHelper::e($router->buildUrl($currentPath, $sortQuery)) ?>" class="inline-form">
            <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
            <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
            <input type="hidden" name="action" value="rename_resource">
            <input type="hidden" name="source_path" value="<?= HttpHelper::e($currentPath) ?>">
            <input type="text" name="new_name" value="<?= HttpHelper::e($currentFolderName) ?>" required>
            <button type="submit">Сохранить</button>
          </form>
        </div>
      </details>

      <details>
        <summary>Переместить папку</summary>
        <div class="details-panel">
          <form method="post" action="<?= HttpHelper::e($router->buildUrl($currentPath, $sortQuery)) ?>" class="inline-form">
            <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
            <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
            <input type="hidden" name="action" value="move_resource">
            <input type="hidden" name="source_path" value="<?= HttpHelper::e($currentPath) ?>">
            <input type="text" name="target_dir" value="<?= HttpHelper::e($parentPath ?? '/') ?>" placeholder="/папка" required>
            <button type="submit">Переместить</button>
          </form>
        </div>
      </details>

      <form method="post" action="<?= HttpHelper::e($router->buildUrl($currentPath, $sortQuery)) ?>" class="inline-form" data-confirm="Удалить текущую папку «<?= HttpHelper::e($currentFolderName) ?>» и всё её содержимое в корзину?">
        <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
        <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
        <input type="hidden" name="action" value="delete_resource">
        <input type="hidden" name="target_path" value="<?= HttpHelper::e($currentPath) ?>">
        <button type="submit">Удалить папку</button>
      </form>
    </div>
  <?php endif; ?>
</section>

<section class="toolbar">
  <div class="card">
    <h3 class="card__title">Новая папка</h3>
    <form method="post" action="<?= HttpHelper::e($router->buildUrl($currentPath, $sortQuery)) ?>" class="inline-form">
      <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
      <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
      <input type="hidden" name="action" value="create_folder">
      <input type="text" name="folder_name" placeholder="Имя папки" required>
      <button type="submit">Создать</button>
    </form>
  </div>

  <div class="card">
    <h3 class="card__title">Загрузить файл</h3>
    <form method="post" action="<?= HttpHelper::e($router->buildUrl($currentPath, $sortQuery)) ?>" enctype="multipart/form-data" class="inline-form">
      <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
      <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
      <input type="hidden" name="action" value="upload_file">
      <input type="file" name="file" required>
      <button type="submit">Загрузить</button>
    </form>
  </div>

  <div class="card">
    <h3 class="card__title">Сортировка</h3>
    <form method="get" action="<?= HttpHelper::e($router->buildUrl($currentPath)) ?>" class="inline-form">
      <select name="sort">
        <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>По имени</option>
        <option value="size" <?= $sortBy === 'size' ? 'selected' : '' ?>>По размеру</option>
        <option value="modified" <?= $sortBy === 'modified' ? 'selected' : '' ?>>По дате изменения</option>
      </select>
      <select name="dir">
        <option value="asc" <?= $sortDir === 'asc' ? 'selected' : '' ?>>По возрастанию</option>
        <option value="desc" <?= $sortDir === 'desc' ? 'selected' : '' ?>>По убыванию</option>
      </select>
      <button type="submit">Применить</button>
    </form>
  </div>
</section>

<?php if ($items === []): ?>
  <p class="empty-state">В этой директории пока нет элементов.</p>
<?php else: ?>
  <table class="file-table">
    <thead>
      <tr>
        <th>Тип</th>
        <th>Название</th>
        <th>Размер</th>
        <th>Действия</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <?php
        $isDir = ($item['type'] ?? '') === 'dir';
        $itemPath = (string) ($item['path'] ?? '/');
        $itemName = (string) ($item['name'] ?? '');
        $size = $item['size'] ?? null;
        ?>
        <tr>
          <td class="file-table__type"><?= HttpHelper::e($isDir ? '📁 Папка' : '📄 Файл') ?></td>
          <td class="file-table__name">
            <?php if ($isDir): ?>
              <a href="<?= HttpHelper::e($router->buildUrl($itemPath, $sortQuery)) ?>">
                <strong><?= HttpHelper::e($itemName) ?></strong>
              </a>
            <?php else: ?>
              <?= HttpHelper::e($itemName) ?>
            <?php endif; ?>
          </td>
          <td class="file-table__size">
            <?= HttpHelper::e(!$isDir && $size !== null ? number_format((int) $size, 0, '.', ' ') . ' Б' : '—') ?>
          </td>
          <td class="file-table__actions">
            <div class="actions">
              <a class="action-link" href="<?= HttpHelper::e($router->buildUrl($itemPath, ['action' => 'download'])) ?>">
                Скачать
              </a>

              <details>
                <summary>Переименовать</summary>
                <div class="details-panel">
                  <form method="post" action="<?= HttpHelper::e($router->buildUrl($currentPath, $sortQuery)) ?>" class="inline-form">
                    <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
                    <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
                    <input type="hidden" name="action" value="rename_resource">
                    <input type="hidden" name="source_path" value="<?= HttpHelper::e($itemPath) ?>">
                    <input type="text" name="new_name" value="<?= HttpHelper::e($itemName) ?>" required>
                    <button type="submit">Сохранить</button>
                  </form>
                </div>
              </details>

              <details>
                <summary>Переместить</summary>
                <div class="details-panel">
                  <form method="post" action="<?= HttpHelper::e($router->buildUrl($currentPath, $sortQuery)) ?>" class="inline-form">
                    <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
                    <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
                    <input type="hidden" name="action" value="move_resource">
                    <input type="hidden" name="source_path" value="<?= HttpHelper::e($itemPath) ?>">
                    <input type="text" name="target_dir" value="<?= HttpHelper::e($currentPath) ?>" placeholder="/папка" required>
                    <button type="submit">Переместить</button>
                  </form>
                </div>
              </details>

              <?php if (!$isDir): ?>
                <details>
                  <summary>Заменить</summary>
                  <div class="details-panel">
                    <form method="post" action="<?= HttpHelper::e($router->buildUrl($currentPath, $sortQuery)) ?>" enctype="multipart/form-data" class="inline-form">
                      <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
                      <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
                      <input type="hidden" name="action" value="replace_file">
                      <input type="hidden" name="target_path" value="<?= HttpHelper::e($itemPath) ?>">
                      <input type="file" name="replacement_file" required>
                      <button type="submit">Заменить</button>
                    </form>
                  </div>
                </details>
              <?php endif; ?>

              <form method="post" action="<?= HttpHelper::e($router->buildUrl($currentPath, $sortQuery)) ?>" class="inline-form" data-confirm="Удалить «<?= HttpHelper::e($itemName) ?>» в корзину?">
                <input type="hidden" name="_csrf" value="<?= HttpHelper::e($csrfToken) ?>">
                <input type="hidden" name="current_path" value="<?= HttpHelper::e($currentPath) ?>">
                <input type="hidden" name="action" value="delete_resource">
                <input type="hidden" name="target_path" value="<?= HttpHelper::e($itemPath) ?>">
                <button type="submit">Удалить</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
