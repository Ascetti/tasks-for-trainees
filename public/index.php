<?php

declare(strict_types=1);

use App\DiskController;
use App\FlashMessage;
use App\HttpHelper;
use App\PathHelper;
use App\Router;
use App\YandexDiskService;

require dirname(__DIR__) . '/vendor/autoload.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

$config = require dirname(__DIR__) . '/config/config.php';
$pathHelper = new PathHelper();
$flash = new FlashMessage();
$router = new Router();

$diskService = null;
$initError = '';

try {
  $token = (string) ($config['yandex_disk']['token'] ?? '');
  $diskService = new YandexDiskService($token);
} catch (Throwable $e) {
  $initError = $e->getMessage();
}

$controller = new DiskController($diskService, $pathHelper, $flash, $router, $initError);

$requestedPath = $router->resolvePath((string) ($_SERVER['REQUEST_URI'] ?? '/'));
$sortBy = (string) ($_GET['sort'] ?? 'name');
$sortDir = (string) ($_GET['dir'] ?? 'asc');

$sortQuery = [];
if ($sortBy !== 'name') {
  $sortQuery['sort'] = $sortBy;
}
if (strtolower($sortDir) === 'desc') {
  $sortQuery['dir'] = 'desc';
}

if (($_GET['action'] ?? '') === 'download') {
  $controller->download($requestedPath);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $redirectPath = $controller->handlePost($_POST, $_FILES);
  HttpHelper::redirect($router->buildUrl($redirectPath, $sortQuery));
}

$viewData = $controller->viewData($requestedPath, $sortBy, $sortDir);
if (!empty($viewData['redirectToRoot'])) {
  HttpHelper::redirect($router->buildUrl('/', $sortQuery));
}

extract($viewData, EXTR_SKIP);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
require dirname(__DIR__) . '/templates/layout.php';
