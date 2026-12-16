(() => {
    'use strict';

    const state = {
        data: {
            tasks: [],
            contacts: [],
            vacations: [],
            notices: [],
            quick_links: [],
            infra_services: [],
        },
        taskFilter: 'abertas',
        taskSearch: '',
        contactSearch: '',
        expandedTaskEvents: new Set(),
        tvMode: localStorage.getItem('ssti_tv_mode') === '1',
        appVersion: null,
    };

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

    const PRIORITY_LABELS = {
        urgente: 'Urgente',
        alta: 'Alta',
        media: 'Média',
        baixa: 'Baixa',
    };

    const STATUS_LABELS = {
        pendente: 'Pendente',
        em_andamento: 'Em Andamento',
        aguardando: 'Aguardando',
        concluida: 'Concluída',
    };

    const LEAVE_LABELS = {
        ferias: 'Férias',
        dispensa: 'Dispensa',
        missao: 'Missão',
        curso: 'Curso',
        licenca: 'Licença',
    };

    const INFRA_LABELS = {
        operacional: 'Operacional',
        atencao: 'Atenção',
        critico: 'Crítico',
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatDateBr(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split(' ')[0].split('-');
        if (parts.length !== 3) return dateStr;
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }

    function formatDateTimeBr(dateStr) {
        if (!dateStr) return '';
        const [d, t] = dateStr.split(' ');
        const datePart = formatDateBr(d);
        const timePart = t ? t.slice(0, 5) : '';
        return timePart ? `${datePart} às ${timePart}` : datePart;
    }

    function showToast(msg) {
        const container = $('#toast-container');
        const el = document.createElement('div');
        el.className = 'toast';
        el.textContent = msg;
        container.appendChild(el);
        setTimeout(() => el.remove(), 3200);
    }

    async function api(url, method = 'GET', body = null) {
        const opts = {
            method,
            cache: 'no-store',
            headers: { 'Content-Type': 'application/json' },
        };
        if (body !== null) {
            opts.body = JSON.stringify(body);
        }
        const res = await fetch(url, opts);
        const text = await res.text();
        let json;
        try {
            json = text ? JSON.parse(text) : null;
        } catch {
            throw new Error(`Erro HTTP ${res.status}: resposta inválida do servidor.`);
        }
        if (!res.ok || !json || !json.ok) {
            throw new Error((json && json.error) || `Erro HTTP ${res.status} na comunicação com o servidor.`);
        }
        return json;
    }

    // Relógio em tempo real + disparo automático "Caiu a Caneta" (seg a sex, 16:53 por 5 min)
    function checkSirenSchedule(now) {
        const overlay = $('#siren-overlay');
        if (!overlay) return;
        const day = now.getDay(); // 1 = segunda ... 5 = sexta
        const isWeekday = day >= 1 && day <= 5;
        const totalMins = now.getHours() * 60 + now.getMinutes();
        const inWindow = isWeekday && totalMins >= (16 * 60 + 53) && totalMins < (16 * 60 + 58);
        const todayKey = `${now.getFullYear()}-${now.getMonth() + 1}-${now.getDate()}_1653`;
        const dismissedKey = sessionStorage.getItem('ssti_siren_dismissed');

        if (inWindow) {
            if (dismissedKey !== todayKey && overlay.classList.contains('hidden')) {
                overlay.classList.remove('hidden');
            }
        } else if (!overlay.classList.contains('hidden')) {
            overlay.classList.add('hidden');
        }
    }

    function updateClock() {
        const now = new Date();
        $('#live-clock').textContent = now.toLocaleTimeString('pt-BR');
        const dateStr = now.toLocaleDateString('pt-BR', {
            weekday: 'long',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
        $('#live-date').textContent = `São José dos Campos • ${dateStr}`;
        checkSirenSchedule(now);
    }

    const sirenCloseBtn = $('#siren-close');
    const sirenOverlay = $('#siren-overlay');
    if (sirenCloseBtn && sirenOverlay) {
        const dismissSiren = () => {
            const now = new Date();
            const todayKey = `${now.getFullYear()}-${now.getMonth() + 1}-${now.getDate()}_1653`;
            sessionStorage.setItem('ssti_siren_dismissed', todayKey);
            sirenOverlay.classList.add('hidden');
        };
        sirenCloseBtn.addEventListener('click', dismissSiren);
        sirenOverlay.addEventListener('click', e => {
            if (e.target === sirenOverlay) dismissSiren();
        });
    }

    // Modo TV
    function applyTvMode() {
        document.body.classList.toggle('tv-mode', state.tvMode);
        $('#tv-mode-label').textContent = state.tvMode ? 'Sair Modo TV' : 'Modo TV';
        localStorage.setItem('ssti_tv_mode', state.tvMode ? '1' : '0');
    }

    // Carregar dados do painel direto da base (sem cache)
    async function loadDashboard(silent = false) {
        try {
            const data = await api(`api/dashboard.php?t=${Date.now()}`);
            if (state.appVersion && data.app_version && state.appVersion !== data.app_version) {
                window.location.reload();
                return;
            }
            if (data.app_version) {
                state.appVersion = data.app_version;
            }
            state.data = data;
            renderAll();
        } catch (err) {
            if (!silent) showToast(err.message);
        }
    }

    function renderAll() {
        renderTasks();
        renderNotices();
        renderLinks();
        renderVacations();
        renderContacts();
    }

    function renderTasks() {
        const list = $('#tasks-list');
        const q = state.taskSearch.trim().toLowerCase();
        const filtered = (state.data.tasks || []).filter(t => {
            if (state.taskFilter === 'abertas' && t.status === 'concluida') return false;
            if (['em_andamento', 'aguardando', 'concluida'].includes(state.taskFilter) && t.status !== state.taskFilter) return false;
            if (!q) return true;
            const eventsText = (t.events || []).map(e => `${e.event_text} ${e.author}`).join(' ');
            const hay = `${t.title} ${t.description || ''} ${t.assignee || ''} ${eventsText}`.toLowerCase();
            return hay.includes(q);
        });

        if (filtered.length === 0) {
            list.innerHTML = '<div class="empty-state">Nenhuma tarefa encontrada para este filtro.</div>';
            return;
        }

        list.innerHTML = filtered.map(task => {
            const events = task.events || [];
            const isExpanded = state.expandedTaskEvents.has(task.id);
            const visibleEvents = isExpanded ? events : events.slice(0, 3);

            const eventsHtml = visibleEvents.length
                ? `<div class="events-timeline">
                    ${visibleEvents.map(ev => `
                        <div class="event-item">
                            <div>${escapeHtml(ev.event_text)}</div>
                            <div class="event-meta">${escapeHtml(ev.author || 'SSTI')} • ${formatDateTimeBr(ev.created_at)}</div>
                        </div>
                    `).join('')}
                   </div>`
                : '<div class="event-meta">Nenhum evento registrado ainda.</div>';

            const toggleBtn = events.length > 3
                ? `<button type="button" class="btn-icon btn-toggle-events" data-id="${task.id}" style="font-size:0.74rem;">
                    ${isExpanded ? 'Mostrar menos' : `Ver todos (${events.length})`}
                   </button>`
                : '';

            return `
                <div class="task-card prio-${escapeHtml(task.priority)} status-${escapeHtml(task.status)}" data-task-id="${task.id}">
                    <div class="task-top">
                        <div class="task-title-row">
                            <span class="badge badge-${escapeHtml(task.priority)}">${PRIORITY_LABELS[task.priority] || task.priority}</span>
                            <h3 class="task-title">${escapeHtml(task.title)}</h3>
                        </div>
                        <div class="task-controls edit-only">
                            <select class="status-select task-status-change" data-id="${task.id}" aria-label="Status da tarefa">
                                ${Object.entries(STATUS_LABELS).map(([k, label]) =>
                                    `<option value="${k}" ${task.status === k ? 'selected' : ''}>${label}</option>`
                                ).join('')}
                            </select>
                            <button type="button" class="btn-icon btn-delete-task" data-id="${task.id}" title="Excluir tarefa">&times;</button>
                        </div>
                    </div>

                    ${task.description ? `<p class="task-desc">${escapeHtml(task.description)}</p>` : ''}

                    <div class="task-meta">
                        <span><strong>Status:</strong> ${STATUS_LABELS[task.status] || task.status}</span>
                        ${task.assignee ? `<span><strong>Responsável:</strong> ${escapeHtml(task.assignee)}</span>` : ''}
                        ${task.due_date ? `<span><strong>Prazo:</strong> ${formatDateBr(task.due_date)}</span>` : ''}
                    </div>

                    <div class="task-events-box">
                        <div class="events-header">
                            <span>Últimos eventos (${events.length})</span>
                            ${toggleBtn}
                        </div>
                        ${eventsHtml}
                        <form class="quick-event-form edit-only" data-task-id="${task.id}">
                            <input type="text" class="input input-sm author-input" name="author" placeholder="Militar (ex: 3S Silva)" value="${escapeHtml(localStorage.getItem('ssti_last_author') || window.CURRENT_USER_NAME || '')}">
                            <input type="text" class="input input-sm" name="event_text" placeholder="Registrar novo evento/atualização..." required>
                            <button type="submit" class="btn btn-sm btn-primary">Registrar</button>
                        </form>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderNotices() {
        const container = $('#notices-list');
        const items = state.data.notices || [];
        if (items.length === 0) {
            container.innerHTML = '<div class="empty-state">Sem avisos no momento.</div>';
            return;
        }
        container.innerHTML = items.map(n => `
            <div class="notice-item level-${escapeHtml(n.level)}">
                <div class="notice-top">
                    <span>${n.pinned ? '📌 ' : ''}${escapeHtml(n.title)}</span>
                    <button type="button" class="btn-icon edit-only btn-delete-notice" data-id="${n.id}" title="Remover aviso">&times;</button>
                </div>
                <p class="notice-body">${escapeHtml(n.content)}</p>
                <div class="notice-meta">${escapeHtml(n.author || 'SSTI')} • ${formatDateTimeBr(n.created_at)}</div>
            </div>
        `).join('');
    }

    function renderLinks() {
        const container = $('#links-list');
        const items = state.data.quick_links || [];
        if (items.length === 0) {
            container.innerHTML = '<div class="empty-state">Nenhum link cadastrado.</div>';
            return;
        }
        container.innerHTML = items.map(l => `
            <span class="link-chip">
                <a href="${escapeHtml(l.url)}" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none;">
                    ↗ ${escapeHtml(l.title)}
                </a>
                <button type="button" class="btn-icon edit-only btn-delete-link" data-id="${l.id}" title="Remover link" style="font-size:0.9rem;padding:0 2px;">&times;</button>
            </span>
        `).join('');
    }

    function renderVacations() {
        const container = $('#vacations-list');
        const items = state.data.vacations || [];
        if (items.length === 0) {
            container.innerHTML = '<div class="empty-state">Nenhum período de férias/afastamento cadastrado.</div>';
            return;
        }
        container.innerHTML = items.map(v => {
            let badgeHtml = '';
            if (v.period_state === 'em_andamento') {
                const rem = Math.max(0, Number(v.days_to_end) + 1);
                badgeHtml = `<span class="badge badge-alta">Ausente (${rem}d rest.)</span>`;
            } else if (v.period_state === 'programado') {
                badgeHtml = `<span class="badge badge-media">Em ${v.days_to_start}d</span>`;
            } else {
                badgeHtml = `<span class="badge badge-baixa">Encerrado</span>`;
            }

            return `
                <div class="vacation-item state-${escapeHtml(v.period_state)}">
                    <div>
                        <div class="vacation-name">${escapeHtml(v.military_name)} • <span style="font-weight:500;color:var(--text-muted);">${LEAVE_LABELS[v.leave_type] || v.leave_type}</span></div>
                        <div class="vacation-dates">${formatDateBr(v.start_date)} até ${formatDateBr(v.end_date)}${v.notes ? ` • ${escapeHtml(v.notes)}` : ''}</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;">
                        ${badgeHtml}
                        <button type="button" class="btn-icon edit-only btn-delete-vacation" data-id="${v.id}" title="Remover">&times;</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderRamalNumbers(ext, phone) {
        const parts = [];
        if (ext) {
            String(ext).split(/\r?\n/).forEach(line => {
                const clean = line.trim();
                if (clean) {
                    parts.push(`<button type="button" class="ramal-num copy-chip-btn" data-copy="${escapeHtml(clean)}" title="Copiar ramal">${escapeHtml(clean)}</button>`);
                }
            });
        }
        if (phone) {
            parts.push(`<button type="button" class="ramal-num copy-chip-btn" data-copy="${escapeHtml(phone)}" title="Copiar telefone">${escapeHtml(phone)}</button>`);
        }
        return parts.join('');
    }

    function renderRamalBox(title, list) {
        if (!list || list.length === 0) return '';
        return `
            <div class="ramal-box">
                <div class="ramal-box-header">${escapeHtml(title)}</div>
                <div class="ramal-box-body">
                    ${list.map(c => `
                        <div class="ramal-entry">
                            <div class="ramal-entry-left">
                                <div class="ramal-sub">${escapeHtml(c.name)}</div>
                                ${c.notes ? `<div class="ramal-people">${escapeHtml(c.notes)}</div>` : ''}
                            </div>
                            <div class="ramal-entry-right">
                                <div class="ramal-entry-actions">
                                    <div>${renderRamalNumbers(c.extension, c.phone)}</div>
                                    <button type="button" class="btn-icon edit-only btn-delete-contact" data-id="${c.id}" title="Remover">&times;</button>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;
    }

    function renderContacts() {
        const container = $('#contacts-list');
        const q = state.contactSearch.trim().toLowerCase();
        const items = (state.data.contacts || []).filter(c => {
            if (!q) return true;
            return `${c.name} ${c.sector} ${c.extension || ''} ${c.phone || ''} ${c.notes || ''}`.toLowerCase().includes(q);
        });

        if (items.length === 0) {
            container.innerHTML = '<div class="empty-state">Nenhum ramal encontrado.</div>';
            return;
        }

        const groups = {};
        items.forEach(c => {
            const sec = (c.sector || 'OUTROS').toUpperCase();
            if (!groups[sec]) groups[sec] = [];
            groups[sec].push(c);
        });

        const col1 = renderRamalBox('COMANDO', groups['COMANDO']) + renderRamalBox('SEÇÃO ADMINISTRATIVA', groups['SEÇÃO ADMINISTRATIVA']);
        const col2 = renderRamalBox('SEÇÃO OPERACIONAL', groups['SEÇÃO OPERACIONAL']);
        const col3 = renderRamalBox('SEÇÃO TÉCNICA', groups['SEÇÃO TÉCNICA']);

        const known = new Set(['COMANDO', 'SEÇÃO ADMINISTRATIVA', 'SEÇÃO OPERACIONAL', 'SEÇÃO TÉCNICA', 'RAMAIS ÚTEIS']);
        const extraBoxes = Object.entries(groups)
            .filter(([sec]) => !known.has(sec))
            .map(([sec, list]) => renderRamalBox(sec, list))
            .join('');

        const uteis = groups['RAMAIS ÚTEIS'] || [];
        const uteisHtml = uteis.length ? `
            <div class="ramal-box">
                <div class="ramal-box-header">RAMAIS ÚTEIS</div>
                <div class="ramais-uteis-grid">
                    ${uteis.map(c => `
                        <div class="ramal-util-item">
                            <span class="ramal-util-name">${escapeHtml(c.name)}</span>
                            <span class="ramal-entry-actions">
                                ${renderRamalNumbers(c.extension, c.phone)}
                                <button type="button" class="btn-icon edit-only btn-delete-contact" data-id="${c.id}" title="Remover">&times;</button>
                            </span>
                        </div>
                    `).join('')}
                </div>
            </div>
        ` : '';

        container.innerHTML = `
            <div class="ramais-columns">
                <div class="ramais-col-stack">${col1}</div>
                <div class="ramais-col-stack">${col2}</div>
                <div class="ramais-col-stack">${col3}${extraBoxes}</div>
            </div>
            ${uteisHtml}
        `;
    }

    // Modal helper
    let currentModalSubmit = null;

    function openModal(title, fieldsHtml, onSubmit) {
        $('#modal-title').textContent = title;
        $('#modal-form').innerHTML = fieldsHtml + `
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" id="modal-cancel">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        `;
        currentModalSubmit = onSubmit;
        $('#modal-backdrop').classList.remove('hidden');
        $('#modal-cancel').addEventListener('click', closeModal);
        const firstInput = $('#modal-form input, #modal-form textarea');
        if (firstInput) firstInput.focus();
    }

    function closeModal() {
        $('#modal-backdrop').classList.add('hidden');
        $('#modal-form').innerHTML = '';
        currentModalSubmit = null;
    }

    $('#modal-close').addEventListener('click', closeModal);
    $('#modal-backdrop').addEventListener('click', e => {
        if (e.target.id === 'modal-backdrop') closeModal();
    });
    $('#modal-form').addEventListener('submit', async e => {
        e.preventDefault();
        if (!currentModalSubmit) return;
        const formData = new FormData(e.target);
        const payload = Object.fromEntries(formData.entries());
        try {
            await currentModalSubmit(payload);
            closeModal();
            await loadDashboard(true);
        } catch (err) {
            showToast(err.message);
        }
    });

    // Modais de Criação
    function openNewTaskModal() {
        openModal('Nova Tarefa — SSTI', `
            <div class="form-group">
                <label>Título da Tarefa *</label>
                <input class="input" name="title" required placeholder="Ex: Configurar switch do bloco operacional">
            </div>
            <div class="form-group">
                <label>Descrição</label>
                <textarea class="textarea" name="description" rows="2" placeholder="Detalhes técnicos ou escopo..."></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Prioridade</label>
                    <select class="select" name="priority">
                        <option value="media">Média</option>
                        <option value="alta">Alta</option>
                        <option value="urgente">Urgente</option>
                        <option value="baixa">Baixa</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status Inicial</label>
                    <select class="select" name="status">
                        <option value="pendente">Pendente</option>
                        <option value="em_andamento">Em Andamento</option>
                        <option value="aguardando">Aguardando</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Responsável</label>
                    <input class="input" name="assignee" placeholder="Ex: 2S Oliveira">
                </div>
                <div class="form-group">
                    <label>Prazo</label>
                    <input class="input" type="date" name="due_date">
                </div>
            </div>
            <div class="form-group">
                <label>Primeiro Evento (opcional)</label>
                <input class="input" name="initial_event" placeholder="Ex: Chamado aberto e material separado">
            </div>
        `, async payload => {
            await api('api/tasks.php', 'POST', payload);
            showToast('Tarefa criada com sucesso!');
        });
    }

    function openNewNoticeModal() {
        openModal('Novo Aviso / Recado', `
            <div class="form-group">
                <label>Título *</label>
                <input class="input" name="title" required placeholder="Ex: Manutenção programada">
            </div>
            <div class="form-group">
                <label>Mensagem *</label>
                <textarea class="textarea" name="content" rows="3" required></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Nível</label>
                    <select class="select" name="level">
                        <option value="info">Informativo</option>
                        <option value="atencao">Atenção</option>
                        <option value="urgente">Urgente</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Autor</label>
                    <input class="input" name="author" placeholder="Ex: Chefe SSTI">
                </div>
            </div>
        `, async payload => {
            await api('api/notices.php', 'POST', payload);
            showToast('Aviso publicado!');
        });
    }

    function openNewLinkModal() {
        openModal('Novo Link Rápido', `
            <div class="form-group">
                <label>Nome do Sistema / Link *</label>
                <input class="input" name="title" required placeholder="Ex: Sistema de Chamados">
            </div>
            <div class="form-group">
                <label>URL *</label>
                <input class="input" name="url" required placeholder="http://...">
            </div>
            <div class="form-group">
                <label>Categoria</label>
                <input class="input" name="category" value="Sistema">
            </div>
        `, async payload => {
            await api('api/quick_links.php', 'POST', payload);
            showToast('Link adicionado!');
        });
    }

    function openNewVacationModal() {
        openModal('Novo Período de Férias / Afastamento', `
            <div class="form-group">
                <label>Posto / Graduação e Nome *</label>
                <input class="input" name="military_name" required placeholder="Ex: 3S Santos">
            </div>
            <div class="form-group">
                <label>Tipo</label>
                <select class="select" name="leave_type">
                    <option value="ferias">Férias</option>
                    <option value="dispensa">Dispensa</option>
                    <option value="missao">Missão</option>
                    <option value="curso">Curso</option>
                    <option value="licenca">Licença</option>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Data Início *</label>
                    <input class="input" type="date" name="start_date" required>
                </div>
                <div class="form-group">
                    <label>Data Término *</label>
                    <input class="input" type="date" name="end_date" required>
                </div>
            </div>
            <div class="form-group">
                <label>Observações</label>
                <input class="input" name="notes" placeholder="Ex: 1º Período / Contato emergência">
            </div>
        `, async payload => {
            await api('api/vacations.php', 'POST', payload);
            showToast('Período registrado!');
        });
    }

    function openNewContactModal() {
        openModal('Novo Ramal — DTCEA-SJ', `
            <div class="form-group">
                <label>Subseção / Local *</label>
                <input class="input" name="name" required placeholder="Ex: SSTI, SEC-SA, GUARDA">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Grupo / Seção</label>
                    <select class="select" name="sector">
                        <option value="SEÇÃO TÉCNICA">SEÇÃO TÉCNICA</option>
                        <option value="SEÇÃO OPERACIONAL">SEÇÃO OPERACIONAL</option>
                        <option value="SEÇÃO ADMINISTRATIVA">SEÇÃO ADMINISTRATIVA</option>
                        <option value="COMANDO">COMANDO</option>
                        <option value="RAMAIS ÚTEIS">RAMAIS ÚTEIS</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ramal(is)</label>
                    <input class="input" name="extension" placeholder="Ex: 3079 / 6378">
                </div>
            </div>
            <div class="form-group">
                <label>Militares / Efetivo (1 por linha, opcional)</label>
                <textarea class="textarea" name="notes" rows="3" placeholder="Ex:&#10;SO Pereira&#10;SO Domingues"></textarea>
            </div>
        `, async payload => {
            await api('api/contacts.php', 'POST', payload);
            showToast('Ramal adicionado!');
        });
    }

    // Event Listeners Globais
    $('#btn-new-task').addEventListener('click', openNewTaskModal);
    $('#btn-new-task-inline').addEventListener('click', openNewTaskModal);
    $('#btn-new-notice').addEventListener('click', openNewNoticeModal);
    $('#btn-new-link').addEventListener('click', openNewLinkModal);
    $('#btn-new-vacation').addEventListener('click', openNewVacationModal);
    $('#btn-new-contact').addEventListener('click', openNewContactModal);

    $('#btn-tv-mode').addEventListener('click', () => {
        state.tvMode = !state.tvMode;
        applyTvMode();
    });

    $('#task-filters').addEventListener('click', e => {
        const btn = e.target.closest('.pill');
        if (!btn) return;
        $$('#task-filters .pill').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        state.taskFilter = btn.dataset.filter;
        renderTasks();
    });

    $('#task-search').addEventListener('input', e => {
        state.taskSearch = e.target.value;
        renderTasks();
    });

    $('#contact-search').addEventListener('input', e => {
        state.contactSearch = e.target.value;
        renderContacts();
    });

    // Delegação de eventos para ações inline
    document.addEventListener('click', async e => {
        const toggleEv = e.target.closest('.btn-toggle-events');
        if (toggleEv) {
            const id = Number(toggleEv.dataset.id);
            if (state.expandedTaskEvents.has(id)) state.expandedTaskEvents.delete(id);
            else state.expandedTaskEvents.add(id);
            renderTasks();
            return;
        }

        const copyBtn = e.target.closest('.copy-chip, .copy-chip-btn');
        if (copyBtn) {
            const text = copyBtn.dataset.copy;
            try {
                await navigator.clipboard.writeText(text);
                showToast(`Copiado: ${text}`);
            } catch {
                showToast(`Ramal: ${text}`);
            }
            return;
        }

        const delMap = [
            ['.btn-delete-task', 'api/tasks.php', 'Excluir esta tarefa e todos os seus eventos?'],
            ['.btn-delete-notice', 'api/notices.php', 'Remover este aviso?'],
            ['.btn-delete-link', 'api/quick_links.php', 'Remover este link?'],
            ['.btn-delete-vacation', 'api/vacations.php', 'Remover este período?'],
            ['.btn-delete-contact', 'api/contacts.php', 'Remover este contato?'],
        ];

        for (const [sel, endpoint, confirmMsg] of delMap) {
            const btn = e.target.closest(sel);
            if (btn) {
                if (!confirm(confirmMsg)) return;
                try {
                    await api(`${endpoint}?id=${Number(btn.dataset.id)}`, 'DELETE');
                    await loadDashboard(true);
                    showToast('Registro removido.');
                } catch (err) {
                    showToast(err.message);
                }
                return;
            }
        }
    });

    document.addEventListener('change', async e => {
        const statusSel = e.target.closest('.task-status-change');
        if (statusSel) {
            try {
                await api('api/tasks.php', 'PUT', {
                    id: Number(statusSel.dataset.id),
                    status: statusSel.value,
                });
                await loadDashboard(true);
                showToast('Status atualizado!');
            } catch (err) {
                showToast(err.message);
            }
        }
    });

    document.addEventListener('submit', async e => {
        const evForm = e.target.closest('.quick-event-form');
        if (!evForm) return;
        e.preventDefault();
        const taskId = Number(evForm.dataset.taskId);
        const author = evForm.author.value.trim();
        const eventText = evForm.event_text.value.trim();
        if (!eventText) return;
        if (author) localStorage.setItem('ssti_last_author', author);
        try {
            await api('api/task_events.php', 'POST', {
                task_id: taskId,
                author: author || 'SSTI',
                event_text: eventText,
            });
            await loadDashboard(true);
            showToast('Evento registrado na tarefa!');
        } catch (err) {
            showToast(err.message);
        }
    });

    // Inicialização
    applyTvMode();
    updateClock();
    setInterval(updateClock, 1000);
    loadDashboard(false);

    // Auto-atualização silenciosa direto da base a cada 60 segundos (60.000 ms) sem recarregar a página
    setInterval(() => {
        const modalOpen = !$('#modal-backdrop').classList.contains('hidden');
        const activeTag = document.activeElement?.tagName;
        const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag);
        if (!modalOpen && !typing) {
            loadDashboard(true);
        }
    }, 60000);
})();
