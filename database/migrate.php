<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Core/Env.php';
require_once __DIR__ . '/../src/Core/Database.php';
require_once __DIR__ . '/../src/Database/Migrator.php';

Env::load(__DIR__ . '/../.env');

try {
    $pdo = Database::connection();
    Migrator::migrate($pdo, __DIR__ . '/schema.sql');
    echo "Migração PostgreSQL executada com sucesso!\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro na migração: ' . $e->getMessage() . "\n");
    exit(1);
}
