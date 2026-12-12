<?php

declare(strict_types=1);

namespace App;

/**
 * Утилиты для работы с HTTP-ответами, экранированием вывода и CSRF-защитой.
 */
final class HttpHelper
{
  private const CSRF_SESSION_KEY = '_csrf_token';

  /**
   * Экранирует строку для безопасного вывода в HTML.
   */
  public static function e(string $value): string
  {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  }

  /**
   * Возвращает текущий CSRF-токен из сессии или создаёт новый.
   */
  public static function csrfToken(): string
  {
    if (!isset($_SESSION[self::CSRF_SESSION_KEY]) || !is_string($_SESSION[self::CSRF_SESSION_KEY])) {
      $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
    }

    return $_SESSION[self::CSRF_SESSION_KEY];
  }

  /**
   * Проверяет переданный CSRF-токен на совпадение с токеном в сессии.
   */
  public static function verifyCsrf(?string $token): bool
  {
    if (!is_string($token) || $token === '') {
      return false;
    }

    $expected = $_SESSION[self::CSRF_SESSION_KEY] ?? '';

    return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
  }

  /**
   * Выполняет HTTP-редирект и завершает выполнение скрипта.
   */
  public static function redirect(string $url): never
  {
    header('Location: ' . $url);
    exit;
  }
}
