<?php
/**
 * Configuração de conexão PDO com o MySQL (XAMPP / Produção).
 * Carrega variáveis de ambiente do .env local ou dos projetos irmãos (padrão SECSA).
 */

declare(strict_types=1);

function parseEnvFile(string $caminho): array
{
    if (!is_file($caminho)) {
        return [];
    }
    $linhas = file($caminho, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($linhas === false) {
        return [];
    }
    $vars = [];
    foreach ($linhas as $linha) {
        $linha = trim($linha);
        if ($linha === '' || strpos($linha, '#') === 0) {
            continue;
        }
        $partes = explode('=', $linha, 2);
        if (count($partes) === 2) {
            $nome = trim($partes[0]);
            $valor = trim(trim($partes[1]), "\"'");
            $vars[$nome] = $valor;
        }
    }
    return $vars;
}

function applyEnvVars(array $vars, bool $overwrite = false): void
{
    foreach ($vars as $nome => $valor) {
        if (!$overwrite && (getenv($nome) !== false || isset($_ENV[$nome]))) {
            continue;
        }
        putenv("$nome=$valor");
        $_ENV[$nome] = $valor;
        $_SERVER[$nome] = $valor;
    }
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

// 1. Carrega .env próprio do dashboard-ssti (se existir)
$localEnv = parseEnvFile(__DIR__ . '/../.env');
if ($localEnv !== []) {
    applyEnvVars($localEnv, true);
}

// 2. Fallback para .env dos sistemas irmãos (mesmos caminhos do dashboad-secsa/auth.php)
$siblingEnvPaths = [
    __DIR__ . '/../../ctr_efetivo/public/.env',
    __DIR__ . '/../../ctr_efetivo/.env',
    __DIR__ . '/../../efetivosj/.env',
    dirname(__DIR__, 2) . '/.env',
];

foreach ($siblingEnvPaths as $envPath) {
    $siblingVars = parseEnvFile($envPath);
    if ($siblingVars === []) {
        continue;
    }
    // Preenche AUTH_DB_* a partir do sistema de efetivo caso não definido no .env local
    $authMap = [
        'AUTH_DB_HOST' => $siblingVars['DB_HOST'] ?? null,
        'AUTH_DB_PORT' => $siblingVars['DB_PORT'] ?? null,
        'AUTH_DB_DATABASE' => $siblingVars['DB_DATABASE'] ?? null,
        'AUTH_DB_USERNAME' => $siblingVars['DB_USERNAME'] ?? null,
        'AUTH_DB_PASSWORD' => $siblingVars['DB_PASSWORD'] ?? null,
    ];
    applyEnvVars(array_filter($authMap, static fn($v) => $v !== null), false);

    // Se não houver .env próprio no dashboard-ssti, herda também host/porta/usuário/senha do servidor
    if ($localEnv === []) {
        unset($siblingVars['DB_DATABASE']); // Mantém dashboard_ssti como banco padrão do painel
        applyEnvVars($siblingVars, false);
    }
    break;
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
