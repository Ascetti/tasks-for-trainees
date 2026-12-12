<?php

declare(strict_types=1);

use App\HttpHelper;

/** @var string $currentPath */
/** @var list<array{type: string, message: string}> $messages */
/** @var string $csrfToken */
?>
<!DOCTYPE html>
<html lang="ru">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Яндекс Диск - <?= HttpHelper::e($currentPath) ?></title>
  <link rel="stylesheet" href="/assets/style.css">
</head>

<body>
  <main class="container">
    <h1>Яндекс Диск</h1>

    <?php foreach ($messages as $msg): ?>
      <?php $typeClass = $msg['type'] === 'success' ? 'flash--success' : 'flash--error'; ?>
      <div class="flash <?= HttpHelper::e($typeClass) ?>">
        <?= HttpHelper::e((string) $msg['message']) ?>
      </div>
    <?php endforeach; ?>

    <?php require __DIR__ . '/explorer.php'; ?>
  </main>

  <script src="/assets/main.js" defer></script>
</body>

</html>
