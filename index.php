<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
requireAuth();

$currentUser = getCurrentUser();
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DTCEA-SJ | Painel Operacional SSTI</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?: 1 ?>">
</head>
<body>
    <!-- CABEÇALHO INSTITUCIONAL FAB / DTCEA-SJ -->
    <header class="fab-header">
        <div class="header-left">
            <img src="assets/img/dtcea_sj_logo.png" alt="Logo DTCEA-SJ" class="header-logo">
            <div class="header-titles">
                <div class="header-badges">
                    <span class="badge-fab">Força Aérea Brasileira</span>
                </div>
                <h1>DTCEA-SJ <span class="sep">|</span> <span class="sub">Painel Operacional — SSTI</span></h1>
            </div>
        </div>

        <div class="header-right">
            <div class="clock-box">
                <span id="live-clock" class="clock-time">--:--:--</span>
                <span id="live-date" class="clock-date">São José dos Campos • Carregando...</span>
            </div>

            <div class="header-divider"></div>

            <div class="header-actions">
                <button type="button" class="btn-header" id="btn-tv-mode" title="Alternar Modo TV">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>
                    </svg>
                    <span id="tv-mode-label">Modo TV</span>
                </button>
                <button type="button" class="btn-header btn-header-primary edit-only" id="btn-new-task">
                    <span>+ Nova Tarefa</span>
                </button>
            </div>

            <div class="header-divider"></div>

            <div class="user-pill" title="<?= htmlspecialchars(($currentUser['secao'] ?? 'SSTI') . (!empty($currentUser['saram']) ? ' • SARAM ' . $currentUser['saram'] : ''), ENT_QUOTES, 'UTF-8') ?>">
                <span class="user-name"><?= htmlspecialchars($currentUser['nome'] ?? 'Militar', ENT_QUOTES, 'UTF-8') ?></span>
                <a href="logout.php" class="btn-logout" title="Sair do Painel">Sair</a>
            </div>
        </div>
    </header>

    <!-- CORPO PRINCIPAL: TELA ÚNICA (100VH SEM BARRA DE ROLAGEM NA PÁGINA) -->
    <main class="dashboard-main">
        <!-- COLUNA ESQUERDA: TAREFAS E ÚLTIMOS EVENTOS -->
        <section class="panel panel-tasks">
            <div class="panel-header">
                <div>
                    <h2>Tarefas a Realizar e Últimos Eventos</h2>
                    <p class="panel-sub">Demandas da Subseção de Tecnologia da Informação com histórico recente</p>
                </div>
                <div class="panel-actions edit-only">
                    <button type="button" class="btn btn-sm btn-primary" id="btn-new-task-inline">+ Tarefa</button>
                </div>
            </div>

            <div class="toolbar">
                <div class="filter-pills" id="task-filters">
                    <button type="button" class="pill active" data-filter="abertas">Abertas</button>
                    <button type="button" class="pill" data-filter="em_andamento">Em Andamento</button>
                    <button type="button" class="pill" data-filter="aguardando">Aguardando</button>
                    <button type="button" class="pill" data-filter="concluida">Concluídas</button>
                    <button type="button" class="pill" data-filter="todas">Todas</button>
                </div>
                <input type="search" id="task-search" class="input input-sm" placeholder="Buscar tarefa, responsável ou evento...">
            </div>

            <div id="tasks-list" class="tasks-list custom-scrollbar">
                <div class="empty-state">Carregando tarefas...</div>
            </div>
        </section>

        <!-- COLUNA DIREITA: RAMAIS DTCEA-SJ + (AVISOS/LINKS | FÉRIAS) -->
        <aside class="col-right">
            <!-- 1. RAMAIS DTCEA-SJ (SEM LOGO) -->
            <section class="panel panel-ramais">
                <div class="ramais-banner">
                    <div class="ramais-banner-text">
                        <h2>RAMAIS DTCEA-SJ</h2>
                        <span>Destacamento de Controle do Espaço Aéreo de São José dos Campos</span>
                    </div>
                    <div class="ramais-banner-actions">
                        <input type="search" id="contact-search" class="input input-sm ramais-search" placeholder="Buscar ramal, setor ou militar...">
                        <button type="button" class="btn-header edit-only" id="btn-new-contact">+ Ramal</button>
                    </div>
                </div>
                <div id="contacts-list" class="ramais-board custom-scrollbar"></div>
            </section>

            <!-- 2. LINHA INFERIOR: QUADRO DE AVISOS E FÉRIAS LADO A LADO -->
            <div class="bottom-split">
                <section class="panel panel-half">
                    <div class="panel-header">
                        <div>
                            <h2>Quadro de Avisos e Links Rápidos</h2>
                        </div>
                        <div class="panel-actions edit-only">
                            <button type="button" class="btn btn-sm btn-ghost" id="btn-new-notice">+ Aviso</button>
                            <button type="button" class="btn btn-sm btn-ghost" id="btn-new-link">+ Link</button>
                        </div>
                    </div>
                    <div class="notices-scroll custom-scrollbar">
                        <div id="notices-list" class="notices-list"></div>
                        <div class="links-wrap">
                            <div class="links-header">Links Rápidos</div>
                            <div id="links-list" class="links-grid"></div>
                        </div>
                    </div>
                </section>

                <section class="panel panel-half">
                    <div class="panel-header">
                        <div>
                            <h2>Férias e Afastamentos</h2>
                        </div>
                        <button type="button" class="btn btn-sm btn-ghost edit-only" id="btn-new-vacation">+ Período</button>
                    </div>
                    <div id="vacations-list" class="vacations-list custom-scrollbar"></div>
                </section>
            </div>
        </aside>
    </main>

    <!-- MODAL GENÉRICO -->
    <div id="modal-backdrop" class="modal-backdrop hidden" aria-hidden="true">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
            <div class="modal-header">
                <h3 id="modal-title">Título</h3>
                <button type="button" class="btn-icon" id="modal-close" aria-label="Fechar">&times;</button>
            </div>
            <form id="modal-form" class="modal-body"></form>
        </div>
    </div>

    <div id="toast-container" class="toast-container"></div>

    <!-- OVERLAY FIM DE EXPEDIENTE (16:37) -->
    <div id="siren-overlay" class="siren-overlay hidden" role="dialog" aria-modal="true" aria-label="Caiu a Caneta">
        <div class="siren-card">
            <img src="assets/img/caiu_a_caneta.gif?v=<?= @filemtime(__DIR__ . '/assets/img/caiu_a_caneta.gif') ?: 1 ?>" alt="Caiu a Caneta!" class="siren-gif">
            <button type="button" class="btn btn-primary siren-close-btn" id="siren-close">Fechar</button>
        </div>
    </div>

    <script>
        window.CURRENT_USER_NAME = <?= json_encode($currentUser['nome'] ?? '', JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="assets/js/app.js?v=<?= @filemtime(__DIR__ . '/assets/js/app.js') ?: 1 ?>"></script>
</body>
</html>
