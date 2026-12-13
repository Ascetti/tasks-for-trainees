<?php

declare(strict_types=1);

namespace App;

use Arhitector\Yandex\Client\Exception\ForbiddenException;
use Arhitector\Yandex\Client\Exception\NotFoundException;
use Arhitector\Yandex\Client\Exception\ServiceException;
use Arhitector\Yandex\Client\Exception\UnauthorizedException;
use Arhitector\Yandex\Disk;
use Arhitector\Yandex\Disk\Exception\AlreadyExistsException;
use Arhitector\Yandex\Disk\Exception\OutOfSpaceException;
use Arhitector\Yandex\Disk\Resource\Closed;
use RuntimeException;
use Throwable;

/**
 * Сервисный слой для работы с Яндекс Диском через SDK arhitector/yandex.
 */
final class YandexDiskService
{
  private const ALLOWED_SORT_FIELDS = ['name', 'size', 'modified'];
  private const ALLOWED_SORT_DIRS = ['asc', 'desc'];

  private Disk $disk;

  public function __construct(string $token)
  {
    $cleanToken = trim($token);
    if ($cleanToken === '') {
      throw new RuntimeException('Не задан YANDEX_DISK_TOKEN в конфигурации.');
    }

    $this->disk = new Disk($cleanToken);
  }

  /**
   * Возвращает отсортированный список элементов указанной директории.
   *
   * @return list<array{
   *     name: string,
   *     path: string,
   *     type: string,
   *     mime_type: ?string,
   *     size: ?int,
   *     modified: ?string
   * }>
   */
  public function listFolder(string $path = '/', string $sortBy = 'name', string $sortDir = 'asc'): array
  {
    $field = in_array($sortBy, self::ALLOWED_SORT_FIELDS, true) ? $sortBy : 'name';
    $direction = in_array($sortDir, self::ALLOWED_SORT_DIRS, true) ? $sortDir : 'asc';
    $multiplier = $direction === 'desc' ? -1 : 1;

    $resource = $this->getResource($path);
    $items = $resource->items;

    if ($items === null) {
      return [];
    }

    $result = [];
    foreach ($items as $item) {
      $raw = (array) $item->toArray();
      $isDir = (bool) $item->isDir();
      $isFile = (bool) $item->isFile();
      $cleanPath = $this->stripDiskPrefix((string) ($raw['path'] ?? ''));

      $result[] = [
        'name' => (string) ($raw['name'] ?? basename($cleanPath)),
        'path' => $cleanPath !== '' ? $cleanPath : '/',
        'type' => $isDir ? 'dir' : ($isFile ? 'file' : 'other'),
        'mime_type' => isset($raw['mime_type']) ? (string) $raw['mime_type'] : null,
        'size' => isset($raw['size']) ? (int) $raw['size'] : null,
        'modified' => isset($raw['modified']) ? (string) $raw['modified'] : null,
      ];
    }

    usort($result, static function (array $a, array $b) use ($field, $multiplier): int {
      if ($a['type'] === 'dir' && $b['type'] !== 'dir') {
        return -1;
      }
      if ($a['type'] !== 'dir' && $b['type'] === 'dir') {
        return 1;
      }

      $cmp = match ($field) {
        'size' => ((int) ($a['size'] ?? -1)) <=> ((int) ($b['size'] ?? -1)),
        'modified' => strcmp((string) ($a['modified'] ?? ''), (string) ($b['modified'] ?? '')),
        default => strnatcasecmp($a['name'], $b['name']),
      };

      if ($cmp === 0) {
        $cmp = strnatcasecmp($a['name'], $b['name']);
      }

      return $cmp * $multiplier;
    });

    return $result;
  }

  /**
   * Возвращает метаданные ресурса (в том числе для текущей папки).
   *
   * @return array{
   *     name: string,
   *     path: string,
   *     type: string,
   *     mime_type: ?string,
   *     size: ?int,
   *     modified: ?string
   * }
   */
  public function getResourceInfo(string $path): array
  {
    return $this->execute(function () use ($path): array {
      $resource = $this->getResource($path);
      $raw = (array) $resource->toArray();
      $isDir = (bool) $resource->isDir();
      $isFile = (bool) $resource->isFile();
      $cleanPath = $this->stripDiskPrefix((string) ($raw['path'] ?? $path));

      return [
        'name' => (string) ($raw['name'] ?? ($cleanPath === '/' ? 'Корень' : basename($cleanPath))),
        'path' => $cleanPath !== '' ? $cleanPath : '/',
        'type' => $isDir ? 'dir' : ($isFile ? 'file' : 'other'),
        'mime_type' => isset($raw['mime_type']) ? (string) $raw['mime_type'] : null,
        'size' => isset($raw['size']) ? (int) $raw['size'] : null,
        'modified' => isset($raw['modified']) ? (string) $raw['modified'] : null,
      ];
    }, "Не удалось получить информацию о ресурсе: {$path}");
  }

