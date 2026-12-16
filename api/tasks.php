<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = getDb();
    if ($method === 'POST') {
        $body = getJsonBody();
        $title = requireParam($body, 'title', 'Título');
        $description = cleanStr($body['description'] ?? '', 4000);
        $status = cleanStr($body['status'] ?? 'pendente', 30);
        $priority = cleanStr($body['priority'] ?? 'media', 30);
        $assignee = cleanStr($body['assignee'] ?? '', 100);
        $dueDate = cleanStr($body['due_date'] ?? '', 20);
        $initialEvent = cleanStr($body['initial_event'] ?? '', 2000);

        $validStatus = ['pendente', 'em_andamento', 'aguardando', 'concluida'];
        $validPriority = ['baixa', 'media', 'alta', 'urgente'];
        if (!in_array($status, $validStatus, true)) {
            $status = 'pendente';
        }
        if (!in_array($priority, $validPriority, true)) {
            $priority = 'media';
        }

        $stmt = $pdo->prepare("
            INSERT INTO tasks (title, description, status, priority, assignee, due_date)
            VALUES (:title, :description, :status, :priority, :assignee, :due_date)
        ");
        $stmt->execute([
            ':title' => $title,
            ':description' => $description !== '' ? $description : null,
            ':status' => $status,
            ':priority' => $priority,
            ':assignee' => $assignee !== '' ? $assignee : null,
            ':due_date' => $dueDate !== '' ? $dueDate : null,
        ]);

        $taskId = (int) $pdo->lastInsertId();

        if ($initialEvent !== '') {
            $evStmt = $pdo->prepare("
                INSERT INTO task_events (task_id, author, event_text)
                VALUES (:task_id, :author, :event_text)
            ");
            $evStmt->execute([
                ':task_id' => $taskId,
                ':author' => $assignee !== '' ? $assignee : 'SSTI',
                ':event_text' => $initialEvent,
            ]);
        }

        sendJson(['ok' => true, 'id' => $taskId], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $body = getJsonBody();
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID da tarefa inválido.', 422);
        }

        $fields = [];
        $params = [':id' => $id];

        if (isset($body['title'])) {
            $t = cleanStr((string) $body['title'], 200);
            if ($t === '') {
                sendError('Título não pode ficar vazio.', 422);
            }
            $fields[] = 'title = :title';
            $params[':title'] = $t;
        }
        if (array_key_exists('description', $body)) {
            $d = cleanStr((string) $body['description'], 4000);
            $fields[] = 'description = :description';
            $params[':description'] = $d !== '' ? $d : null;
        }
        if (isset($body['status']) && in_array($body['status'], ['pendente', 'em_andamento', 'aguardando', 'concluida'], true)) {
            $fields[] = 'status = :status';
            $params[':status'] = $body['status'];
        }
        if (isset($body['priority']) && in_array($body['priority'], ['baixa', 'media', 'alta', 'urgente'], true)) {
            $fields[] = 'priority = :priority';
            $params[':priority'] = $body['priority'];
        }
        if (array_key_exists('assignee', $body)) {
            $a = cleanStr((string) $body['assignee'], 100);
            $fields[] = 'assignee = :assignee';
            $params[':assignee'] = $a !== '' ? $a : null;
        }
        if (array_key_exists('due_date', $body)) {
            $dd = cleanStr((string) $body['due_date'], 20);
            $fields[] = 'due_date = :due_date';
            $params[':due_date'] = $dd !== '' ? $dd : null;
        }

        if ($fields === []) {
            sendError('Nenhum campo para atualizar.', 422);
        }

        $sql = 'UPDATE tasks SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        sendJson(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? getJsonBody()['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID da tarefa inválido.', 422);
        }
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $id]);
        sendJson(['ok' => true]);
    }

    sendError('Método não suportado.', 405);
} catch (Throwable $e) {
    sendError('Erro na operação de tarefa: ' . $e->getMessage(), 500);
}
