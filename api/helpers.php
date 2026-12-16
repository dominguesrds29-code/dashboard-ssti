<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';
requireAuthApi();

function sendJson(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sendError(string $message, int $status = 400): void
{
    sendJson(['ok' => false, 'error' => $message], $status);
}

function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        sendError('JSON inválido no corpo da requisição.', 400);
    }
    return $decoded;
}

function cleanStr(?string $val, int $maxLen = 500): string
{
    $s = trim((string) $val);
    if ($maxLen > 0 && mb_strlen($s) > $maxLen) {
        $s = mb_substr($s, 0, $maxLen);
    }
    return $s;
}

function requireParam(array $body, string $key, string $label): string
{
    $val = cleanStr($body[$key] ?? '', 2000);
    if ($val === '') {
        sendError("O campo \"{$label}\" é obrigatório.", 422);
    }
    return $val;
}
