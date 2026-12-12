<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__);
$envFile = $rootPath . '/.env';

$env = [];
if (is_file($envFile) && is_readable($envFile)) {
  $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  if ($lines !== false) {
    foreach ($lines as $line) {
      $trimmed = trim($line);
      if ($trimmed === '' || str_starts_with($trimmed, '#')) {
        continue;
      }

      $parts = explode('=', $trimmed, 2);
      if (count($parts) !== 2) {
        continue;
      }

      $key = trim($parts[0]);
      $value = trim($parts[1]);

      if (
        (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
        (str_starts_with($value, "'") && str_ends_with($value, "'"))
      ) {
        $value = substr($value, 1, -1);
      }

      $env[$key] = $value;
    }
  }
}

$token = $env['YANDEX_DISK_TOKEN'] ?? ($_ENV['YANDEX_DISK_TOKEN'] ?? getenv('YANDEX_DISK_TOKEN'));

return [
  'yandex_disk' => [
    'token' => is_string($token) ? trim($token) : '',
  ],
];
