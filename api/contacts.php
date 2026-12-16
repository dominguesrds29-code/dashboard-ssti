<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = getDb();
    if ($method === 'POST') {
        $body = getJsonBody();
        $name = requireParam($body, 'name', 'Nome / Setor');
        $sector = cleanStr($body['sector'] ?? 'Geral', 100);
        $extension = cleanStr($body['extension'] ?? '', 50);
        $phone = cleanStr($body['phone'] ?? '', 60);
        $notes = cleanStr($body['notes'] ?? '', 255);
        $isFav = !empty($body['is_favorite']) ? 1 : 0;

        $stmt = $pdo->prepare("
            INSERT INTO contacts (name, sector, extension, phone, notes, is_favorite)
            VALUES (:name, :sector, :extension, :phone, :notes, :is_favorite)
        ");
        $stmt->execute([
            ':name' => $name,
            ':sector' => $sector !== '' ? $sector : 'Geral',
            ':extension' => $extension !== '' ? $extension : null,
            ':phone' => $phone !== '' ? $phone : null,
            ':notes' => $notes !== '' ? $notes : null,
            ':is_favorite' => $isFav,
        ]);

        sendJson(['ok' => true, 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $body = getJsonBody();
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID de contato inválido.', 422);
        }
        $name = requireParam($body, 'name', 'Nome / Setor');
        $sector = cleanStr($body['sector'] ?? 'Geral', 100);
        $extension = cleanStr($body['extension'] ?? '', 50);
        $phone = cleanStr($body['phone'] ?? '', 60);
        $notes = cleanStr($body['notes'] ?? '', 255);
        $isFav = !empty($body['is_favorite']) ? 1 : 0;

        $stmt = $pdo->prepare("
            UPDATE contacts
            SET name = :name, sector = :sector, extension = :extension, phone = :phone, notes = :notes, is_favorite = :is_favorite
            WHERE id = :id
        ");
        $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':sector' => $sector !== '' ? $sector : 'Geral',
            ':extension' => $extension !== '' ? $extension : null,
            ':phone' => $phone !== '' ? $phone : null,
            ':notes' => $notes !== '' ? $notes : null,
            ':is_favorite' => $isFav,
        ]);

        sendJson(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? getJsonBody()['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID de contato inválido.', 422);
        }
        $stmt = $pdo->prepare('DELETE FROM contacts WHERE id = :id');
        $stmt->execute([':id' => $id]);
        sendJson(['ok' => true]);
    }

    sendError('Método não suportado.', 405);
} catch (Throwable $e) {
    sendError('Erro na operação de contato: ' . $e->getMessage(), 500);
}
