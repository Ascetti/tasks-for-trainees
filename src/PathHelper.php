<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;

/**
 * Вспомогательный класс для нормализации путей Яндекс Диска
 * и построения навигационных «хлебных крошек».
 */
final class PathHelper
{
  /**
   * Приводит путь к каноничному виду вида "/" или "/folder/subfolder".
   *
   * @throws InvalidArgumentException Если путь содержит запрещённые сегменты.
   */
  public function normalize(string $path): string
  {
    if (str_contains($path, "\0")) {
      throw new InvalidArgumentException('Путь содержит недопустимые символы.');
    }

    $normalized = str_replace('\\', '/', trim($path));

    if ($normalized === '' || $normalized === '/') {
      return '/';
    }

    $segments = explode('/', $normalized);
    $cleanSegments = [];

    foreach ($segments as $segment) {
      if ($segment === '' || $segment === '.') {
        continue;
      }

      if ($segment === '..') {
        throw new InvalidArgumentException('Выход за пределы текущей директории запрещён.');
      }

      $cleanSegments[] = $segment;
    }

    if ($cleanSegments === []) {
      return '/';
    }

    return '/' . implode('/', $cleanSegments);
  }

  /**
   * Объединяет базовый путь и дочерний сегмент/путь.
   */
  public function join(string $basePath, string $childPath): string
  {
    $base = $this->normalize($basePath);
    $child = $this->normalize($childPath);

    if ($child === '/') {
      return $base;
    }

    if ($base === '/') {
      return $child;
    }

    return $base . $child;
  }

  /**
   * Возвращает путь родительской директории.
   */
  public function parent(string $path): string
  {
    $normalized = $this->normalize($path);

    if ($normalized === '/') {
      return '/';
    }

    $lastSlashPos = strrpos($normalized, '/');
    if ($lastSlashPos === false || $lastSlashPos === 0) {
      return '/';
    }

    return substr($normalized, 0, $lastSlashPos);
  }

  /**
   * Формирует массив «хлебных крошек» для переданного пути.
   *
   * @return list<array{title: string, path: string}>
   */
  public function breadcrumbs(string $path, string $rootTitle = 'Диск'): array
  {
    $normalized = $this->normalize($path);

    $crumbs = [
      [
        'title' => $rootTitle,
        'path' => '/',
      ],
    ];

    if ($normalized === '/') {
      return $crumbs;
    }

    $currentPath = '';
    foreach (explode('/', ltrim($normalized, '/')) as $segment) {
      $currentPath .= '/' . $segment;
      $crumbs[] = [
        'title' => $segment,
        'path' => $currentPath,
      ];
    }

    return $crumbs;
  }
}
