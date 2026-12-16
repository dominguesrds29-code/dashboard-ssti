<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = getDb();
    if ($method === 'POST') {
        $body = getJsonBody();
        $taskId = (int) ($body['task_id'] ?? 0);
        if ($taskId <= 0) {
            sendError('ID da tarefa inválido.', 422);
        }
        $eventText = requireParam($body, 'event_text', 'Descrição do evento');
        $author = cleanStr($body['author'] ?? '', 100);

        $stmt = $pdo->prepare("
            INSERT INTO task_events (task_id, author, event_text)
            VALUES (:task_id, :author, :event_text)
        ");
        $stmt->execute([
            ':task_id' => $taskId,
            ':author' => $author !== '' ? $author : 'SSTI',
            ':event_text' => $eventText,
        ]);

        // Atualiza timestamp da tarefa para refletir movimentação recente
        $touch = $pdo->prepare('UPDATE tasks SET updated_at = NOW() WHERE id = :id');
        $touch->execute([':id' => $taskId]);

        sendJson(['ok' => true, 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? getJsonBody()['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID do evento inválido.', 422);
        }
        $stmt = $pdo->prepare('DELETE FROM task_events WHERE id = :id');
        $stmt->execute([':id' => $id]);
        sendJson(['ok' => true]);
    }

    sendError('Método não suportado.', 405);
} catch (Throwable $e) {
    sendError('Erro ao registrar evento da tarefa: ' . $e->getMessage(), 500);
}
