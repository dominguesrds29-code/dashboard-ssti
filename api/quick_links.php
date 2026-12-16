<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = getDb();
    if ($method === 'POST') {
        $body = getJsonBody();
        $title = requireParam($body, 'title', 'Título do link');
        $url = requireParam($body, 'url', 'URL');
        $category = cleanStr($body['category'] ?? 'Sistema', 60);

        if (!preg_match('#^https?://#i', $url)) {
            $url = 'http://' . $url;
        }

        $stmt = $pdo->prepare("
            INSERT INTO quick_links (title, url, category)
            VALUES (:title, :url, :category)
        ");
        $stmt->execute([
            ':title' => $title,
            ':url' => $url,
            ':category' => $category !== '' ? $category : 'Sistema',
        ]);

        sendJson(['ok' => true, 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? getJsonBody()['id'] ?? 0);
        if ($id <= 0) {
            sendError('ID inválido.', 422);
        }
        $stmt = $pdo->prepare('DELETE FROM quick_links WHERE id = :id');
        $stmt->execute([':id' => $id]);
        sendJson(['ok' => true]);
    }

    sendError('Método não suportado.', 405);
} catch (Throwable $e) {
    sendError('Erro na operação de link rápido: ' . $e->getMessage(), 500);
}
