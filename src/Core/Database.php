<?php

declare(strict_types=1);

/**
 * Conexão PDO PostgreSQL singleton com suporte a DATABASE_URL, PG* (Railway) e DB_*.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $databaseUrl = Env::get('DATABASE_URL', '');
        if ($databaseUrl !== '') {
            $parts = parse_url($databaseUrl);
            if ($parts === false || empty($parts['host'])) {
                throw new RuntimeException('DATABASE_URL inválida.');
            }
            $host = $parts['host'];
            $port = (string) ($parts['port'] ?? '5432');
            $db   = ltrim((string) ($parts['path'] ?? '/postgres'), '/');
            $user = urldecode((string) ($parts['user'] ?? 'postgres'));
            $pass = urldecode((string) ($parts['pass'] ?? ''));

            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $db);
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $q);
                if (!empty($q['sslmode'])) {
                    $dsn .= ';sslmode=' . $q['sslmode'];
                }
            }
        } elseif (Env::get('PGHOST', '') !== '') {
            $host = Env::get('PGHOST');
            $port = Env::get('PGPORT', '5432');
            $db   = Env::get('PGDATABASE', 'railway');
            $user = Env::get('PGUSER', 'postgres');
            $pass = Env::get('PGPASSWORD', '');

            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $db);
        } else {
            $host = Env::get('DB_HOST', '127.0.0.1');
            $port = Env::get('DB_PORT', '5432');
            $db   = Env::get('DB_NAME', 'keypanel_saas');
            $user = Env::get('DB_USER', 'postgres');
            $pass = Env::get('DB_PASS', '');

            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $db);
        }

        self::$pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return self::$pdo;
    }
}
