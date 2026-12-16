<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = getDb();
    if ($method === 'POST') {
        $body = getJsonBody();
        $militaryName = requireParam($body, 'military_name', 'Militar');
        $leaveType = cleanStr($body['leave_type'] ?? 'ferias', 30);
        $startDate = requireParam($body, 'start_date', 'Data de início');
        $endDate = requireParam($body, 'end_date', 'Data de término');
        $notes = cleanStr($body['notes'] ?? '', 255);

        if (!in_array($leaveType, ['ferias', 'dispensa', 'missao', 'curso', 'licenca'], true)) {
            $leaveType = 'ferias';
        }
        if ($endDate < $startDate) {
            sendError('A data de término não pode ser anterior à data de início.', 422);
        }

        $stmt = $pdo->prepare("
            INSERT INTO vacations (military_name, leave_type, start_date, end_date, notes)
            VALUES (:military_name, :leave_type, :start_date, :end_date, :notes)
        ");
        $stmt->execute([
            ':military_name' => $militaryName,
            ':leave_type' => $leaveType,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':notes' => $notes !== '' ? $notes : null,
        ]);

        sendJson(['ok' => true, 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $body = getJsonBody();
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID inválido.', 422);
        }
        $militaryName = requireParam($body, 'military_name', 'Militar');
        $leaveType = cleanStr($body['leave_type'] ?? 'ferias', 30);
        $startDate = requireParam($body, 'start_date', 'Data de início');
        $endDate = requireParam($body, 'end_date', 'Data de término');
        $notes = cleanStr($body['notes'] ?? '', 255);

        if (!in_array($leaveType, ['ferias', 'dispensa', 'missao', 'curso', 'licenca'], true)) {
            $leaveType = 'ferias';
        }
        if ($endDate < $startDate) {
            sendError('A data de término não pode ser anterior à data de início.', 422);
        }

        $stmt = $pdo->prepare("
            UPDATE vacations
            SET military_name = :military_name, leave_type = :leave_type, start_date = :start_date, end_date = :end_date, notes = :notes
            WHERE id = :id
        ");
        $stmt->execute([
            ':id' => $id,
            ':military_name' => $militaryName,
            ':leave_type' => $leaveType,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':notes' => $notes !== '' ? $notes : null,
        ]);

        sendJson(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? getJsonBody()['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID inválido.', 422);
        }
        $stmt = $pdo->prepare('DELETE FROM vacations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        sendJson(['ok' => true]);
    }

    sendError('Método não suportado.', 405);
} catch (Throwable $e) {
    sendError('Erro na operação de férias/afastamento: ' . $e->getMessage(), 500);
}
