<?php

declare(strict_types=1);

// Fallback de entrada na raiz para servidores (como Caddy/Railpack no Railway)
// que apontam o DocumentRoot para /app em vez de /app/public.
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$publicFile = __DIR__ . '/public' . $uri;

if ($uri !== '/' && is_file($publicFile)) {
    $realPublic = realpath(__DIR__ . '/public');
    $realTarget = realpath($publicFile);
    if ($realPublic !== false && $realTarget !== false && str_starts_with($realTarget, $realPublic)) {
        $ext = strtolower(pathinfo($realTarget, PATHINFO_EXTENSION));
        $mimes = [
            'css'  => 'text/css; charset=utf-8',
            'js'   => 'application/javascript; charset=utf-8',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'svg'  => 'image/svg+xml',
            'ico'  => 'image/x-icon',
        ];
        if (isset($mimes[$ext])) {
            header('Content-Type: ' . $mimes[$ext]);
            header('Cache-Control: public, max-age=86400');
            readfile($realTarget);
            exit;
        }
    }
}

require __DIR__ . '/public/index.php';
