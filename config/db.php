<?php
/**
 * Configuração de conexão PDO com o MySQL (XAMPP).
 * Em caso de ambiente novo, garante que o banco e as tabelas existam.
 */

declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'dashboard_ssti');
define('DB_USER', 'root');
define('DB_PASS', '');

function getDb(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Se o banco ainda não existir (código 1049), tenta criar a partir de schema.sql
        if ((int) ($e->errorInfo[1] ?? 0) === 1049) {
            $rootDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
            $tempPdo = new PDO($rootDsn, DB_USER, DB_PASS, $options);
            $schemaPath = __DIR__ . '/../database/schema.sql';
            if (is_file($schemaPath)) {
                $sql = file_get_contents($schemaPath);
                if ($sql !== false) {
                    $tempPdo->exec($sql);
                }
            }
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        }
        throw $e;
    }
}
