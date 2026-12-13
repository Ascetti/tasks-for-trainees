<?php

declare(strict_types=1);

use App\HttpHelper;

/** @var string $currentPath */
/** @var string $currentFolderName */
/** @var list<array{type: string, message: string}> $messages */
/** @var string $csrfToken */
?>
<!DOCTYPE html>
<html lang="ru">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Яндекс Диск — <?= HttpHelper::e($currentFolderName) ?></title>
  <link rel="stylesheet" href="/assets/style.css">
</head>

<body>
  <div class="app-container">
    <header class="app-header">
      <h1 class="app-title">Яндекс Диск</h1>
    </header>

    <?php require __DIR__ . '/explorer.php'; ?>
  </div>

  <?php if ($messages !== []): ?>
    <div class="toast-region" aria-live="polite" data-toast-region>
      <?php foreach ($messages as $msg): ?>
        <?php
        $type = ($msg['type'] ?? 'info') === 'error' ? 'error' : 'success';
        $text = (string) ($msg['message'] ?? '');
        ?>
        <div class="toast toast-<?= HttpHelper::e($type) ?>" role="alert" data-toast>
          <span class="toast__message"><?= HttpHelper::e($text) ?></span>
          <button type="button" class="toast__close" aria-label="Закрыть уведомление" data-toast-close>×</button>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <script src="/assets/main.js" defer></script>
</body>

</html>
