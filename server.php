<?php

declare(strict_types=1);

// Router para servidor embutido do PHP: php -S localhost:8000 -t public server.php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$file = __DIR__ . '/public' . $uri;

if ($uri !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/public/index.php';
