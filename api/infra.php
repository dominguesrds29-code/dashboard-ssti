<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = getDb();
    if ($method === 'POST') {
        $body = getJsonBody();
        $name = requireParam($body, 'name', 'Nome do serviço/ativo');
        $category = cleanStr($body['category'] ?? 'Rede', 60);
        $status = cleanStr($body['status'] ?? 'operacional', 20);
        $details = cleanStr($body['details'] ?? '', 255);
        $updatedBy = cleanStr($body['updated_by'] ?? '', 100);

        if (!in_array($status, ['operacional', 'atencao', 'critico'], true)) {
            $status = 'operacional';
        }

        $stmt = $pdo->prepare("
            INSERT INTO infra_services (name, category, status, details, updated_by)
            VALUES (:name, :category, :status, :details, :updated_by)
        ");
        $stmt->execute([
            ':name' => $name,
            ':category' => $category !== '' ? $category : 'Rede',
            ':status' => $status,
            ':details' => $details !== '' ? $details : null,
            ':updated_by' => $updatedBy !== '' ? $updatedBy : 'SSTI',
        ]);

        sendJson(['ok' => true, 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $body = getJsonBody();
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID inválido.', 422);
        }

        $status = cleanStr($body['status'] ?? '', 20);
        if (!in_array($status, ['operacional', 'atencao', 'critico'], true)) {
            sendError('Status inválido.', 422);
        }
        $details = array_key_exists('details', $body) ? cleanStr((string) $body['details'], 255) : null;
        $updatedBy = cleanStr($body['updated_by'] ?? 'SSTI', 100);

        if ($details !== null) {
            $stmt = $pdo->prepare("
                UPDATE infra_services
                SET status = :status, details = :details, updated_by = :updated_by
                WHERE id = :id
            ");
            $stmt->execute([
                ':id' => $id,
                ':status' => $status,
                ':details' => $details !== '' ? $details : null,
                ':updated_by' => $updatedBy !== '' ? $updatedBy : 'SSTI',
            ]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE infra_services
                SET status = :status, updated_by = :updated_by
                WHERE id = :id
            ");
            $stmt->execute([
                ':id' => $id,
                ':status' => $status,
                ':updated_by' => $updatedBy !== '' ? $updatedBy : 'SSTI',
            ]);
        }

        sendJson(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? getJsonBody()['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID inválido.', 422);
        }
        $stmt = $pdo->prepare('DELETE FROM infra_services WHERE id = :id');
        $stmt->execute([':id' => $id]);
        sendJson(['ok' => true]);
    }

    sendError('Método não suportado.', 405);
} catch (Throwable $e) {
    sendError('Erro na operação de infraestrutura: ' . $e->getMessage(), 500);
}
