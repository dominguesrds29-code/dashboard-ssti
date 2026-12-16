<?php
/**
 * Configuração de conexão PDO com o MySQL (XAMPP / Produção).
 * Carrega variáveis de ambiente a partir do arquivo .env (padrão SECSA).
 */

declare(strict_types=1);

function carregarEnv(string $caminho): bool
{
    if (!is_file($caminho)) {
        return false;
    }
    $linhas = file($caminho, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($linhas === false) {
        return false;
    }
    foreach ($linhas as $linha) {
        $linha = trim($linha);
        if ($linha === '' || strpos($linha, '#') === 0) {
            continue;
        }
        $partes = explode('=', $linha, 2);
        if (count($partes) === 2) {
            $nome = trim($partes[0]);
            $valor = trim(trim($partes[1]), "\"'");
            putenv("$nome=$valor");
            $_ENV[$nome] = $valor;
            $_SERVER[$nome] = $valor;
        }
    }
    return true;
}

function envValue(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val !== false) {
        return (string) $val;
    }
    if (isset($_ENV[$key])) {
        return (string) $_ENV[$key];
    }
    if (isset($_SERVER[$key])) {
        return (string) $_SERVER[$key];
    }
    return $default;
}

$possiveisEnv = [
    __DIR__ . '/../.env',
    dirname(__DIR__, 2) . '/.env',
];
foreach ($possiveisEnv as $envPath) {
    if (carregarEnv($envPath)) {
        break;
    }
}

date_default_timezone_set(envValue('APP_TIMEZONE', 'America/Sao_Paulo'));

define('DB_HOST', envValue('DB_HOST', '127.0.0.1'));
define('DB_PORT', envValue('DB_PORT', '3306'));
define('DB_NAME', envValue('DB_DATABASE', 'dashboard_ssti'));
define('DB_USER', envValue('DB_USERNAME', 'root'));
define('DB_PASS', envValue('DB_PASSWORD', ''));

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
