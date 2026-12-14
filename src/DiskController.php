<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class DiskController
{
  public function __construct(
    private readonly ?YandexDiskService $diskService,
    private readonly PathHelper $pathHelper,
    private readonly FlashMessage $flash,
    private readonly Router $router,
    private readonly string $initError = ''
  ) {
    if ($this->initError !== '') {
      $this->flash->error($this->initError);
    }
  }

  public function download(string $rawPath): void
  {
    $fallbackPath = '/';

    try {
      $resourcePath = $this->pathHelper->normalize($rawPath);
      $fallbackPath = $this->pathHelper->parent($resourcePath);

      if ($this->diskService === null) {
        throw new RuntimeException('Сервис Яндекс Диска не инициализирован.');
      }

      if ($resourcePath === '/') {
        throw new RuntimeException('Нельзя скачать корневую директорию.');
      }

      $info = $this->diskService->getResourceInfo($resourcePath);
      $isDir = ($info['type'] ?? '') === 'dir';

      $tmpFile = tempnam(sys_get_temp_dir(), 'yd_dl_');
      if ($tmpFile === false) {
        throw new RuntimeException('Не удалось создать временный файл для скачивания.');
      }

      try {
        $this->diskService->downloadResource($resourcePath, $tmpFile, true);

        $baseName = basename($resourcePath);
        $downloadName = $isDir && !str_ends_with(strtolower($baseName), '.zip')
          ? $baseName . '.zip'
          : $baseName;

        $size = is_file($tmpFile) ? (int) filesize($tmpFile) : 0;

        header('Content-Description: File Transfer');
        header('Content-Type: ' . ($isDir ? 'application/zip' : 'application/octet-stream'));
        header(
          'Content-Disposition: attachment; filename="' . rawurlencode($downloadName) . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName)
        );
        header('Content-Length: ' . $size);
        header('Cache-Control: no-store, must-revalidate');

        readfile($tmpFile);
      } finally {
        if (is_file($tmpFile)) {
          @unlink($tmpFile);
        }
      }

      exit;
    } catch (Throwable $e) {
      $this->flash->error($e->getMessage());
      HttpHelper::redirect($this->router->buildUrl($fallbackPath));
    }
  }

  /**
   * @param array<string, mixed> $post
   * @param array<string, mixed> $files
   */
  public function handlePost(array $post, array $files): string
  {
    $redirectPath = '/';

    try {
      $rawCurrentPath = isset($post['current_path']) ? (string) $post['current_path'] : '/';
      $currentPath = $this->pathHelper->normalize($rawCurrentPath);
      $redirectPath = $currentPath;

      $csrf = isset($post['_csrf']) ? (string) $post['_csrf'] : null;
      if (!HttpHelper::verifyCsrf($csrf)) {
        throw new RuntimeException('Неверный CSRF-токен. Обновите страницу и повторите действие.');
      }

      if ($this->diskService === null) {
        throw new RuntimeException('Сервис Яндекс Диска не инициализирован.');
      }

      $action = isset($post['action']) ? (string) $post['action'] : '';

      $redirectPath = match ($action) {
        'create_folder' => $this->createFolder($currentPath, $post),
        'upload_file' => $this->uploadFile($currentPath, $files),
        'replace_file' => $this->replaceFile($currentPath, $post, $files),
        'rename_resource' => $this->renameResource($currentPath, $post),
        'copy_resource' => $this->copyResource($currentPath, $post),
        'move_resource' => $this->moveResource($currentPath, $post),
        'delete_resource' => $this->deleteResource($currentPath, $post),
        default => throw new RuntimeException('Неизвестное действие.'),
      };
    } catch (Throwable $e) {
      $this->flash->error($e->getMessage());
    }

    return $redirectPath;
  }

  /**
   * @return array{
   *     currentPath: string,
   *     currentFolderName: string,
   *     parentPath: ?string,
   *     breadcrumbs: list<array{title: string, path: string}>,
   *     items: list<array<string, mixed>>,
   *     messages: list<array{type: string, message: string}>,
   *     csrfToken: string,
   *     sortBy: string,
   *     sortDir: string,
   *     redirectToRoot: bool
   * }
   */
  public function viewData(string $rawPath, string $rawSort = 'name', string $rawDir = 'asc'): array
  {
    $currentPath = '/';
    $items = [];
    $sortBy = in_array($rawSort, ['name', 'size', 'modified'], true) ? $rawSort : 'name';
    $sortDir = in_array($rawDir, ['asc', 'desc'], true) ? $rawDir : 'asc';
    $redirectToRoot = false;

    try {
      $currentPath = $this->pathHelper->normalize($rawPath);

      if ($this->diskService !== null) {
        $items = $this->listFolderWithRetry($currentPath, $sortBy, $sortDir);
      }
    } catch (Throwable $e) {
      $this->flash->error($e->getMessage());
      if ($currentPath !== '/') {
        $redirectToRoot = true;
        $currentPath = '/';
      }
    }

    $isRoot = $currentPath === '/';
    $breadcrumbs = $this->pathHelper->breadcrumbs($currentPath, 'Диск');
    $currentFolderName = $isRoot ? 'Диск' : (string) ($breadcrumbs[count($breadcrumbs) - 1]['title'] ?? basename($currentPath));

    return [
      'currentPath' => $currentPath,
      'currentFolderName' => $currentFolderName,
      'parentPath' => $isRoot ? null : $this->pathHelper->parent($currentPath),
      'breadcrumbs' => $breadcrumbs,
      'items' => $items,
      'messages' => $this->flash->consumeAll(),
      'csrfToken' => HttpHelper::csrfToken(),
      'sortBy' => $sortBy,
      'sortDir' => $sortDir,
      'redirectToRoot' => $redirectToRoot,
    ];
  }

  /**
   * Небольшой повтор чтения директории на случай, если Яндекс Диск ещё завершает обработку операции
   *
   * @return list<array<string, mixed>>
   */
  private function listFolderWithRetry(string $path, string $sortBy, string $sortDir): array
  {
    assert($this->diskService !== null);

    $attempts = 3;
    $lastException = null;

    for ($i = 0; $i < $attempts; $i++) {
      try {
        return $this->diskService->listFolder($path, $sortBy, $sortDir);
      } catch (Throwable $e) {
        $lastException = $e;
        if ($i < $attempts - 1) {
          usleep(250_000);
        }
      }
    }

    throw $lastException ?? new RuntimeException("Не удалось прочитать директорию: {$path}");
  }

  /**
   * @param array<string, mixed> $post
   */
  private function createFolder(string $currentPath, array $post): string
  {
    $folderName = trim((string) ($post['folder_name'] ?? ''));
    $this->assertValidItemName($folderName);

    $targetPath = $this->pathHelper->join($currentPath, '/' . $folderName);
    $this->diskService?->createFolder($targetPath);
    $this->flash->success("Папка «{$folderName}» создана.");

    return $currentPath;
  }

  /**
   * @param array<string, mixed> $files
   */
  private function uploadFile(string $currentPath, array $files): string
  {
    [$tmpName, $origName] = $this->extractUploadedFile($files['file'] ?? null, 'Выберите файл для загрузки.');
    $targetPath = $this->pathHelper->join($currentPath, '/' . $origName);

    $this->diskService?->uploadFile($targetPath, $tmpName, false);
    $this->flash->success("Файл «{$origName}» загружен.");

    return $currentPath;
  }

  /**
   * @param array<string, mixed> $post
   * @param array<string, mixed> $files
   */
  private function replaceFile(string $currentPath, array $post, array $files): string
  {
    $oldFilePath = $this->pathHelper->normalize((string) ($post['target_path'] ?? ''));
    if ($oldFilePath === '/') {
      throw new RuntimeException('Некорректный путь заменяемого файла.');
    }

    [$tmpName, $newName] = $this->extractUploadedFile(
      $files['replacement_file'] ?? null,
      'Выберите новый файл для замены.'
    );

    $targetDir = $this->pathHelper->parent($oldFilePath);
    $newFilePath = $this->pathHelper->join($targetDir, '/' . $newName);

    if ($oldFilePath !== $newFilePath && $this->resourceExistsInFolder($targetDir, $newName)) {
      throw new RuntimeException("Ресурс «{$newName}» уже существует. Замена на существующее имя запрещена.");
    }

    $this->diskService?->uploadFile($newFilePath, $tmpName, true);

    if ($oldFilePath !== $newFilePath) {
      $this->diskService?->deleteResource($oldFilePath, false);
    }

    $this->flash->success("Файл заменён на «{$newName}».");

    return $currentPath;
  }

  /**
   * @param array<string, mixed> $post
   */
  private function renameResource(string $currentPath, array $post): string
  {
    $sourcePath = $this->pathHelper->normalize((string) ($post['source_path'] ?? ''));
    $newName = trim((string) ($post['new_name'] ?? ''));

    if ($sourcePath === '/') {
      throw new InvalidArgumentException('Корневую директорию нельзя переименовать.');
    }
    $this->assertValidItemName($newName);

    $parentPath = $this->pathHelper->parent($sourcePath);
    $destinationPath = $this->pathHelper->join($parentPath, '/' . $newName);
    $this->diskService?->moveResource($sourcePath, $destinationPath, false);
    $this->flash->success("Ресурс переименован в «{$newName}».");

    return $sourcePath === $currentPath ? $destinationPath : $currentPath;
  }

  /**
   * @param array<string, mixed> $post
   */
  private function copyResource(string $currentPath, array $post): string
  {
    $sourcePath = $this->pathHelper->normalize((string) ($post['source_path'] ?? ''));
    $targetDir = $this->pathHelper->normalize((string) ($post['target_dir'] ?? '/'));

    if ($sourcePath === '/') {
      throw new RuntimeException('Нельзя скопировать корневую директорию.');
    }

    $sourceDir = $this->pathHelper->parent($sourcePath);
    $itemName = basename($sourcePath);

    if ($sourceDir === $targetDir && $this->resourceExistsInFolder($targetDir, $itemName)) {
      throw new RuntimeException("Ресурс «{$itemName}» уже существует в текущей директории \"{$targetDir}\".");
    }

    $destinationPath = $this->pathHelper->join($targetDir, '/' . basename($sourcePath));
    $this->diskService?->copyResource($sourcePath, $destinationPath, false);
    $this->flash->success("Ресурс скопирован в «{$targetDir}».");

    return $currentPath;
  }

  /**
   * @param array<string, mixed> $post
   */
  private function moveResource(string $currentPath, array $post): string
  {
    $sourcePath = $this->pathHelper->normalize((string) ($post['source_path'] ?? ''));
    $targetDir = $this->pathHelper->normalize((string) ($post['target_dir'] ?? '/'));

    if ($sourcePath === '/') {
      throw new RuntimeException('Нельзя переместить корневую директорию.');
    }

    $destinationPath = $this->pathHelper->join($targetDir, '/' . basename($sourcePath));
    $this->diskService?->moveResource($sourcePath, $destinationPath, false);
    $this->flash->success("Ресурс перемещён в «{$targetDir}».");

    return $sourcePath === $currentPath ? $destinationPath : $currentPath;
  }

  /**
   * @param array<string, mixed> $post
   */
  private function deleteResource(string $currentPath, array $post): string
  {
    $targetPath = $this->pathHelper->normalize((string) ($post['target_path'] ?? ''));
    if ($targetPath === '/') {
      throw new RuntimeException('Нельзя удалить корневую директорию.');
    }

    $this->diskService?->deleteResource($targetPath, false);
    $this->flash->success('Ресурс «' . basename($targetPath) . '» перемещён в корзину.');

    return $targetPath === $currentPath ? $this->pathHelper->parent($currentPath) : $currentPath;
  }

  /**
   * @return array{0: string, 1: string}
   */
  private function extractUploadedFile(mixed $file, string $missingMessage): array
  {
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
      throw new RuntimeException($missingMessage);
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $origName = basename((string) ($file['name'] ?? ''));

    if ($tmpName === '' || $origName === '') {
      throw new RuntimeException('Некорректные данные загружаемого файла.');
    }

    return [$tmpName, $origName];
  }

  private function assertValidItemName(string $name): void
  {
    if ($name === '') {
      throw new InvalidArgumentException('Имя не может быть пустым.');
    }

    if (str_contains($name, '/') || str_contains($name, '\\')) {
      throw new InvalidArgumentException('Имя не должно содержать символы «/» и «\».');
    }
  }

  private function resourceExistsInFolder(string $dirPath, string $itemName): bool
  {
    if ($this->diskService === null) {
      return false;
    }

    $items = $this->diskService->listFolder($dirPath);
    foreach ($items as $item) {
      if ((string) ($item['name'] ?? '') === $itemName) {
        return true;
      }
    }

    return false;
  }
}
