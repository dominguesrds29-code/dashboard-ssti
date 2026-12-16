<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

try {
    $pdo = getDb();

    // 1. Tarefas ordenadas por prioridade/status (concluídas por último)
    $tasksStmt = $pdo->query("
        SELECT id, title, description, status, priority, assignee, due_date, created_at, updated_at
        FROM tasks
        ORDER BY
            CASE status
                WHEN 'em_andamento' THEN 1
                WHEN 'pendente' THEN 2
                WHEN 'aguardando' THEN 3
                WHEN 'concluida' THEN 4
            END,
            CASE priority
                WHEN 'urgente' THEN 1
                WHEN 'alta' THEN 2
                WHEN 'media' THEN 3
                WHEN 'baixa' THEN 4
            END,
            updated_at DESC
    ");
    $tasks = $tasksStmt->fetchAll();

    // 2. Eventos das tarefas (mais recentes primeiro)
    $eventsStmt = $pdo->query("
        SELECT id, task_id, author, event_text, created_at
        FROM task_events
        ORDER BY created_at DESC, id DESC
    ");
    $eventsByTask = [];
    foreach ($eventsStmt->fetchAll() as $ev) {
        $tid = (int) $ev['task_id'];
        $eventsByTask[$tid][] = $ev;
    }

    foreach ($tasks as &$task) {
        $tid = (int) $task['id'];
        $task['events'] = $eventsByTask[$tid] ?? [];
    }
    unset($task);

    // 3. Contatos / Ramais
    $contacts = $pdo->query("
        SELECT id, name, sector, extension, phone, notes, is_favorite
        FROM contacts
        ORDER BY is_favorite DESC, sector ASC, name ASC
    ")->fetchAll();

    // 4. Férias e afastamentos (ativos e próximos ordenados por início)
    $vacations = $pdo->query("
        SELECT id, military_name, leave_type, start_date, end_date, notes,
            CASE
                WHEN CURDATE() BETWEEN start_date AND end_date THEN 'em_andamento'
                WHEN start_date > CURDATE() THEN 'programado'
                ELSE 'encerrado'
            END AS period_state,
            DATEDIFF(end_date, CURDATE()) AS days_to_end,
            DATEDIFF(start_date, CURDATE()) AS days_to_start
        FROM vacations
        ORDER BY
            CASE
                WHEN CURDATE() BETWEEN start_date AND end_date THEN 1
                WHEN start_date > CURDATE() THEN 2
                ELSE 3
            END,
            start_date ASC
    ")->fetchAll();

    // 5. Avisos / Recados
    $notices = $pdo->query("
        SELECT id, title, content, author, level, pinned, created_at
        FROM notices
        ORDER BY pinned DESC,
            CASE level
                WHEN 'urgente' THEN 1
                WHEN 'atencao' THEN 2
                ELSE 3
            END,
            created_at DESC
    ")->fetchAll();

    // 6. Links Rápidos
    $quickLinks = $pdo->query("
        SELECT id, title, url, category
        FROM quick_links
        ORDER BY category ASC, title ASC
    ")->fetchAll();

    // 7. Status de Infraestrutura / Serviços
    $infraServices = $pdo->query("
        SELECT id, name, category, status, details, updated_by, updated_at
        FROM infra_services
        ORDER BY
            CASE status
                WHEN 'critico' THEN 1
                WHEN 'atencao' THEN 2
                ELSE 3
            END,
            category ASC, name ASC
    ")->fetchAll();

    sendJson([
        'ok' => true,
        'app_version' => (string) (@filemtime(__DIR__ . '/../assets/js/app.js') ?: '1'),
        'server_time' => date('Y-m-d H:i:s'),
        'tasks' => $tasks,
        'contacts' => $contacts,
        'vacations' => $vacations,
        'notices' => $notices,
        'quick_links' => $quickLinks,
        'infra_services' => $infraServices,
    ]);
} catch (Throwable $e) {
    sendError('Erro ao carregar dados do painel: ' . $e->getMessage(), 500);
}
