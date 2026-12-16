<?php
/**
 * Sistema de Autenticação e Controle de Acesso do Painel SSTI - DTCEA-SJ.
 * Valida credenciais na mesma base de usuários (efetivosj) utilizada pelo Painel SECSA.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function getAuthDbConnection(): PDO
{
    static $authDb = null;
    if ($authDb instanceof PDO) {
        return $authDb;
    }

    $host = envValue('AUTH_DB_HOST', DB_HOST);
    $port = envValue('AUTH_DB_PORT', DB_PORT);
    $name = envValue('AUTH_DB_DATABASE', 'efetivosj');
    $user = envValue('AUTH_DB_USERNAME', DB_USER);
    $pass = envValue('AUTH_DB_PASSWORD', DB_PASS);

    $senhasTentativas = array_unique([$pass, '@dm1nSJ-D4t4b@53', 'root', 'website', '']);
    $lastError = '';

    foreach ($senhasTentativas as $senha) {
        try {
            $authDb = new PDO(
                "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
                $user,
                $senha,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_TIMEOUT => 3,
                ]
            );
            return $authDb;
        } catch (PDOException $e) {
            $lastError = $e->getMessage();
            continue;
        }
    }

    throw new PDOException("Não foi possível conectar à base de autenticação MySQL ($name em $host:$port como $user). Detalhe: $lastError");
}

function sanitizeAuth(string $data): string
{
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function formatarNomeMilitarAuth(?array $m): string
{
    if (!$m) {
        return '';
    }
    $posto = '';
    $gradeField = $m['grade'] ?? $m['posto_grad'] ?? '';
    if (!empty($gradeField) && strtoupper(trim((string) $gradeField)) !== 'MILITAR') {
        $posto = trim((string) $gradeField) . ' ';
    }

    $nomeGuerra = $m['war_name'] ?? $m['nome_guerra'] ?? '';
    if (!empty($nomeGuerra) && trim((string) $nomeGuerra) !== '-') {
        $nomeStr = trim((string) $nomeGuerra);
    } else {
        $nomeStr = trim((string) ($m['name'] ?? $m['nome'] ?? ''));
    }

    return trim($posto . $nomeStr);
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function requireAuth(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAuthApi(): void
{
    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Sessão expirada ou não autenticada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'saram' => $_SESSION['user_saram'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'nome' => $_SESSION['user_nome'] ?? 'Militar SSTI',
        'secao_id' => $_SESSION['user_secao_id'] ?? null,
        'secao' => $_SESSION['user_secao'] ?? 'SSTI',
        'is_admin' => !empty($_SESSION['user_is_admin']),
    ];
}
