<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Хранилище одноразовых (flash) уведомлений в сессии
 * для работы по паттерну Post/Redirect/Get.
 */
final class FlashMessage
{
  private const SESSION_KEY = '_flash_messages';

  public function __construct()
  {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      throw new RuntimeException('Сессия должна быть запущена до создания FlashMessage.');
    }

    if (!isset($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
      $_SESSION[self::SESSION_KEY] = [];
    }
  }

  /**
   * Добавляет одноразовое сообщение указанного типа (success, error, info).
   */
  public function add(string $type, string $message): void
  {
    $_SESSION[self::SESSION_KEY][] = [
      'type' => $type,
      'message' => $message,
    ];
  }

  public function info(string $message): void
  {
    $this->add('info', $message);
  }

  public function success(string $message): void
  {
    $this->add('success', $message);
  }

  public function error(string $message): void
  {
    $this->add('error', $message);
  }

  /**
   * Возвращает все накопленные сообщения и очищает их из сессии.
   *
   * @return list<array{type: string, message: string}>
   */
  public function consumeAll(): array
  {
    $messages = $_SESSION[self::SESSION_KEY] ?? [];
    $_SESSION[self::SESSION_KEY] = [];

    return is_array($messages) ? array_values($messages) : [];
  }
}