  /**
   * Создаёт новую директорию по указанному пути.
   */
  public function createFolder(string $path): void
  {
    $this->execute(function () use ($path): void {
      $resource = $this->getResource($path);
      if (!$resource->has()) {
        $resource->create();
      }
    }, "Не удалось создать папку: {$path}");
  }

  /**
   * Загружает локальный файл на Яндекс Диск.
   */
  public function uploadFile(string $remotePath, string $localFilePath, bool $overwrite = false): void
  {
    if (!is_file($localFilePath) || !is_readable($localFilePath)) {
      throw new RuntimeException('Загружаемый файл недоступен на сервере.');
    }

    $this->execute(function () use ($remotePath, $localFilePath, $overwrite): void {
      $resource = $this->getResource($remotePath);
      $resource->upload($localFilePath, $overwrite);
    }, "Не удалось загрузить файл по пути: {$remotePath}");
  }

  /**
   * Копирует ресурс на Яндекс Диске.
   */
  public function copyResource(string $sourcePath, string $targetPath, bool $overwrite = false): void
  {
    $this->execute(function () use ($sourcePath, $targetPath, $overwrite): void {
      $resource = $this->getResource($sourcePath);
      $resource->copy($targetPath, $overwrite);
    }, "Не удалось скопировать ресурс: {$sourcePath}");
  }

  /**
   * Перемещает или переименовывает ресурс на Яндекс Диске.
   */
  public function moveResource(string $sourcePath, string $targetPath, bool $overwrite = false): void
  {
    $this->execute(function () use ($sourcePath, $targetPath, $overwrite): void {
      $resource = $this->getResource($sourcePath);
      $resource->move($targetPath, $overwrite);
    }, "Не удалось переместить или переименовать ресурс: {$sourcePath}");
  }

  /**
   * Удаляет файл или папку (по умолчанию в корзину).
   */
  public function deleteResource(string $path, bool $permanently = false): void
  {
    $this->execute(function () use ($path, $permanently): void {
      $resource = $this->getResource($path);
      $resource->delete($permanently);
    }, "Не удалось удалить ресурс: {$path}");
  }

  /**
   * Скачивает файл или папку с Яндекс Диска в локальный файл.
   */
  public function downloadResource(string $remotePath, string $localTargetPath, bool $overwrite = true): void
  {
    $this->execute(function () use ($remotePath, $localTargetPath, $overwrite): void {
      $resource = $this->getResource($remotePath);
      $resource->download($localTargetPath, $overwrite);
    }, "Не удалось скачать ресурс: {$remotePath}");
  }

  private function getResource(string $path): Closed
  {
    $targetPath = $path === '' ? '/' : $path;

    /** @var Closed $resource */
    $resource = $this->disk->getResource($targetPath);

    return $resource;
  }

  private function stripDiskPrefix(string $sdkPath): string
  {
    if (str_starts_with($sdkPath, 'disk:/')) {
      $rest = substr($sdkPath, 5);
      return $rest === '' ? '/' : $rest;
    }

    return $sdkPath;
  }

  /**
   * @template T
   * @param callable(): T $callback
   * @return T
   */
  private function execute(callable $callback, string $fallbackMessage): mixed
  {
    try {
      return $callback();
    } catch (UnauthorizedException $e) {
      throw new RuntimeException('Ошибка авторизации: проверьте OAuth-токен Яндекс Диска.', 0, $e);
    } catch (ForbiddenException $e) {
      throw new RuntimeException('Недостаточно прав токена для выполнения операции.', 0, $e);
    } catch (NotFoundException $e) {
      $details = trim($e->getMessage());
      $suffix = $details !== '' ? " ({$details})" : '';
      throw new RuntimeException("Указанный ресурс не найден на Яндекс Диске{$suffix}.", 0, $e);
    } catch (AlreadyExistsException $e) {
      $details = trim($e->getMessage());
      $suffix = $details !== '' ? " ({$details})" : '';
      throw new RuntimeException("Ресурс с таким именем уже существует{$suffix}.", 0, $e);
    } catch (OutOfSpaceException $e) {
      throw new RuntimeException('Недостаточно свободного места на Яндекс Диске.', 0, $e);
    } catch (ServiceException $e) {
      throw new RuntimeException('Ошибка API Яндекс Диска: ' . $e->getMessage(), 0, $e);
    } catch (RuntimeException $e) {
      throw $e;
    } catch (Throwable $e) {
      throw new RuntimeException($fallbackMessage . ': ' . $e->getMessage(), 0, $e);
    }
  }
}
