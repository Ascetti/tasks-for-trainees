<?php

declare(strict_types=1);

namespace App;

/**
 * Маршрутизатор URL для path-based навигации по Яндекс Диску.
 */
final class Router
{
  /**
   * Извлекает путь ресурса на Яндекс Диске из REQUEST_URI.
   */
  public function resolvePath(string $requestUri): string
  {
    $rawPath = parse_url($requestUri, PHP_URL_PATH);
    if (!is_string($rawPath) || $rawPath === '' || $rawPath === '/' || $rawPath === '/index.php') {
      return '/';
    }

    return rawurldecode($rawPath);
  }

  /**
   * Собирает URL вида "/" или "/folder/subfolder" с опциональными query-параметрами.
   *
   * @param array<string, string> $query
   */
  public function buildUrl(string $diskPath = '/', array $query = []): string
  {
    $cleanPath = trim($diskPath);
    if ($cleanPath === '' || $cleanPath === '/') {
      $base = '/';
    } else {
      $segments = array_map(
        static fn(string $segment): string => rawurlencode($segment),
        explode('/', ltrim($cleanPath, '/'))
      );
      $base = '/' . implode('/', $segments);
    }

    if ($query === []) {
      return $base;
    }

    return $base . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
  }
}
