<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = getDb();
    if ($method === 'POST') {
        $body = getJsonBody();
        $title = requireParam($body, 'title', 'Título do aviso');
        $content = requireParam($body, 'content', 'Conteúdo');
        $author = cleanStr($body['author'] ?? '', 100);
        $level = cleanStr($body['level'] ?? 'info', 20);
        $pinned = !empty($body['pinned']) ? 1 : 0;

        if (!in_array($level, ['info', 'atencao', 'urgente'], true)) {
            $level = 'info';
        }

        $stmt = $pdo->prepare("
            INSERT INTO notices (title, content, author, level, pinned)
            VALUES (:title, :content, :author, :level, :pinned)
        ");
        $stmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':author' => $author !== '' ? $author : 'SSTI',
            ':level' => $level,
            ':pinned' => $pinned,
        ]);

        sendJson(['ok' => true, 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $body = getJsonBody();
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID inválido.', 422);
        }
        $pinned = !empty($body['pinned']) ? 1 : 0;
        $stmt = $pdo->prepare('UPDATE notices SET pinned = :pinned WHERE id = :id');
        $stmt->execute([':pinned' => $pinned, ':id' => $id]);
        sendJson(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? getJsonBody()['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID inválido.', 422);
        }
        $stmt = $pdo->prepare('DELETE FROM notices WHERE id = :id');
        $stmt->execute([':id' => $id]);
        sendJson(['ok' => true]);
    }

    sendError('Método não suportado.', 405);
} catch (Throwable $e) {
    sendError('Erro na operação de aviso: ' . $e->getMessage(), 500);
}
