<?php

declare(strict_types=1);

$uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$decodedPath = is_string($uriPath) ? rawurldecode($uriPath) : '/';
$publicDir = realpath(__DIR__);
$indexFile = realpath(__DIR__ . '/index.php');
$candidateFile = $publicDir !== false ? realpath($publicDir . '/' . ltrim($decodedPath, '/')) : false;

if (
  $publicDir !== false
  && $candidateFile !== false
  && $candidateFile !== $indexFile
  && str_starts_with($candidateFile, $publicDir . DIRECTORY_SEPARATOR)
  && is_file($candidateFile)
) {
  return false;
}

require __DIR__ . '/index.php';
