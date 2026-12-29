(() => {
    'use strict';

    const initial = window.__EASYBASE_INITIAL__ || {};

    const state = {
        route: 'inicio',
        period: initial.activePeriod?.code || 'ALL',
        levelFilter: 'ALL',
        calendarFilter: 'ALL',
        selectedSublevel: 'B4',
        search: '',
        paymentFilter: 'ALL',
        authUser: initial.authUser || { allowedModules: [] },
        activePeriod: initial.activePeriod || { code: 'ALL', label: 'Ciclo actual (Todos)', prevGrowth: '+12%', monthlyGoal: 31500, history: [] },
        periods: initial.periods || [],
        programBlocks: initial.programBlocks || [],
        stages: initial.stages || [],
        modalities: initial.modalities || [],
        calendars: initial.calendars || [],
        calendarEvents: initial.calendarEvents || [],
        students: initial.students || [],
        notifications: initial.notifications || [],
        schoolSettings: initial.schoolSettings || {},
        users: initial.users || [],
        roles: initial.roles || [],
        permissionsMatrix: initial.permissionsMatrix || []
    };

    const ROUTES = {
        'inicio': { section: 'inicio', tab: 'resumen', module: null, kicker: 'Resumen operativo', title: 'Panel principal', copy: 'Control diario de alumnos, modalidades, calendarios de 4 semanas y colegiaturas.' },
        'alumnos/registro': { section: 'alumnos', tab: 'registro', module: 'alumnos', kicker: 'Gestión estudiantil', title: 'Alumnos y matrícula', copy: 'Captura matrícula manual, fecha de nacimiento, modalidad, semana de ingreso y desglose de cobro.' },
        'alumnos/expedientes': { section: 'alumnos', tab: 'expedientes', module: 'alumnos', kicker: 'Historial y colocación', title: 'Expedientes de alumnos', copy: 'Consulta datos de contacto, tutor, modalidad, calendario de cobro y observaciones.' },
        'grupos/niveles': { section: 'grupos', tab: 'niveles', module: 'niveles', kicker: 'Ruta de 24 meses · Examen de colocación', title: 'Niveles y bloques del programa', copy: 'Estructura en 3 bloques de 8 meses: Bloque central, Desarrollo de habilidades y Certificaciones TOEFL.' },
        'grupos/modalidades': { section: 'grupos', tab: 'modalidades', module: 'niveles', kicker: 'Catálogo manual', title: 'Modalidades de estudio', copy: 'Crea y administra manualmente las modalidades disponibles para inscribir alumnos.' },
        'pagos/colegiaturas': { section: 'pagos', tab: 'colegiaturas', module: 'pagos', kicker: 'Control financiero · Ciclos de 4 semanas', title: 'Cargos y colegiaturas', copy: 'Desglose por Pago Base, HUB, Material e Inscripción con fechas calculadas según semana de ingreso.' },
        'pagos/adeudos': { section: 'pagos', tab: 'adeudos', module: 'pagos', kicker: 'Seguimiento de cobranza', title: 'Adeudos y vencimientos', copy: 'Prioriza alumnos con saldo pendiente o vencido y registra el cobro completo del ciclo.' },
        'pagos/recibos': { section: 'pagos', tab: 'recibos', module: 'pagos', kicker: 'Comprobantes', title: 'Recibos emitidos', copy: 'Consulta folios emitidos, desglose de los 4 conceptos e impresión de comprobantes.' },
        'pagos/calendario': { section: 'pagos', tab: 'calendario', module: 'pagos', kicker: 'Calendario CIP · 4 semanas hábiles', title: 'Calendarios 1–4 y días oficiales', copy: 'Reglas de renovación cada 4 semanas saltando vacaciones y recorriendo días de suspensión oficial.' },
        'reportes/financieros': { section: 'reportes', tab: 'financieros', module: 'reportes', kicker: 'Analítica financiera', title: 'Reportes financieros', copy: 'Ingresos cobrados frente a saldo por recuperar calculados desde MySQL.' },
        'reportes/exportaciones': { section: 'reportes', tab: 'exportaciones', module: 'reportes', kicker: 'Descarga de datos', title: 'Exportaciones y cortes', copy: 'Genera archivos CSV del padrón de alumnos y del corte de colegiaturas.' },
        'configuracion/usuarios': { section: 'configuracion', tab: 'usuarios', module: 'configuracion', kicker: 'Administración y cuentas', title: 'Usuarios y accesos', copy: 'Crea cuentas para el equipo administrativo, asigna roles y controla su acceso al sistema.' },
        'configuracion/permisos': { section: 'configuracion', tab: 'permisos', module: 'configuracion', kicker: 'Seguridad por rol', title: 'Matriz de privilegios', copy: 'Define qué módulos puede consultar o operar cada rol dentro de EasyBase.' },
        'configuracion/sistema': { section: 'configuracion', tab: 'sistema', module: 'configuracion', kicker: 'Servicios e implementación', title: 'Sistema y servicios', copy: 'Reglas generales de cobranza, recibos y estado del servicio.' }
    };

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const formatMoney = (amount) => `$${Number(amount || 0).toLocaleString('es-MX', { minimumFractionDigits: 0, maximumFractionDigits: 2 })} MXN`;

    const initials = (name) => String(name || 'EB')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0].toUpperCase())
        .join('');

    const hasModule = (moduleKey) => !moduleKey || (state.authUser?.allowedModules || []).includes(moduleKey);

    const getAllSublevels = () => state.stages.flatMap((stage) =>
        (stage.sublevels || []).map((sub) => ({
            code: sub,
            stageCode: stage.code,
            stageName: stage.shortLabel,
            blockName: stage.blockName
        }))
    );

    const getStageByCode = (code) => state.stages.find((s) => s.code === code) || state.stages[0] || { code: 'BASICO', shortLabel: 'Básico', name: 'Básico', blockName: 'Bloque central', sublevels: ['B1'] };
    const getSublevelMeta = (sub) => {
        const all = getAllSublevels();
        return all.find((s) => s.code === sub) || all[0] || { code: 'B4', stageCode: 'BASICO', stageName: 'Básico', blockName: 'Bloque central' };
    };

    const apiRequest = async (url, options = {}) => {
        const method = options.method || 'GET';
        const headers = {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            ...(options.body ? { 'Content-Type': 'application/json' } : {})
        };

        const response = await fetch(url, {
            method,
            headers,
            body: options.body ? JSON.stringify(options.body) : undefined
        });

        if (response.status === 401) {
            window.location.href = '/login';
            throw new Error('Tu sesión expiró.');
        }

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const firstErr = data.errors ? Object.values(data.errors)[0][0] : data.message;
            throw new Error(firstErr || 'Ocurrió un error al procesar la solicitud.');
        }

        return data;
    };

    const applyPayload = (payload) => {
        state.authUser = payload.authUser || state.authUser;
        state.activePeriod = payload.activePeriod || state.activePeriod;
        state.period = state.activePeriod.code;
        state.periods = payload.periods || state.periods;
        state.programBlocks = payload.programBlocks || state.programBlocks;
        state.stages = payload.stages || state.stages;
        state.modalities = payload.modalities || state.modalities;
        state.calendars = payload.calendars || state.calendars;
        state.calendarEvents = payload.calendarEvents || state.calendarEvents;
        state.students = payload.students || [];
        state.notifications = payload.notifications || [];
        state.schoolSettings = payload.schoolSettings || state.schoolSettings;
        state.users = payload.users || [];
        state.roles = payload.roles || [];
        state.permissionsMatrix = payload.permissionsMatrix || [];
    };

    const reloadDashboardData = async (periodCode = state.period) => {
        const payload = await apiRequest(`/dashboard/data?period=${encodeURIComponent(periodCode)}`);
        applyPayload(payload);
        renderNotifications();
        syncTopControls();
        renderCurrentView();
    };

    const getFilteredStudents = () => {
        const query = state.search.trim().toLowerCase();
        return state.students.filter((student) => {
            if (state.levelFilter !== 'ALL' && student.stage !== state.levelFilter) return false;
            if (state.paymentFilter !== 'ALL' && student.paymentStatus !== state.paymentFilter) return false;
            if (state.calendarFilter !== 'ALL' && String(student.calendarNumber) !== String(state.calendarFilter)) return false;
            if (query) {
                const haystack = `${student.name} ${student.email} ${student.code} ${student.modalityName} ${student.calendarName} ${student.sublevel} ${student.stageName} ${student.paymentStatus} ${student.receipt || ''}`.toLowerCase();
                if (!haystack.includes(query)) return false;
            }
            return true;
        });
    };

    const computeMetrics = (studentsSubset = state.students) => {
        const total = studentsSubset.length;
        const paidStudents = studentsSubset.filter((s) => s.paymentStatus === 'Pagado');
        const pendingStudents = studentsSubset.filter((s) => s.paymentStatus === 'Pendiente');
        const lateStudents = studentsSubset.filter((s) => s.paymentStatus === 'Vencido');

        const paidCount = paidStudents.length;
        const pendingCount = pendingStudents.length;
        const lateCount = lateStudents.length;
        const paidPct = total ? Math.round((paidCount / total) * 100) : 0;

        const collectedAmount = paidStudents.reduce((sum, s) => sum + Number(s.montoTotal || 0), 0);
        const pendingAmount = pendingStudents.reduce((sum, s) => sum + Number(s.montoTotal || 0), 0);
        const lateAmount = lateStudents.reduce((sum, s) => sum + Number(s.montoTotal || 0), 0);

        const byStage = state.stages.map((stage) => ({
            code: stage.code,
            shortLabel: stage.shortLabel,
            name: stage.name,
            count: studentsSubset.filter((s) => s.stage === stage.code).length
        }));

        return {
            total,
            paidCount,
            pendingCount,
            lateCount,
            paidPct,
            collectedAmount,
            pendingAmount,
            lateAmount,
            byStage
        };
    };

    const refreshIcons = () => {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    };

    const showToast = (title, message = '', tone = 'success') => {
        const container = $('#toast-container');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast toast-${tone}`;
        toast.setAttribute('role', 'status');
        toast.innerHTML = `
            <span class="toast-icon" aria-hidden="true">
                <i data-lucide="${tone === 'warning' || tone === 'error' ? 'alert-circle' : 'check-circle-2'}"></i>
            </span>
            <div class="toast-body">
                <strong>${escapeHtml(title)}</strong>
                ${message ? `<span>${escapeHtml(message)}</span>` : ''}
            </div>
            <button type="button" class="toast-close" aria-label="Cerrar aviso">
                <i data-lucide="x"></i>
            </button>
        `;
        container.appendChild(toast);
        refreshIcons();

        const close = () => {
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 200);
        };
        $('.toast-close', toast).addEventListener('click', close);
        setTimeout(close, 4200);
    };

    const setRoute = (routeKey, updateHash = true) => {
        const normalized = ROUTES[routeKey] ? routeKey : 'inicio';
        state.route = normalized;
        if (updateHash) {
            window.location.hash = normalized;
        }
        hideRailFlyout();
        updateSidebarState();
        renderCurrentView();
        if (window.innerWidth <= 1024) {
            setMenuOpen(false);
        }
    };

    const updateSidebarState = () => {
        const meta = ROUTES[state.route] || ROUTES.inicio;
        $$('.dashboard-nav [data-route]').forEach((link) => {
            const isActive = link.dataset.route === state.route;
            link.classList.toggle('is-active', isActive);
            if (isActive) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        $$('.nav-group').forEach((group) => {
            const belongs = group.dataset.section === meta.section;
            group.classList.toggle('is-current-section', belongs);
            if (belongs) {
                group.setAttribute('open', '');
            }
        });
    };

    const setMenuOpen = (open) => {
        document.body.classList.toggle('is-menu-open', open);
        $$('[data-menu-open], [data-menu-close], [data-menu-toggle]').forEach((btn) => {
            btn.setAttribute('aria-expanded', String(open));
        });
        if (open) hideRailFlyout();
    };

    let flyoutCloseTimer = null;

    const hideRailFlyout = () => {
        const flyout = $('#rail-flyout');
        if (flyout) flyout.hidden = true;
    };

    const showRailFlyoutForGroup = (group) => {
        if (document.body.classList.contains('is-menu-open') || window.innerWidth <= 1024) return;
        const flyout = $('#rail-flyout');
        const summary = $('summary', group);
        const subLinks = $$('.submenu a', group);
        if (!flyout || !summary || !subLinks.length) return;

        clearTimeout(flyoutCloseTimer);
        const rect = summary.getBoundingClientRect();
        const label = group.dataset.label || '';

        flyout.innerHTML = `
            <p class="flyout-title">${escapeHtml(label)}</p>
            ${subLinks.map((link) => `
                <a href="${escapeHtml(link.getAttribute('href') || '#')}" class="flyout-link ${link.dataset.route === state.route ? 'is-active' : ''}" data-flyout-route="${escapeHtml(link.dataset.route)}" role="menuitem">
                    ${escapeHtml(link.textContent.trim())}
                </a>
            `).join('')}
        `;

        flyout.style.top = `${Math.max(12, Math.min(rect.top, window.innerHeight - 180))}px`;
        flyout.style.left = `${rect.right + 12}px`;
        flyout.hidden = false;

        $$('[data-flyout-route]', flyout).forEach((link) => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                setRoute(link.dataset.flyoutRoute);
            });
        });
    };

    const scheduleHideRailFlyout = () => {
        clearTimeout(flyoutCloseTimer);
        flyoutCloseTimer = setTimeout(hideRailFlyout, 140);
    };

    const renderNotifications = () => {
        const list = $('#notifications-list');
        const badge = $('#notifications-badge');
        if (!list || !badge) return;

        const unread = state.notifications.filter((n) => !n.read).length;
        badge.textContent = unread > 0 ? String(unread) : '';
        badge.hidden = unread === 0;

        if (!state.notifications.length) {
            list.innerHTML = '<p class="notif-empty">No hay notificaciones recientes.</p>';
            return;
        }

        list.innerHTML = state.notifications.map((n) => `
            <button type="button" class="notification-item ${n.read ? '' : 'is-unread'}" data-notif-id="${escapeHtml(n.id)}" data-notif-route="${escapeHtml(n.route)}">
                <span class="notif-dot" aria-hidden="true"></span>
                <span class="notif-content">
                    <strong>${escapeHtml(n.title)}</strong>
                    <small>${escapeHtml(n.detail)}</small>
                    <time>${escapeHtml(n.time)}</time>
                </span>
            </button>
        `).join('');

        $$('.notification-item', list).forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = btn.dataset.notifId;
                const route = btn.dataset.notifRoute;
                try {
                    await apiRequest(`/dashboard/notifications/${encodeURIComponent(id)}/read`, { method: 'POST' });
                    const notif = state.notifications.find((item) => String(item.id) === String(id));
                    if (notif) notif.read = true;
                } catch {
                    // ignore
                }
                $('#notifications-popover').hidden = true;
                $('#notifications-btn').setAttribute('aria-expanded', 'false');
                renderNotifications();
                setRoute(route);
            });
        });
    };

    const syncTopControls = () => {
        const periodLabel = $('#period-label');
        const levelLabel = $('#level-label');
        const drawerPeriod = $('#drawer-period');

        if (periodLabel) periodLabel.textContent = state.activePeriod.label;
        if (drawerPeriod) drawerPeriod.textContent = state.activePeriod.label;
        if (levelLabel) {
            levelLabel.textContent = state.levelFilter === 'ALL'
                ? 'Todos los niveles'
                : getStageByCode(state.levelFilter).shortLabel;
        }

        const meta = ROUTES[state.route] || ROUTES.inicio;
        const kicker = $('#view-kicker');
        const title = $('#view-title');
        const copy = $('#view-copy');
        if (kicker) kicker.textContent = meta.kicker;
        if (title) title.textContent = meta.title;
        if (copy) copy.textContent = meta.copy;
    };

    const statusBadgeHtml = (status) => {
        const map = {
            'Pagado': 'badge-success',
            'Pendiente': 'badge-warning',
            'Vencido': 'badge-danger',
            'Activo': 'badge-success',
            'Inactivo': 'badge-neutral',
            'Nuevo': 'badge-info'
        };
        const cls = map[status] || 'badge-neutral';
        return `<span class="status-pill ${cls}">${escapeHtml(status)}</span>`;
    };

    const calendarPillHtml = (num, name, color) => `
        <span class="cal-pill" style="--cal-color: ${escapeHtml(color || '#0f172a')}">
            <span class="cal-dot"></span>
            ${escapeHtml(name || `Calendario ${num}`)}
        </span>
    `;

    const emptyStateHtml = (title, copy) => `
        <div class="empty-state">
            <span class="empty-icon" aria-hidden="true"><i data-lucide="search-x"></i></span>
            <h3>${escapeHtml(title)}</h3>
            <p>${escapeHtml(copy)}</p>
            <button type="button" class="btn-secondary" data-clear-filters>Limpiar filtros</button>
        </div>
    `;

    const restrictedStateHtml = (moduleKey) => `
        <section class="card panel-card">
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true"><i data-lucide="shield-alert"></i></span>
                <h3>Acceso restringido por privilegios</h3>
                <p>Tu rol actual (<strong>${escapeHtml(state.authUser?.roleName || 'Usuario')}</strong>) no tiene permiso para operar el módulo <strong>${escapeHtml(moduleKey)}</strong>.</p>
                <button type="button" class="btn-secondary" data-navigate="inicio">Volver al inicio</button>
            </div>
        </section>
    `;

    const renderSectionTabs = (tabs, activeTab) => `
        <div class="view-tabs" role="tablist" aria-label="Subsecciones">
            ${tabs.map((tab) => `
                <button
                    type="button"
                    role="tab"
                    class="tab-btn ${tab.id === activeTab ? 'is-active' : ''}"
                    aria-selected="${tab.id === activeTab}"
                    data-route-tab="${escapeHtml(tab.route)}"
                >
                    <i data-lucide="${escapeHtml(tab.icon)}" aria-hidden="true"></i>
                    <span>${escapeHtml(tab.label)}</span>
                    ${tab.count !== undefined ? `<span class="tab-count">${escapeHtml(tab.count)}</span>` : ''}
                </button>
            `).join('')}
        </div>
    `;

    // Main Views Renderers
    const renderOverview = (root) => {
        const filtered = getFilteredStudents();
        const metrics = computeMetrics(filtered);
        const maxBar = Math.max(...metrics.byStage.map((b) => b.count), 1);

        const paidDeg = metrics.total ? Math.round((metrics.paidCount / metrics.total) * 100) : 0;
        const pendingDeg = metrics.total ? Math.round(((metrics.paidCount + metrics.pendingCount) / metrics.total) * 100) : 0;
        const donutStyle = metrics.total
            ? `background: conic-gradient(#0f172a 0 ${paidDeg}%, #f59e0b ${paidDeg}% ${pendingDeg}%, #e11d48 ${pendingDeg}% 100%);`
            : `background: #e2e8f0;`;

        const recentStudents = filtered.slice(0, 6);
        const canNiveles = hasModule('niveles');
        const canPagos = hasModule('pagos');
        const canAlumnos = hasModule('alumnos');

        root.innerHTML = `
            <section class="kpi-grid" aria-label="Indicadores principales">
                <article class="kpi-card">
                    <div class="kpi-top">
                        <span class="kpi-label">Alumnos activos</span>
                        <span class="kpi-icon"><i data-lucide="users"></i></span>
                    </div>
                    <strong class="kpi-value">${metrics.total}</strong>
                    <p class="kpi-meta"><span class="trend-up">${escapeHtml(state.activePeriod.prevGrowth)}</span> vs. mes anterior</p>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <span class="kpi-label">Pagos al corriente</span>
                        <span class="kpi-icon"><i data-lucide="wallet"></i></span>
                    </div>
                    <strong class="kpi-value">${metrics.paidCount}</strong>
                    <p class="kpi-meta"><span class="trend-up">${metrics.paidPct}%</span> de la matrícula</p>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <span class="kpi-label">Ingreso cobrado</span>
                        <span class="kpi-icon"><i data-lucide="trending-up"></i></span>
                    </div>
                    <strong class="kpi-value">${formatMoney(metrics.collectedAmount)}</strong>
                    <p class="kpi-meta">Meta mensual: ${formatMoney(state.activePeriod.monthlyGoal)}</p>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <span class="kpi-label">Saldo por recuperar</span>
                        <span class="kpi-icon"><i data-lucide="alert-circle"></i></span>
                    </div>
                    <strong class="kpi-value">${formatMoney(metrics.pendingAmount + metrics.lateAmount)}</strong>
                    <p class="kpi-meta"><span>${metrics.pendingCount}</span> pendientes · <span>${metrics.lateCount}</span> vencidos</p>
                </article>
            </section>

            <section class="overview-grid">
                <article class="card panel-card">
                    <div class="card-head">
                        <div>
                            <h2>Alumnos por etapa</h2>
                            <p>Distribución en la ruta de 24 meses (${metrics.total} alumnos filtrados)</p>
                        </div>
                        ${canNiveles ? `
                            <button type="button" class="btn-ghost btn-sm" data-navigate="grupos/niveles">
                                Ver niveles <i data-lucide="arrow-right"></i>
                            </button>
                        ` : ''}
                    </div>
                    <div class="bar-chart" aria-label="Gráfica de alumnos por etapa">
                        ${metrics.byStage.map((item) => {
                            const pct = Math.max(12, Math.round((item.count / maxBar) * 100));
                            return `
                                <button type="button" class="bar-col ${state.levelFilter === item.code ? 'is-selected' : ''}" data-filter-level="${escapeHtml(item.code)}" title="Filtrar por ${escapeHtml(item.name)}">
                                    <span class="bar-count">${item.count}</span>
                                    <span class="bar-track">
                                        <span class="bar-fill" style="height: ${item.count ? pct : 4}%"></span>
                                    </span>
                                    <span class="bar-label">${escapeHtml(item.shortLabel)}</span>
                                </button>
                            `;
                        }).join('')}
                    </div>
                </article>

                <article class="card panel-card">
                    <div class="card-head">
                        <div>
                            <h2>Estado de colegiaturas</h2>
                            <p>Corte: ${escapeHtml(state.activePeriod.label)}</p>
                        </div>
                        ${canPagos ? `
                            <button type="button" class="btn-ghost btn-sm" data-navigate="pagos/adeudos">
                                Gestionar <i data-lucide="arrow-right"></i>
                            </button>
                        ` : ''}
                    </div>
                    <div class="donut-layout">
                        <div class="donut-ring" style="${donutStyle}" aria-label="${metrics.paidPct}% al corriente">
                            <div class="donut-center">
                                <strong>${metrics.paidPct}%</strong>
                                <span>Al corriente</span>
                            </div>
                        </div>
                        <div class="donut-legend">
                            <button type="button" class="legend-row" data-navigate-payment="Pagado">
                                <span class="legend-dot dot-paid"></span>
                                <span>Pagado</span>
                                <strong>${metrics.paidCount} · ${formatMoney(metrics.collectedAmount)}</strong>
                            </button>
                            <button type="button" class="legend-row" data-navigate-payment="Pendiente">
                                <span class="legend-dot dot-pending"></span>
                                <span>Pendiente</span>
                                <strong>${metrics.pendingCount} · ${formatMoney(metrics.pendingAmount)}</strong>
                            </button>
                            <button type="button" class="legend-row" data-navigate-payment="Vencido">
                                <span class="legend-dot dot-late"></span>
                                <span>Vencido</span>
                                <strong>${metrics.lateCount} · ${formatMoney(metrics.lateAmount)}</strong>
                            </button>
                        </div>
                    </div>
                </article>

                <article class="card panel-card table-span">
                    <div class="card-head">
                        <div>
                            <h2>Seguimiento de alumnos</h2>
                            <p>Matrícula, modalidad, calendario de 4 semanas y monto total de cargo</p>
                        </div>
                        <div class="card-actions">
                            <select class="select-inline" id="overview-payment-filter" aria-label="Filtrar por estado de pago">
                                <option value="ALL" ${state.paymentFilter === 'ALL' ? 'selected' : ''}>Todos los pagos</option>
                                <option value="Pagado" ${state.paymentFilter === 'Pagado' ? 'selected' : ''}>Pagado</option>
                                <option value="Pendiente" ${state.paymentFilter === 'Pendiente' ? 'selected' : ''}>Pendiente</option>
                                <option value="Vencido" ${state.paymentFilter === 'Vencido' ? 'selected' : ''}>Vencido</option>
                            </select>
                            ${canAlumnos ? `
                                <button type="button" class="btn-ghost btn-sm" data-navigate="alumnos/registro">
                                    Ver todos <i data-lucide="arrow-right"></i>
                                </button>
                            ` : ''}
                        </div>
                    </div>
                    ${recentStudents.length ? `
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Matrícula / Alumno</th>
                                        <th>Modalidad / Nivel</th>
                                        <th>Calendario y vencimiento</th>
                                        <th>Monto total</th>
                                        <th>Estado</th>
                                        <th class="text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${recentStudents.map((student) => `
                                        <tr>
                                            <td>
                                                <div class="cell-person">
                                                    <span class="mini-avatar">${escapeHtml(initials(student.name))}</span>
                                                    <div>
                                                        <strong>${escapeHtml(student.name)}</strong>
                                                        <small>${escapeHtml(student.code)} · ${escapeHtml(student.email)}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <strong>${escapeHtml(student.modalityName)}</strong>
                                                <small>${escapeHtml(student.stageLabel)} · ${escapeHtml(student.sublevel)}</small>
                                            </td>
                                            <td>
                                                ${calendarPillHtml(student.calendarNumber, student.calendarName, student.calendarColor)}
                                                <small>Vence: ${escapeHtml(student.dueDate || '-')}</small>
                                            </td>
                                            <td class="num">
                                                <strong>${formatMoney(student.montoTotal)}</strong>
                                                <small>Base ${formatMoney(student.pagoBase)} - HUB ${formatMoney(student.pagoHub)}</small>
                                            </td>
                                            <td>${statusBadgeHtml(student.paymentStatus)}</td>
                                            <td class="text-right">
                                                <div class="row-actions">
                                                    <button type="button" class="btn-icon" data-view-student="${escapeHtml(student.id)}" title="Ver expediente">
                                                        <i data-lucide="eye"></i>
                                                    </button>
                                                    ${canPagos && student.paymentStatus !== 'Pagado' ? `
                                                        <button type="button" class="btn-xs-primary" data-pay-student="${escapeHtml(student.id)}">
                                                            Cobrar
                                                        </button>
                                                    ` : ''}
                                                    ${student.paymentStatus === 'Pagado' ? `
                                                        <button type="button" class="btn-icon" data-receipt-student="${escapeHtml(student.id)}" title="Ver recibo">
                                                            <i data-lucide="receipt"></i>
                                                        </button>
                                                    ` : ''}
                                                </div>
                                            </td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    ` : emptyStateHtml('Sin alumnos con esos filtros', 'Ajusta la etapa, estado de pago o búsqueda para ver resultados.')}
                </article>
            </section>
        `;

        $('#overview-payment-filter')?.addEventListener('change', (e) => {
            state.paymentFilter = e.target.value;
            renderCurrentView();
        });

        $$('[data-filter-level]', root).forEach((btn) => {
            btn.addEventListener('click', () => {
                const lvl = btn.dataset.filterLevel;
                state.levelFilter = state.levelFilter === lvl ? 'ALL' : lvl;
                syncTopControls();
                renderCurrentView();
            });
        });

        $$('[data-navigate-payment]', root).forEach((btn) => {
            btn.addEventListener('click', () => {
                state.paymentFilter = btn.dataset.navigatePayment;
                if (hasModule('pagos')) {
                    setRoute('pagos/colegiaturas');
                } else {
                    renderCurrentView();
                }
            });
        });
    };

    const renderAlumnosView = (root, tab) => {
        const tabs = [
            { id: 'registro', label: 'Registro de alumnos', icon: 'users', route: 'alumnos/registro', count: state.students.length },
            { id: 'expedientes', label: 'Expedientes', icon: 'folder-open', route: 'alumnos/expedientes' }
        ];

        const filtered = getFilteredStudents();
        const canPagos = hasModule('pagos');

        if (tab === 'expedientes') {
            root.innerHTML = `
                ${renderSectionTabs(tabs, tab)}
                ${filtered.length ? `
                    <section class="cards-grid-3">
                        ${filtered.map((student) => `
                            <article class="card record-card">
                                <div class="record-head">
                                    <div class="cell-person">
                                        <span class="mini-avatar">${escapeHtml(initials(student.name))}</span>
                                        <div>
                                            <h3>${escapeHtml(student.name)}</h3>
                                            <small>${escapeHtml(student.code)} · Nac. ${escapeHtml(student.birthDate || 'N/D')}</small>
                                        </div>
                                    </div>
                                    ${statusBadgeHtml(student.paymentStatus)}
                                </div>
                                <dl class="record-meta">
                                    <div><dt>Nivel</dt><dd>${escapeHtml(student.stageLabel)} · ${escapeHtml(student.sublevel)}</dd></div>
                                    <div><dt>Modalidad</dt><dd>${escapeHtml(student.modalityName)}</dd></div>
                                    <div><dt>Calendario</dt><dd>${escapeHtml(student.calendarName)}</dd></div>
                                    <div><dt>Tutor / Contacto</dt><dd>${escapeHtml(student.guardian)}</dd></div>
                                </dl>
                                <p class="record-note">${escapeHtml(student.notes || 'Sin observaciones.')}</p>
                                <div class="record-actions">
                                    <button type="button" class="btn-secondary btn-sm" data-view-student="${escapeHtml(student.id)}">Abrir expediente</button>
                                    <button type="button" class="btn-ghost btn-sm" data-edit-student="${escapeHtml(student.id)}">Editar</button>
                                </div>
                            </article>
                        `).join('')}
                    </section>
                ` : `<section class="card panel-card">${emptyStateHtml('No hay expedientes que coincidan', 'Prueba limpiando los filtros o la búsqueda superior.')}</section>`}
            `;
            return;
        }

        root.innerHTML = `
            ${renderSectionTabs(tabs, tab)}
            <section class="card panel-card">
                <div class="toolbar">
                    <div class="toolbar-group">
                        <select class="select-inline" id="students-payment-filter" aria-label="Filtrar por pago">
                            <option value="ALL" ${state.paymentFilter === 'ALL' ? 'selected' : ''}>Todos los estados</option>
                            <option value="Pagado" ${state.paymentFilter === 'Pagado' ? 'selected' : ''}>Pagado</option>
                            <option value="Pendiente" ${state.paymentFilter === 'Pendiente' ? 'selected' : ''}>Pendiente</option>
                            <option value="Vencido" ${state.paymentFilter === 'Vencido' ? 'selected' : ''}>Vencido</option>
                        </select>
                        <select class="select-inline" id="students-calendar-filter" aria-label="Filtrar por calendario">
                            <option value="ALL" ${state.calendarFilter === 'ALL' ? 'selected' : ''}>Todos los calendarios</option>
                            ${state.calendars.map((c) => `<option value="${c.number}" ${String(state.calendarFilter) === String(c.number) ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}
                        </select>
                        <span class="chip-neutral">${filtered.length} alumnos mostrados</span>
                    </div>
                    <div class="toolbar-group">
                        <button type="button" class="btn-secondary btn-sm" data-export-csv="alumnos">
                            <i data-lucide="download"></i> Exportar CSV
                        </button>
                        <button type="button" class="btn-primary btn-sm" data-open-student-modal>
                            <i data-lucide="user-plus"></i> Nuevo alumno
                        </button>
                    </div>
                </div>

                ${filtered.length ? `
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Matrícula / Alumno</th>
                                    <th>Nac. / Tutor</th>
                                    <th>Nivel / Modalidad</th>
                                    <th>Calendario / Inicio</th>
                                    <th>Cargo actual</th>
                                    <th>Estado</th>
                                    <th class="text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${filtered.map((student) => `
                                    <tr>
                                        <td>
                                            <div class="cell-person">
                                                <span class="mini-avatar">${escapeHtml(initials(student.name))}</span>
                                                <div>
                                                    <strong>${escapeHtml(student.name)}</strong>
                                                    <small>${escapeHtml(student.code)} · ${escapeHtml(student.email)}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <strong>${escapeHtml(student.birthDate || 'Sin fecha')}</strong>
                                            <small>${escapeHtml(student.guardian)} · ${escapeHtml(student.phone)}</small>
                                        </td>
                                        <td>
                                            <strong>${escapeHtml(student.stageLabel)} · ${escapeHtml(student.sublevel)}</strong>
                                            <small>${escapeHtml(student.modalityName)}</small>
                                        </td>
                                        <td>
                                            ${calendarPillHtml(student.calendarNumber, student.calendarName, student.calendarColor)}
                                            <small>Vence: ${escapeHtml(student.dueDate || '-')}</small>
                                        </td>
                                        <td class="num">
                                            <strong>${formatMoney(student.montoTotal)}</strong>
                                            <small>Base ${formatMoney(student.pagoBase)} · -HUB ${formatMoney(student.pagoHub)}</small>
                                        </td>
                                        <td>${statusBadgeHtml(student.paymentStatus)}</td>
                                        <td class="text-right">
                                            <div class="row-actions">
                                                <button type="button" class="btn-icon" data-view-student="${escapeHtml(student.id)}" title="Ver expediente"><i data-lucide="eye"></i></button>
                                                <button type="button" class="btn-icon" data-edit-student="${escapeHtml(student.id)}" title="Editar alumno"><i data-lucide="pencil"></i></button>
                                                ${canPagos && student.paymentStatus !== 'Pagado' ? `<button type="button" class="btn-xs-primary" data-pay-student="${escapeHtml(student.id)}">Cobrar</button>` : ''}
                                            </div>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                ` : emptyStateHtml('Sin alumnos encontrados', 'No hay registros que coincidan con tu búsqueda o filtros.')}
            </section>
        `;

        $('#students-payment-filter')?.addEventListener('change', (e) => {
            state.paymentFilter = e.target.value;
            renderCurrentView();
        });
        $('#students-calendar-filter')?.addEventListener('change', (e) => {
            state.calendarFilter = e.target.value;
            renderCurrentView();
        });
    };

    const renderGruposView = (root, tab) => {
        const tabs = [
            { id: 'niveles', label: 'Niveles (24 meses)', icon: 'layers', route: 'grupos/niveles' },
            { id: 'modalidades', label: 'Modalidades', icon: 'sliders-horizontal', route: 'grupos/modalidades', count: state.modalities.length }
        ];

        if (tab === 'modalidades') {
            root.innerHTML = `
                ${renderSectionTabs(tabs, tab)}
                <section class="card panel-card">
                    <div class="toolbar">
                        <span class="chip-neutral">${state.modalities.length} modalidades registradas</span>
                        <button type="button" class="btn-primary btn-sm" id="add-modality-btn">
                            <i data-lucide="plus"></i> Nueva modalidad
                        </button>
                    </div>
                    ${state.modalities.length ? `
                        <div class="cards-grid-3">
                            ${state.modalities.map((mod) => `
                                <article class="card record-card">
                                    <div class="record-head">
                                        <h3>${escapeHtml(mod.name)}</h3>
                                        <span class="chip-neutral">${mod.studentsCount || 0} alumnos</span>
                                    </div>
                                    <p class="record-note">${escapeHtml(mod.description || 'Sin descripción adicional.')}</p>
                                    <div class="record-actions">
                                        <button type="button" class="btn-secondary btn-sm" data-edit-modality="${escapeHtml(mod.id)}">Editar</button>
                                        <button type="button" class="btn-ghost btn-sm" data-delete-modality="${escapeHtml(mod.id)}">Eliminar</button>
                                    </div>
                                </article>
                            `).join('')}
                        </div>
                    ` : emptyStateHtml('Sin modalidades registradas', 'Agrega manualmente las modalidades que ofrece tu escuela.')}
                </section>
            `;

            $('#add-modality-btn')?.addEventListener('click', () => openModalityModal());
            $$('[data-edit-modality]', root).forEach((btn) => {
                btn.addEventListener('click', () => openModalityModal(Number(btn.dataset.editModality)));
            });
            $$('[data-delete-modality]', root).forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const mod = state.modalities.find((m) => Number(m.id) === Number(btn.dataset.deleteModality));
                    if (!mod || !window.confirm(`¿Eliminar la modalidad "${mod.name}"?`)) return;
                    try {
                        const res = await apiRequest(`/dashboard/modalities/${mod.id}`, { method: 'DELETE' });
                        showToast('Modalidad eliminada', res.message);
                        await reloadDashboardData();
                    } catch (err) {
                        showToast('No se pudo eliminar', err.message, 'error');
                    }
                });
            });
            return;
        }

        // Niveles view preserved cleanly (without fixed price labels)
        const selectedMeta = getSublevelMeta(state.selectedSublevel);
        const studentsInSelected = state.students.filter((s) => s.sublevel === state.selectedSublevel);
        const canAlumnos = hasModule('alumnos');

        root.innerHTML = `
            ${renderSectionTabs(tabs, 'niveles')}
            <section class="card panel-card">
                <div class="card-head">
                    <div>
                        <h2>Ruta de aprendizaje · 24 meses en 3 bloques</h2>
                        <p>Basado en el resultado del examen de colocación. Haz clic en cualquier subnivel para inspeccionar el punto de inicio y sus alumnos.</p>
                    </div>
                    <span class="level-badge">Meta: 24 meses · TOEFL</span>
                </div>

                <div class="roadmap-blocks">
                    ${state.programBlocks.map((block, index) => {
                        const blockStudents = state.students.filter((s) => (block.stages || []).includes(s.stage));
                        return `
                            <article class="roadmap-block block-tone-${index + 1}">
                                <div class="block-head">
                                    <span class="block-duration">${escapeHtml(block.duration)}</span>
                                    <span class="chip-neutral">${blockStudents.length} alumnos</span>
                                </div>
                                <h3>${escapeHtml(block.name)}</h3>
                                <p class="block-includes">${escapeHtml(block.includes)}</p>
                                <p class="block-goal">${escapeHtml(block.goal)}</p>
                            </article>
                        `;
                    }).join('')}
                </div>

                <div class="roadmap-axis" aria-label="Línea de progreso de subniveles">
                    ${state.stages.map((stage) => `
                        <div class="axis-stage">
                            <div class="axis-sublevels">
                                ${(stage.sublevels || []).map((sub) => {
                                    const count = state.students.filter((s) => s.sublevel === sub).length;
                                    const isSelected = state.selectedSublevel === sub;
                                    return `
                                        <button
                                            type="button"
                                            class="sublevel-node ${isSelected ? 'is-selected' : ''}"
                                            data-select-sublevel="${escapeHtml(sub)}"
                                            title="${escapeHtml(stage.shortLabel)} · ${escapeHtml(sub)} (${count} alumnos)"
                                        >
                                            ${isSelected ? '<span class="placement-pin">Comienzas aquí</span>' : ''}
                                            <strong>${escapeHtml(sub)}</strong>
                                            <small>${count} alum.</small>
                                        </button>
                                    `;
                                }).join('')}
                            </div>
                            <span class="axis-stage-label">${escapeHtml(stage.shortLabel)}</span>
                        </div>
                    `).join('')}
                </div>

                <div class="placement-detail-bar">
                    <div>
                        <span class="chip-neutral">Nivel seleccionado: <strong>${escapeHtml(selectedMeta.code)}</strong> · ${escapeHtml(selectedMeta.stageName)} (${escapeHtml(selectedMeta.blockName)})</span>
                        <p class="placement-summary">
                            ${studentsInSelected.length
                                ? `${studentsInSelected.length} alumno(s) cursando actualmente ${escapeHtml(selectedMeta.code)}: ${studentsInSelected.map((s) => s.name).join(', ')}.`
                                : `Actualmente no hay alumnos cursando ${escapeHtml(selectedMeta.code)}.`}
                        </p>
                    </div>
                    ${canAlumnos ? `
                        <button type="button" class="btn-secondary btn-sm" data-filter-stage-go="${escapeHtml(selectedMeta.stageCode)}">
                            Ver alumnos de ${escapeHtml(selectedMeta.stageName)} <i data-lucide="arrow-right"></i>
                        </button>
                    ` : ''}
                </div>
            </section>

            <section class="cards-grid-3 mt-md">
                ${state.stages.map((stage) => {
                    const stageStudents = state.students.filter((s) => s.stage === stage.code);
                    return `
                        <article class="card record-card">
                            <div class="record-head">
                                <span class="level-badge">${escapeHtml(stage.shortLabel)}</span>
                                <span class="chip-neutral">${stageStudents.length} alumnos</span>
                            </div>
                            <h3 class="mt-sm">${escapeHtml(stage.name)}</h3>
                            <p class="record-note">${escapeHtml(stage.description)}</p>
                            <dl class="record-meta">
                                <div><dt>Bloque</dt><dd>${escapeHtml(stage.blockName)}</dd></div>
                                <div><dt>Duración estimada</dt><dd>${escapeHtml(stage.duration)}</dd></div>
                                <div><dt>Subniveles</dt><dd>${escapeHtml((stage.sublevels || []).join(' · '))}</dd></div>
                            </dl>
                            ${canAlumnos ? `
                                <div class="record-actions mt-sm">
                                    <button type="button" class="btn-secondary btn-sm" data-filter-stage-go="${escapeHtml(stage.code)}">Ver alumnos (${stageStudents.length})</button>
                                </div>
                            ` : ''}
                        </article>
                    `;
                }).join('')}
            </section>
        `;

        $$('[data-select-sublevel]', root).forEach((btn) => {
            btn.addEventListener('click', () => {
                state.selectedSublevel = btn.dataset.selectSublevel;
                renderCurrentView();
            });
        });

        $$('[data-filter-stage-go]', root).forEach((btn) => {
            btn.addEventListener('click', () => {
                state.levelFilter = btn.dataset.filterStageGo;
                syncTopControls();
                setRoute('alumnos/registro');
            });
        });
    };

    const renderPagosView = (root, tab) => {
        const allMetrics = computeMetrics(state.students);
        const tabs = [
            { id: 'colegiaturas', label: 'Colegiaturas y cargos', icon: 'credit-card', route: 'pagos/colegiaturas', count: state.students.length },
            { id: 'adeudos', label: 'Adeudos y vencidos', icon: 'alert-triangle', route: 'pagos/adeudos', count: allMetrics.pendingCount + allMetrics.lateCount },
            { id: 'recibos', label: 'Recibos emitidos', icon: 'receipt', route: 'pagos/recibos', count: allMetrics.paidCount },
            { id: 'calendario', label: 'Calendario 4 sem.', icon: 'calendar-range', route: 'pagos/calendario' }
        ];

        if (tab === 'calendario') {
            const eventTypeLabels = {
                vacaciones: { label: 'Periodo vacacional (salta semana)', badge: 'badge-warning' },
                suspension_oficial: { label: 'Suspensión oficial (recorre cobro)', badge: 'badge-danger' },
                suspension_no_oficial: { label: 'Suspensión no oficial', badge: 'badge-neutral' },
                regreso: { label: 'Regreso a clases', badge: 'badge-success' }
            };

            root.innerHTML = `
                ${renderSectionTabs(tabs, tab)}
                <section class="cards-grid-2">
                    ${state.calendars.map((cal) => {
                        const count = state.students.filter((s) => Number(s.calendarNumber) === Number(cal.number)).length;
                        return `
                            <article class="card record-card">
                                <div class="record-head">
                                    ${calendarPillHtml(cal.number, cal.name, cal.color)}
                                    <span class="chip-neutral">${count} alumnos asignados</span>
                                </div>
                                <p class="record-note mt-sm">${escapeHtml(cal.description || '')}</p>
                                <div class="record-actions">
                                    <button type="button" class="btn-secondary btn-sm" data-cal-filter-go="${cal.number}">Ver alumnos de ${escapeHtml(cal.name)}</button>
                                </div>
                            </article>
                        `;
                    }).join('')}
                </section>

                <section class="card panel-card mt-md">
                    <div class="card-head">
                        <div>
                            <h2>Días oficiales y periodos vacacionales (CIP 2027)</h2>
                            <p>Al calcular el cobro cada 4 semanas hábiles, las vacaciones recorren la semana y los días oficiales recorren el vencimiento al siguiente día hábil.</p>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Evento / Fecha</th>
                                    <th>Tipo</th>
                                    <th>Inicio</th>
                                    <th>Fin</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${state.calendarEvents.map((ev) => {
                                    const meta = eventTypeLabels[ev.type] || { label: ev.type, badge: 'badge-neutral' };
                                    return `
                                        <tr>
                                            <td><strong>${escapeHtml(ev.title)}</strong></td>
                                            <td><span class="status-pill ${meta.badge}">${escapeHtml(meta.label)}</span></td>
                                            <td class="num">${escapeHtml(ev.startDate)}</td>
                                            <td class="num">${escapeHtml(ev.endDate)}</td>
                                        </tr>
                                    `;
                                }).join('')}
                            </tbody>
                        </table>
                    </div>
                </section>
            `;

            $$('[data-cal-filter-go]', root).forEach((btn) => {
                btn.addEventListener('click', () => {
                    state.calendarFilter = btn.dataset.calFilterGo;
                    setRoute('pagos/colegiaturas');
                });
            });
            return;
        }

        const filtered = getFilteredStudents().filter((student) => {
            if (tab === 'adeudos') return student.paymentStatus === 'Pendiente' || student.paymentStatus === 'Vencido';
            if (tab === 'recibos') return student.paymentStatus === 'Pagado';
            return true;
        });

        root.innerHTML = `
            ${renderSectionTabs(tabs, tab)}
            <section class="kpi-grid kpi-grid-3">
                <article class="kpi-card">
                    <div class="kpi-top"><span class="kpi-label">Cobrado en el corte</span><span class="kpi-icon"><i data-lucide="check-circle-2"></i></span></div>
                    <strong class="kpi-value">${formatMoney(allMetrics.collectedAmount)}</strong>
                    <p class="kpi-meta"><span>${allMetrics.paidCount}</span> colegiaturas liquidadas</p>
                </article>
                <article class="kpi-card">
                    <div class="kpi-top"><span class="kpi-label">Por cobrar (pendiente)</span><span class="kpi-icon"><i data-lucide="clock"></i></span></div>
                    <strong class="kpi-value">${formatMoney(allMetrics.pendingAmount)}</strong>
                    <p class="kpi-meta"><span>${allMetrics.pendingCount}</span> alumnos en fecha próxima</p>
                </article>
                <article class="kpi-card">
                    <div class="kpi-top"><span class="kpi-label">Saldo vencido</span><span class="kpi-icon"><i data-lucide="alert-circle"></i></span></div>
                    <strong class="kpi-value">${formatMoney(allMetrics.lateAmount)}</strong>
                    <p class="kpi-meta"><span>${allMetrics.lateCount}</span> cuentas requieren seguimiento</p>
                </article>
            </section>

            <section class="card panel-card mt-md">
                <div class="toolbar">
                    <div class="toolbar-group">
                        ${tab === 'colegiaturas' ? `
                            <select class="select-inline" id="payments-tab-filter" aria-label="Filtrar estado">
                                <option value="ALL" ${state.paymentFilter === 'ALL' ? 'selected' : ''}>Todos los estados</option>
                                <option value="Pagado" ${state.paymentFilter === 'Pagado' ? 'selected' : ''}>Pagado</option>
                                <option value="Pendiente" ${state.paymentFilter === 'Pendiente' ? 'selected' : ''}>Pendiente</option>
                                <option value="Vencido" ${state.paymentFilter === 'Vencido' ? 'selected' : ''}>Vencido</option>
                            </select>
                        ` : ''}
                        <select class="select-inline" id="payments-cal-filter" aria-label="Filtrar por calendario">
                            <option value="ALL" ${state.calendarFilter === 'ALL' ? 'selected' : ''}>Todos los calendarios</option>
                            ${state.calendars.map((c) => `<option value="${c.number}" ${String(state.calendarFilter) === String(c.number) ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}
                        </select>
                        <span class="chip-neutral">${filtered.length} registros</span>
                    </div>
                    <div class="toolbar-group">
                        <button type="button" class="btn-secondary btn-sm" data-export-csv="pagos">
                            <i data-lucide="download"></i> Exportar corte CSV
                        </button>
                    </div>
                </div>

                ${filtered.length ? `
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Alumno / Matrícula</th>
                                    <th>Calendario y ciclo</th>
                                    <th>Base / -HUB</th>
                                    <th>Material / Insc.</th>
                                    <th>Monto total</th>
                                    <th>Estado</th>
                                    <th class="text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${filtered.map((student) => `
                                    <tr>
                                        <td>
                                            <div class="cell-person">
                                                <span class="mini-avatar">${escapeHtml(initials(student.name))}</span>
                                                <div>
                                                    <strong>${escapeHtml(student.name)}</strong>
                                                    <small>${escapeHtml(student.code)} · ${escapeHtml(student.receipt || 'Sin folio')}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            ${calendarPillHtml(student.calendarNumber, student.calendarName, student.calendarColor)}
                                            <small>Ciclo #${student.cycleNumber} · Vence ${escapeHtml(student.dueDate || '-')}</small>
                                        </td>
                                        <td class="num">
                                            <strong>Base: ${formatMoney(student.pagoBase)}</strong>
                                            <small>HUB (desc.): -${formatMoney(student.pagoHub)}</small>
                                        </td>
                                        <td class="num">
                                            <strong>Mat: ${formatMoney(student.pagoMaterial)}</strong>
                                            <small>Insc: ${formatMoney(student.pagoInscripcion)}</small>
                                        </td>
                                        <td class="num"><strong>${formatMoney(student.montoTotal)}</strong></td>
                                        <td>${statusBadgeHtml(student.paymentStatus)}</td>
                                        <td class="text-right">
                                            <div class="row-actions">
                                                <button type="button" class="btn-icon" data-edit-charge="${escapeHtml(student.id)}" title="Editar montos del cargo">
                                                    <i data-lucide="pencil"></i>
                                                </button>
                                                ${student.paymentStatus !== 'Pagado' ? `
                                                    <button type="button" class="btn-ghost btn-sm" data-remind-student="${escapeHtml(student.id)}">Recordar</button>
                                                    <button type="button" class="btn-xs-primary" data-pay-student="${escapeHtml(student.id)}">Cobrar</button>
                                                ` : `
                                                    <button type="button" class="btn-secondary btn-sm" data-renew-student="${escapeHtml(student.id)}" title="Generar siguiente ciclo de 4 semanas">
                                                        Renovar 4 sem.
                                                    </button>
                                                    <button type="button" class="btn-icon" data-receipt-student="${escapeHtml(student.id)}" title="Ver recibo">
                                                        <i data-lucide="file-text"></i>
                                                    </button>
                                                `}
                                            </div>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                ` : emptyStateHtml('Sin movimientos en esta vista', 'No hay registros que coincidan con el filtro aplicado.')}
            </section>
        `;

        $('#payments-tab-filter')?.addEventListener('change', (e) => {
            state.paymentFilter = e.target.value;
            renderCurrentView();
        });
        $('#payments-cal-filter')?.addEventListener('change', (e) => {
            state.calendarFilter = e.target.value;
            renderCurrentView();
        });
        $$('[data-edit-charge]', root).forEach((btn) => {
            btn.addEventListener('click', () => openChargeModal(Number(btn.dataset.editCharge), false));
        });
        $$('[data-renew-student]', root).forEach((btn) => {
            btn.addEventListener('click', () => openChargeModal(Number(btn.dataset.renewStudent), true));
        });
        $$('[data-remind-student]', root).forEach((btn) => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                try {
                    const res = await apiRequest(`/dashboard/students/${encodeURIComponent(btn.dataset.remindStudent)}/remind`, { method: 'POST' });
                    showToast('Recordatorio registrado', res.message);
                } catch (err) {
                    showToast('Error', err.message, 'error');
                } finally {
                    btn.disabled = false;
                }
            });
        });
    };

    const renderReportesView = (root, tab) => {
        const tabs = [
            { id: 'financieros', label: 'Financieros', icon: 'bar-chart-3', route: 'reportes/financieros' },
            { id: 'exportaciones', label: 'Exportaciones', icon: 'download', route: 'reportes/exportaciones' }
        ];

        const metrics = computeMetrics(state.students);

        if (tab === 'exportaciones') {
            root.innerHTML = `
                ${renderSectionTabs(tabs, tab)}
                <section class="cards-grid-2">
                    <article class="card record-card">
                        <span class="kpi-icon"><i data-lucide="users"></i></span>
                        <h3 class="mt-sm">Padrón completo de alumnos</h3>
                        <p class="record-note">Incluye matrícula, fecha de nacimiento, modalidad, calendario, los 4 conceptos de cobro y estado.</p>
                        <button type="button" class="btn-primary btn-sm" data-export-csv="alumnos">
                            <i data-lucide="download"></i> Descargar CSV
                        </button>
                    </article>
                    <article class="card record-card">
                        <span class="kpi-icon"><i data-lucide="receipt"></i></span>
                        <h3 class="mt-sm">Corte de colegiaturas y adeudos</h3>
                        <p class="record-note">Listado contable con Pago Base, HUB, Material, Inscripción, Monto Total, calendario y folio.</p>
                        <button type="button" class="btn-primary btn-sm" data-export-csv="pagos">
                            <i data-lucide="download"></i> Descargar CSV
                        </button>
                    </article>
                </section>
            `;
            return;
        }

        const history = state.activePeriod.history || [];
        const maxVal = Math.max(...history.map((h) => Number(h.collected || 0) + Number(h.pending || 0)), 1);

        root.innerHTML = `
            ${renderSectionTabs(tabs, tab)}
            <section class="kpi-grid kpi-grid-3">
                <article class="kpi-card">
                    <div class="kpi-top"><span class="kpi-label">Ingreso cobrado</span><span class="kpi-icon"><i data-lucide="trending-up"></i></span></div>
                    <strong class="kpi-value">${formatMoney(metrics.collectedAmount)}</strong>
                    <p class="kpi-meta">Meta mensual: ${formatMoney(state.activePeriod.monthlyGoal)}</p>
                </article>
                <article class="kpi-card">
                    <div class="kpi-top"><span class="kpi-label">Saldo por recuperar</span><span class="kpi-icon"><i data-lucide="wallet-cards"></i></span></div>
                    <strong class="kpi-value">${formatMoney(metrics.pendingAmount + metrics.lateAmount)}</strong>
                    <p class="kpi-meta">${metrics.pendingCount + metrics.lateCount} alumnos con saldo</p>
                </article>
                <article class="kpi-card">
                    <div class="kpi-top"><span class="kpi-label">Efectividad de cobranza</span><span class="kpi-icon"><i data-lucide="percent"></i></span></div>
                    <strong class="kpi-value">${metrics.paidPct}%</strong>
                    <p class="kpi-meta">Sobre ${metrics.total} cuentas activas</p>
                </article>
            </section>
            <section class="card panel-card mt-md">
                <div class="card-head">
                    <div>
                        <h2>Histórico de cobranza (6 meses)</h2>
                        <p>Totales reales calculados directamente desde MySQL (monto_total)</p>
                    </div>
                    <button type="button" class="btn-secondary btn-sm" data-export-csv="pagos">
                        <i data-lucide="download"></i> Exportar corte
                    </button>
                </div>
                <div class="bar-chart bar-chart-6">
                    ${history.map((item) => {
                        const collected = Number(item.collected || 0);
                        const hPct = Math.max(12, Math.round((collected / maxVal) * 100));
                        return `
                            <div class="bar-col">
                                <span class="bar-count">$${(collected / 1000).toFixed(1).replace(/\.0$/, '')}k</span>
                                <span class="bar-track">
                                    <span class="bar-fill" style="height: ${hPct}%"></span>
                                </span>
                                <span class="bar-label">${escapeHtml(item.month)}</span>
                            </div>
                        `;
                    }).join('')}
                </div>
            </section>
        `;
    };

    const renderConfiguracionView = (root, tab) => {
        const tabs = [
            { id: 'usuarios', label: 'Usuarios y cuentas', icon: 'user-cog', route: 'configuracion/usuarios', count: state.users.length },
            { id: 'permisos', label: 'Privilegios', icon: 'shield-check', route: 'configuracion/permisos' },
            { id: 'sistema', label: 'Sistema y servicios', icon: 'settings-2', route: 'configuracion/sistema' }
        ];

        if (tab === 'permisos') {
            root.innerHTML = `
                ${renderSectionTabs(tabs, tab)}
                <section class="card panel-card">
                    <div class="card-head">
                        <div>
                            <h2>Matriz de privilegios por rol</h2>
                            <p>Define qué módulos del sistema puede operar cada tipo de cuenta (persistente en MySQL)</p>
                        </div>
                        <button type="button" class="btn-primary btn-sm" id="save-permissions-btn">
                            <i data-lucide="save"></i> Guardar privilegios
                        </button>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Módulo del sistema</th>
                                    ${state.roles.map((r) => `<th class="text-center">${escapeHtml(r.name)}</th>`).join('')}
                                </tr>
                            </thead>
                            <tbody>
                                ${state.permissionsMatrix.map((perm, idx) => `
                                    <tr>
                                        <td><strong>${escapeHtml(perm.moduleName)}</strong></td>
                                        ${state.roles.map((role) => {
                                            const locked = role.slug === 'director' && perm.moduleKey === 'configuracion';
                                            return `
                                                <td class="text-center">
                                                    <input
                                                        type="checkbox"
                                                        class="perm-check"
                                                        data-perm-idx="${idx}"
                                                        data-perm-role="${escapeHtml(role.slug)}"
                                                        ${perm.roles?.[role.slug] ? 'checked' : ''}
                                                        ${locked ? 'disabled title="Dirección General siempre conserva acceso a Configuración"' : ''}
                                                        aria-label="${escapeHtml(perm.moduleName)} - ${escapeHtml(role.name)}"
                                                    >
                                                </td>
                                            `;
                                        }).join('')}
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </section>
            `;
            $$('.perm-check', root).forEach((chk) => {
                chk.addEventListener('change', () => {
                    const row = state.permissionsMatrix[Number(chk.dataset.permIdx)];
                    if (row) row.roles[chk.dataset.permRole] = chk.checked;
                });
            });
            $('#save-permissions-btn')?.addEventListener('click', async (e) => {
                const btn = e.currentTarget;
                btn.disabled = true;
                try {
                    const matrix = state.permissionsMatrix.map((row) => ({
                        permissionId: row.id,
                        roles: row.roles
                    }));
                    const res = await apiRequest('/dashboard/permissions', {
                        method: 'PUT',
                        body: { matrix }
                    });
                    showToast('Privilegios guardados', res.message);
                    await reloadDashboardData();
                } catch (err) {
                    showToast('Error al guardar', err.message, 'error');
                } finally {
                    btn.disabled = false;
                }
            });
            return;
        }

        if (tab === 'sistema') {
            const cfg = state.schoolSettings || {};
            root.innerHTML = `
                ${renderSectionTabs(tabs, tab)}
                <section class="overview-grid">
                    <article class="card panel-card">
                        <div class="card-head">
                            <div>
                                <h2>Parámetros de la escuela</h2>
                                <p>Reglas generales de cobranza, recibos y contacto institucional</p>
                            </div>
                        </div>
                        <form class="stack-form" id="settings-form">
                            <label>
                                Nombre de la institución
                                <input type="text" name="schoolName" value="${escapeHtml(cfg.schoolName)}" required>
                            </label>
                            <div class="form-row-2">
                                <label>
                                    Correo de contacto
                                    <input type="email" name="contactEmail" value="${escapeHtml(cfg.contactEmail)}" required>
                                </label>
                                <label>
                                    Teléfono
                                    <input type="text" name="contactPhone" value="${escapeHtml(cfg.contactPhone)}" required>
                                </label>
                            </div>
                            <div class="form-row-2">
                                <label>
                                    Regla de corte
                                    <input type="text" name="cutoffDay" value="${escapeHtml(cfg.cutoffDay)}" required>
                                </label>
                                <label>
                                    Prefijo de recibos
                                    <input type="text" name="receiptPrefix" value="${escapeHtml(cfg.receiptPrefix)}" required>
                                </label>
                            </div>
                            <label>
                                Política de recargos
                                <input type="text" name="lateFee" value="${escapeHtml(cfg.lateFee)}" required>
                            </label>
                            <div class="form-actions-end">
                                <button type="submit" class="btn-primary btn-sm">Guardar configuración</button>
                            </div>
                        </form>
                    </article>

                    <article class="card panel-card">
                        <div class="card-head">
                            <div>
                                <h2>Servicios EasyBase incluidos</h2>
                                <p>Estado de acompañamiento e implementación de tu academia</p>
                            </div>
                            ${statusBadgeHtml('Activo')}
                        </div>
                        <div class="service-status-list">
                            <div class="service-status-item">
                                <strong>Plan contratado</strong>
                                <span>${escapeHtml(cfg.plan)} · Alumnos ilimitados</span>
                            </div>
                            <div class="service-status-item">
                                <strong>Migración inicial de datos</strong>
                                <span>${escapeHtml(cfg.migrationStatus)}</span>
                            </div>
                            <div class="service-status-item">
                                <strong>Capacitación al equipo</strong>
                                <span>${escapeHtml(cfg.trainingProgress)}</span>
                            </div>
                            <div class="service-status-item">
                                <strong>Soporte directo</strong>
                                <span>${escapeHtml(cfg.contactEmail)} · Tel. ${escapeHtml(cfg.contactPhone)}</span>
                            </div>
                        </div>
                    </article>
                </section>
            `;

            $('#settings-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = $('button[type="submit"]', e.target);
                const fd = new FormData(e.target);
                btn.disabled = true;
                try {
                    const res = await apiRequest('/dashboard/settings', {
                        method: 'PUT',
                        body: {
                            schoolName: String(fd.get('schoolName') || '').trim(),
                            contactEmail: String(fd.get('contactEmail') || '').trim(),
                            contactPhone: String(fd.get('contactPhone') || '').trim(),
                            cutoffDay: String(fd.get('cutoffDay') || '').trim(),
                            receiptPrefix: String(fd.get('receiptPrefix') || '').trim(),
                            lateFee: String(fd.get('lateFee') || '').trim()
                        }
                    });
                    showToast('Configuración guardada', res.message);
                    await reloadDashboardData();
                } catch (err) {
                    showToast('Error al guardar', err.message, 'error');
                } finally {
                    btn.disabled = false;
                }
            });
            return;
        }

        // Usuarios
        root.innerHTML = `
            ${renderSectionTabs(tabs, tab)}
            <section class="card panel-card">
                <div class="toolbar">
                    <span class="chip-neutral">${state.users.length} cuentas registradas</span>
                    <button type="button" class="btn-primary btn-sm" id="add-user-btn">
                        <i data-lucide="user-plus"></i> Crear cuenta de acceso
                    </button>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Rol y privilegios</th>
                                <th>Último acceso</th>
                                <th>Estado</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${state.users.map((u) => `
                                <tr>
                                    <td>
                                        <div class="cell-person">
                                            <span class="mini-avatar">${escapeHtml(initials(u.name))}</span>
                                            <div>
                                                <strong>${escapeHtml(u.name)}</strong>
                                                <small>${escapeHtml(u.email)}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>${escapeHtml(u.roleName)}</td>
                                    <td class="num">${escapeHtml(u.lastAccess)}</td>
                                    <td>${statusBadgeHtml(u.status)}</td>
                                    <td class="text-right">
                                        <div class="row-actions">
                                            <button type="button" class="btn-icon" data-edit-user="${escapeHtml(u.id)}" title="Editar cuenta">
                                                <i data-lucide="pencil"></i>
                                            </button>
                                            ${Number(u.id) !== Number(state.authUser?.id) ? `
                                                <button type="button" class="btn-icon btn-icon-danger" data-delete-user="${escapeHtml(u.id)}" title="Eliminar cuenta">
                                                    <i data-lucide="trash-2"></i>
                                                </button>
                                            ` : ''}
                                        </div>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </section>
        `;

        $('#add-user-btn')?.addEventListener('click', () => openUserModal());
        $$('[data-edit-user]', root).forEach((btn) => {
            btn.addEventListener('click', () => openUserModal(Number(btn.dataset.editUser)));
        });
        $$('[data-delete-user]', root).forEach((btn) => {
            btn.addEventListener('click', async () => {
                const target = state.users.find((u) => Number(u.id) === Number(btn.dataset.deleteUser));
                if (!target) return;
                if (!window.confirm(`¿Eliminar la cuenta de acceso de ${target.name}?`)) return;
                try {
                    const res = await apiRequest(`/dashboard/users/${target.id}`, { method: 'DELETE' });
                    showToast('Cuenta eliminada', res.message);
                    await reloadDashboardData();
                } catch (err) {
                    showToast('No se pudo eliminar', err.message, 'error');
                }
            });
        });
    };

    const renderCurrentView = () => {
        const root = $('#dashboard-view');
        if (!root) return;

        syncTopControls();
        const meta = ROUTES[state.route] || ROUTES.inicio;

        if (!hasModule(meta.module)) {
            root.innerHTML = restrictedStateHtml(meta.module);
            bindDynamicViewEvents(root);
            refreshIcons();
            return;
        }

        if (meta.section === 'inicio') renderOverview(root);
        else if (meta.section === 'alumnos') renderAlumnosView(root, meta.tab);
        else if (meta.section === 'grupos') renderGruposView(root, meta.tab);
        else if (meta.section === 'pagos') renderPagosView(root, meta.tab);
        else if (meta.section === 'reportes') renderReportesView(root, meta.tab);
        else if (meta.section === 'configuracion') renderConfiguracionView(root, meta.tab);

        bindDynamicViewEvents(root);
        refreshIcons();
    };

    // Modals & Detail Drawer
    const openModal = (title, bodyHtml) => {
        const backdrop = $('#modal-backdrop');
        const titleEl = $('#modal-title');
        const bodyEl = $('#modal-body');
        if (!backdrop || !titleEl || !bodyEl) return;

        titleEl.textContent = title;
        bodyEl.innerHTML = bodyHtml;
        backdrop.hidden = false;
        refreshIcons();
        $('input, select, textarea, button', bodyEl)?.focus();
    };

    const closeModal = () => {
        const backdrop = $('#modal-backdrop');
        if (backdrop) backdrop.hidden = true;
    };

    const openModalityModal = (modalityId = null) => {
        const editing = modalityId ? state.modalities.find((m) => Number(m.id) === Number(modalityId)) : null;

        openModal(editing ? `Editar modalidad · ${editing.name}` : 'Nueva modalidad', `
            <form class="stack-form" id="modality-form">
                <label>
                    Nombre de la modalidad *
                    <input type="text" name="name" value="${escapeHtml(editing ? editing.name : '')}" placeholder="Ej. Híbrido Ejecutivo" required>
                </label>
                <label>
                    Descripción
                    <textarea name="description" rows="3" placeholder="Detalles de horario o formato...">${escapeHtml(editing ? editing.description : '')}</textarea>
                </label>
                <div class="form-actions-end">
                    <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn-primary">${editing ? 'Guardar cambios' : 'Agregar modalidad'}</button>
                </div>
            </form>
        `);

        $('[data-close-modal]')?.addEventListener('click', closeModal);
        $('#modality-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = $('button[type="submit"]', e.target);
            const fd = new FormData(e.target);
            const body = {
                name: String(fd.get('name')).trim(),
                description: String(fd.get('description') || '').trim()
            };
            submitBtn.disabled = true;
            try {
                if (editing) {
                    const res = await apiRequest(`/dashboard/modalities/${editing.id}`, { method: 'PUT', body });
                    showToast('Modalidad actualizada', res.message);
                } else {
                    const res = await apiRequest('/dashboard/modalities', { method: 'POST', body });
                    showToast('Modalidad agregada', res.message);
                }
                closeModal();
                await reloadDashboardData();
            } catch (err) {
                showToast('Error al guardar', err.message, 'error');
            } finally {
                submitBtn.disabled = false;
            }
        });
    };

    const openStudentDrawer = (studentId) => {
        const student = state.students.find((s) => Number(s.id) === Number(studentId));
        if (!student) return;

        const drawer = $('#detail-drawer');
        const body = $('#detail-drawer-body');
        if (!drawer || !body) return;

        const canAlumnos = hasModule('alumnos');
        const canPagos = hasModule('pagos');

        body.innerHTML = `
            <div class="drawer-student-head">
                <span class="avatar-lg">${escapeHtml(initials(student.name))}</span>
                <div>
                    <h3>${escapeHtml(student.name)}</h3>
                    <p>${escapeHtml(student.code)} · ${escapeHtml(student.stageLabel)} (${escapeHtml(student.sublevel)})</p>
                    ${statusBadgeHtml(student.paymentStatus)}
                </div>
            </div>

            <div class="drawer-section">
                <h4>Datos del alumno y modalidad</h4>
                <dl class="detail-list">
                    <div><dt>Matrícula</dt><dd>${escapeHtml(student.code)}</dd></div>
                    <div><dt>Fecha de nacimiento</dt><dd>${escapeHtml(student.birthDate || 'No registrada')}</dd></div>
                    <div><dt>Modalidad</dt><dd>${escapeHtml(student.modalityName)}</dd></div>
                    <div><dt>Calendario asignado</dt><dd>${escapeHtml(student.calendarName)}</dd></div>
                    <div><dt>Semana / Fecha inicio</dt><dd>${escapeHtml(student.startDate || student.enrolledAt)}</dd></div>
                    <div><dt>Bloque / Nivel</dt><dd>${escapeHtml(student.blockName)} · ${escapeHtml(student.sublevel)}</dd></div>
                </dl>
            </div>

            <div class="drawer-section">
                <h4>Contacto</h4>
                <dl class="detail-list">
                    <div><dt>Correo</dt><dd>${escapeHtml(student.email)}</dd></div>
                    <div><dt>Teléfono</dt><dd>${escapeHtml(student.phone)}</dd></div>
                    <div><dt>Tutor / Guardian</dt><dd>${escapeHtml(student.guardian)}</dd></div>
                </dl>
            </div>

            <div class="drawer-section">
                <h4>Desglose de cargo actual (Ciclo #${student.cycleNumber})</h4>
                <dl class="detail-list">
                    <div><dt>Inicio del periodo</dt><dd>${escapeHtml(student.periodStart || '-')}</dd></div>
                    <div><dt>Vencimiento (4 sem.)</dt><dd>${escapeHtml(student.dueDate || '-')}</dd></div>
                    <div><dt>Pago Base</dt><dd>${formatMoney(student.pagoBase)}</dd></div>
                    <div><dt>Descuento / Pago HUB</dt><dd>-${formatMoney(student.pagoHub)}</dd></div>
                    <div><dt>Material</dt><dd>${formatMoney(student.pagoMaterial)}</dd></div>
                    <div><dt>Inscripción</dt><dd>${formatMoney(student.pagoInscripcion)}</dd></div>
                    <div><dt>Ingreso neto total</dt><dd><strong>${formatMoney(student.montoTotal)}</strong></dd></div>
                    <div><dt>Folio / Método</dt><dd>${escapeHtml(student.receipt || 'Sin folio')} · ${escapeHtml(student.method)}</dd></div>
                </dl>
            </div>

            <div class="drawer-section">
                <h4>Observaciones</h4>
                <p class="drawer-note">${escapeHtml(student.notes || 'Sin observaciones registradas.')}</p>
            </div>

            <div class="drawer-actions">
                ${canAlumnos ? `
                    <button type="button" class="btn-secondary" data-edit-student-drawer="${escapeHtml(student.id)}">
                        <i data-lucide="pencil"></i> Editar
                    </button>
                ` : ''}
                ${canPagos && student.paymentStatus !== 'Pagado' ? `
                    <button type="button" class="btn-primary" data-pay-student-drawer="${escapeHtml(student.id)}">
                        <i data-lucide="credit-card"></i> Registrar pago
                    </button>
                ` : ''}
                ${canPagos && student.paymentStatus === 'Pagado' ? `
                    <button type="button" class="btn-primary" data-renew-student-drawer="${escapeHtml(student.id)}">
                        <i data-lucide="refresh-cw"></i> Renovar 4 sem.
                    </button>
                ` : ''}
            </div>
            ${canAlumnos ? `
                <button type="button" class="btn-danger-outline" data-delete-student-drawer="${escapeHtml(student.id)}">
                    <i data-lucide="trash-2"></i> Eliminar expediente del alumno
                </button>
            ` : ''}
        `;

        drawer.hidden = false;
        refreshIcons();

        $('[data-edit-student-drawer]', body)?.addEventListener('click', () => {
            closeDrawer();
            openStudentModal(student.id);
        });
        $('[data-pay-student-drawer]', body)?.addEventListener('click', () => {
            closeDrawer();
            openPaymentModal(student.id);
        });
        $('[data-renew-student-drawer]', body)?.addEventListener('click', () => {
            closeDrawer();
            openChargeModal(student.id, true);
        });
        $('[data-delete-student-drawer]', body)?.addEventListener('click', async () => {
            if (!window.confirm(`¿Eliminar definitivamente a ${student.name} y su historial de pagos?`)) return;
            try {
                const res = await apiRequest(`/dashboard/students/${student.id}`, { method: 'DELETE' });
                closeDrawer();
                showToast('Alumno eliminado', res.message);
                await reloadDashboardData();
            } catch (err) {
                showToast('Error al eliminar', err.message, 'error');
            }
        });
    };

    const closeDrawer = () => {
        const drawer = $('#detail-drawer');
        if (drawer) drawer.hidden = true;
    };

    const bindTotalCalculator = (form) => {
        const baseInput = $('[name="pagoBase"]', form);
        const hubInput = $('[name="pagoHub"]', form);
        const matInput = $('[name="pagoMaterial"]', form);
        const insInput = $('[name="pagoInscripcion"]', form);
        const totalEl = $('.calculated-total-value', form);

        const updateTotal = () => {
            const total = (Number(baseInput?.value || 0) || 0)
                + (Number(matInput?.value || 0) || 0)
                + (Number(insInput?.value || 0) || 0)
                - (Number(hubInput?.value || 0) || 0);
            if (totalEl) totalEl.textContent = formatMoney(total);
        };

        [baseInput, hubInput, matInput, insInput].forEach((input) => {
            input?.addEventListener('input', updateTotal);
        });
        updateTotal();
    };

    const bindCalendarPreview = (form) => {
        const startInput = $('[name="startDate"]', form);
        const calSelect = $('[name="calendarNumber"]', form);
        const previewEl = $('#calendar-preview-box', form);

        const refreshPreview = async () => {
            if (!startInput?.value || !previewEl) return;
            const calVal = calSelect?.value || '';
            try {
                const preview = await apiRequest(`/dashboard/calendar-preview?startDate=${encodeURIComponent(startInput.value)}&calendarNumber=${encodeURIComponent(calVal)}`);
                const notes = [];
                if (preview.skipped_vacation) notes.push('se recorrió por periodo vacacional');
                if (preview.adjusted_for_official_holiday) notes.push('vencimiento ajustado por día oficial');
                previewEl.innerHTML = `
                    <strong>${escapeHtml(preview.calendar_name)}</strong> · Inicio: <strong>${escapeHtml(preview.period_start)}</strong> · Próximo cobro (4 sem.): <strong>${escapeHtml(preview.due_date)}</strong>
                    ${notes.length ? `<small>(${escapeHtml(notes.join(', '))})</small>` : ''}
                `;
            } catch {
                previewEl.textContent = 'Selecciona una fecha válida para calcular el ciclo de 4 semanas.';
            }
        };

        startInput?.addEventListener('change', refreshPreview);
        calSelect?.addEventListener('change', refreshPreview);
        refreshPreview();
    };

    const openStudentModal = (studentId = null) => {
        const editing = studentId ? state.students.find((s) => Number(s.id) === Number(studentId)) : null;
        const sublevels = getAllSublevels();
        const defaultStart = editing ? (editing.startDate || editing.enrolledAt) : new Date().toISOString().slice(0, 10);

        openModal(editing ? `Editar alumno · ${editing.name}` : 'Registrar nuevo alumno', `
            <form class="stack-form" id="student-form">
                <div class="form-row-2">
                    <label>
                        Matrícula (captura manual) *
                        <input type="text" name="studentCode" value="${escapeHtml(editing ? editing.code : '')}" placeholder="Ej. ALU-205" required>
                    </label>
                    <label>
                        Nombre completo *
                        <input type="text" name="name" value="${escapeHtml(editing ? editing.name : '')}" placeholder="Ej. Carla Jiménez" required>
                    </label>
                </div>

                <div class="form-row-2">
                    <label>
                        Fecha de nacimiento
                        <input type="date" name="birthDate" value="${escapeHtml(editing ? (editing.birthDate || '') : '')}">
                    </label>
                    <label>
                        Tutor / Guardian
                        <input type="text" name="guardian" value="${escapeHtml(editing ? editing.guardian : '')}" placeholder="Nombre del tutor o N/A (Adulto)">
                    </label>
                </div>

                <div class="form-row-2">
                    <label>
                        Correo electrónico *
                        <input type="email" name="email" value="${escapeHtml(editing ? editing.email : '')}" placeholder="alumno@correo.mx" required>
                    </label>
                    <label>
                        Teléfono *
                        <input type="tel" name="phone" value="${escapeHtml(editing ? editing.phone : '')}" placeholder="55 1234 5678" required>
                    </label>
                </div>

                <div class="form-row-2">
                    <label>
                        Nivel actual *
                        <select name="sublevel" required>
                            ${sublevels.map((sub) => `<option value="${escapeHtml(sub.code)}" ${(editing ? editing.sublevel : 'B4') === sub.code ? 'selected' : ''}>${escapeHtml(sub.code)} · ${escapeHtml(sub.stageName)}</option>`).join('')}
                        </select>
                    </label>
                    <label>
                        Modalidad (elige o escribe una nueva) *
                        <input
                            type="text"
                            name="modalityName"
                            list="modalities-datalist"
                            value="${escapeHtml(editing ? (editing.modalityName !== 'Sin modalidad' ? editing.modalityName : '') : '')}"
                            placeholder="Ej. Presencial, En línea, Sabatino..."
                            autocomplete="off"
                            required
                        >
                        <datalist id="modalities-datalist">
                            ${state.modalities.map((m) => `<option value="${escapeHtml(m.name)}"></option>`).join('')}
                        </datalist>
                    </label>
                </div>

                <div class="form-row-2">
                    <label>
                        Fecha / semana de ingreso *
                        <input type="date" name="startDate" value="${escapeHtml(defaultStart)}" required>
                    </label>
                    <label>
                        Calendario de cobro (4 semanas)
                        <select name="calendarNumber">
                            <option value="">Detectar automático según semana</option>
                            ${state.calendars.map((c) => `<option value="${escapeHtml(c.number)}" ${editing && Number(editing.calendarNumber) === Number(c.number) ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}
                        </select>
                    </label>
                </div>

                <div class="calendar-preview-box" id="calendar-preview-box">Calculando fechas del ciclo...</div>

                <div class="charges-fieldset">
                    <p class="fieldset-title">Conceptos de cobro (captura manual por alumno)</p>
                    <div class="form-row-2">
                        <label>
                            Pago Base (MXN) *
                            <input type="number" name="pagoBase" step="0.01" min="0.01" value="${editing ? escapeHtml(editing.pagoBase) : ''}" placeholder="Ej. 1350" required>
                        </label>
                        <label>
                            Pago HUB (descuento, MXN) *
                            <input type="number" name="pagoHub" step="0.01" min="0" value="${editing ? escapeHtml(editing.pagoHub) : ''}" placeholder="Ej. 200" required>
                        </label>
                    </div>
                    <div class="form-row-2">
                        <label>
                            Pago Material (opcional)
                            <input type="number" name="pagoMaterial" step="0.01" min="0" value="${editing ? escapeHtml(editing.pagoMaterial) : '0'}" placeholder="0">
                        </label>
                        <label>
                            Pago Inscripción (opcional)
                            <input type="number" name="pagoInscripcion" step="0.01" min="0" value="${editing ? escapeHtml(editing.pagoInscripcion) : '0'}" placeholder="0">
                        </label>
                    </div>
                    <div class="total-bar">
                        <span>Ingreso neto calculado (Base + Mat. + Insc. - HUB)</span>
                        <strong class="calculated-total-value">$0 MXN</strong>
                    </div>
                </div>

                <div class="form-row-2">
                    <label>
                        Estado del cargo *
                        <select name="paymentStatus" required>
                            ${['Pendiente', 'Pagado', 'Vencido'].map((st) => `<option value="${st}" ${(editing ? editing.paymentStatus : 'Pendiente') === st ? 'selected' : ''}>${st}</option>`).join('')}
                        </select>
                    </label>
                    <label>
                        Método (si está Pagado)
                        <select name="paymentMethod">
                            <option value="Transferencia" ${editing && editing.method === 'Transferencia' ? 'selected' : ''}>Transferencia</option>
                            <option value="Tarjeta" ${editing && editing.method === 'Tarjeta' ? 'selected' : ''}>Tarjeta</option>
                            <option value="Efectivo" ${editing && editing.method === 'Efectivo' ? 'selected' : ''}>Efectivo</option>
                        </select>
                    </label>
                </div>

                <label>
                    Observaciones
                    <textarea name="notes" rows="2" placeholder="Observaciones del expediente o colocación...">${escapeHtml(editing ? editing.notes : '')}</textarea>
                </label>

                <div class="form-actions-end">
                    <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn-primary">${editing ? 'Guardar cambios' : 'Registrar alumno'}</button>
                </div>
            </form>
        `);

        const form = $('#student-form');
        bindTotalCalculator(form);
        bindCalendarPreview(form);

        $('[data-close-modal]')?.addEventListener('click', closeModal);
        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = $('button[type="submit"]', form);
            const fd = new FormData(form);
            const body = {
                studentCode: String(fd.get('studentCode')).trim(),
                name: String(fd.get('name')).trim(),
                birthDate: String(fd.get('birthDate') || '') || null,
                email: String(fd.get('email')).trim(),
                phone: String(fd.get('phone')).trim(),
                guardian: String(fd.get('guardian') || '').trim(),
                sublevel: String(fd.get('sublevel')),
                modalityName: String(fd.get('modalityName') || '').trim(),
                startDate: String(fd.get('startDate')),
                calendarNumber: fd.get('calendarNumber') ? Number(fd.get('calendarNumber')) : null,
                pagoBase: Number(fd.get('pagoBase')),
                pagoHub: Number(fd.get('pagoHub')),
                pagoMaterial: Number(fd.get('pagoMaterial') || 0),
                pagoInscripcion: Number(fd.get('pagoInscripcion') || 0),
                paymentStatus: String(fd.get('paymentStatus')),
                paymentMethod: String(fd.get('paymentMethod') || 'Transferencia'),
                notes: String(fd.get('notes') || '').trim()
            };

            submitBtn.disabled = true;
            try {
                if (editing) {
                    const res = await apiRequest(`/dashboard/students/${editing.id}`, { method: 'PUT', body });
                    showToast('Alumno actualizado', res.message);
                } else {
                    const res = await apiRequest('/dashboard/students', { method: 'POST', body });
                    showToast('Alumno registrado', res.message);
                }
                closeModal();
                await reloadDashboardData();
            } catch (err) {
                showToast('Error al guardar alumno', err.message, 'error');
            } finally {
                submitBtn.disabled = false;
            }
        });
    };

    const openChargeModal = async (studentId, isRenewal = false) => {
        const student = state.students.find((s) => Number(s.id) === Number(studentId));
        if (!student) return;

        let defaultStart = student.periodStart || student.startDate;
        let defaultDue = student.dueDate;

        if (isRenewal) {
            try {
                const nextCycle = Number(student.cycleNumber || 1) + 1;
                const preview = await apiRequest(`/dashboard/calendar-preview?startDate=${encodeURIComponent(student.startDate)}&calendarNumber=${encodeURIComponent(student.calendarNumber)}&cycleNumber=${nextCycle}`);
                defaultStart = preview.period_start;
                defaultDue = preview.due_date;
            } catch {
                // fallback
            }
        }

        openModal(
            isRenewal ? `Renovación 4 semanas · ${student.name}` : `Editar cargo actual · ${student.name}`,
            `
                <form class="stack-form" id="charge-form">
                    <div class="summary-box">
                        <span>Alumno: <strong>${escapeHtml(student.name)}</strong> (${escapeHtml(student.code)})</span>
                        <span>Calendario asignado: <strong>${escapeHtml(student.calendarName)}</strong>${isRenewal ? ' · Material e Inscripción inician en $0' : ''}</span>
                    </div>

                    <div class="form-row-2">
                        <label>
                            Inicio del periodo *
                            <input type="date" name="periodStart" value="${escapeHtml(defaultStart || '')}" required>
                        </label>
                        <label>
                            Fecha de vencimiento *
                            <input type="date" name="dueDate" value="${escapeHtml(defaultDue || '')}" required>
                        </label>
                    </div>

                    <div class="charges-fieldset">
                        <p class="fieldset-title">Desglose de conceptos (manual)</p>
                        <div class="form-row-2">
                            <label>
                                Pago Base (MXN) *
                                <input type="number" name="pagoBase" step="0.01" min="0.01" value="${escapeHtml(student.pagoBase)}" required>
                            </label>
                            <label>
                                Pago HUB (descuento, MXN) *
                                <input type="number" name="pagoHub" step="0.01" min="0" value="${escapeHtml(student.pagoHub)}" required>
                            </label>
                        </div>
                        <div class="form-row-2">
                            <label>
                                Pago Material (0 en renovaciones)
                                <input type="number" name="pagoMaterial" step="0.01" min="0" value="${isRenewal ? '0' : escapeHtml(student.pagoMaterial)}">
                            </label>
                            <label>
                                Pago Inscripción (0 en renovaciones)
                                <input type="number" name="pagoInscripcion" step="0.01" min="0" value="${isRenewal ? '0' : escapeHtml(student.pagoInscripcion)}">
                            </label>
                        </div>
                        <div class="total-bar">
                            <span>Ingreso neto calculado (Base + Mat. + Insc. - HUB)</span>
                            <strong class="calculated-total-value">$0 MXN</strong>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <label>
                            Estado *
                            <select name="status" required>
                                ${['Pendiente', 'Pagado', 'Vencido'].map((st) => `<option value="${st}" ${(isRenewal ? 'Pendiente' : student.paymentStatus) === st ? 'selected' : ''}>${st}</option>`).join('')}
                            </select>
                        </label>
                        <label>
                            Observaciones del cargo
                            <input type="text" name="notes" value="${isRenewal ? '' : escapeHtml(student.chargeNotes || '')}" placeholder="Nota opcional">
                        </label>
                    </div>

                    <div class="form-actions-end">
                        <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                        <button type="submit" class="btn-primary">${isRenewal ? 'Generar renovación' : 'Guardar cambios'}</button>
                    </div>
                </form>
            `
        );

        const form = $('#charge-form');
        bindTotalCalculator(form);
        $('[data-close-modal]')?.addEventListener('click', closeModal);

        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = $('button[type="submit"]', form);
            const fd = new FormData(form);
            const body = {
                isRenewal,
                periodStart: String(fd.get('periodStart')),
                dueDate: String(fd.get('dueDate')),
                pagoBase: Number(fd.get('pagoBase')),
                pagoHub: Number(fd.get('pagoHub')),
                pagoMaterial: Number(fd.get('pagoMaterial') || 0),
                pagoInscripcion: Number(fd.get('pagoInscripcion') || 0),
                status: String(fd.get('status')),
                notes: String(fd.get('notes') || '').trim()
            };

            submitBtn.disabled = true;
            try {
                if (isRenewal || !student.paymentId) {
                    const res = await apiRequest(`/dashboard/students/${student.id}/charges`, { method: 'POST', body });
                    showToast('Cargo generado', res.message);
                } else {
                    const res = await apiRequest(`/dashboard/charges/${student.paymentId}`, { method: 'PUT', body });
                    showToast('Cargo actualizado', res.message);
                }
                closeModal();
                await reloadDashboardData();
            } catch (err) {
                showToast('Error al guardar cargo', err.message, 'error');
            } finally {
                submitBtn.disabled = false;
            }
        });
    };

    const openUserModal = (userId = null) => {
        const editing = userId ? state.users.find((u) => Number(u.id) === Number(userId)) : null;

        openModal(editing ? `Editar cuenta · ${editing.name}` : 'Crear cuenta de acceso', `
            <form class="stack-form" id="user-form">
                <div class="form-row-2">
                    <label>
                        Nombre completo
                        <input type="text" name="name" value="${escapeHtml(editing ? editing.name : '')}" placeholder="Ej. Sofía Hernández" required>
                    </label>
                    <label>
                        Correo de acceso
                        <input type="email" name="email" value="${escapeHtml(editing ? editing.email : '')}" placeholder="usuario@easybase.edu" required>
                    </label>
                </div>
                <div class="form-row-2">
                    <label>
                        Rol / Privilegios
                        <select name="roleId" required>
                            ${state.roles.map((r) => `<option value="${escapeHtml(r.id)}" ${editing && Number(editing.roleId) === Number(r.id) ? 'selected' : ''}>${escapeHtml(r.name)}</option>`).join('')}
                        </select>
                    </label>
                    <label>
                        Estado de la cuenta
                        <select name="status" required>
                            <option value="Activo" ${!editing || editing.status === 'Activo' ? 'selected' : ''}>Activo</option>
                            <option value="Inactivo" ${editing && editing.status === 'Inactivo' ? 'selected' : ''}>Inactivo</option>
                        </select>
                    </label>
                </div>
                <label>
                    ${editing ? 'Nueva contraseña (dejar en blanco para conservar la actual)' : 'Contraseña de acceso (mínimo 8 caracteres)'}
                    <input type="password" name="password" minlength="8" placeholder="${editing ? 'Opcional al editar' : 'Mínimo 8 caracteres'}" ${editing ? '' : 'required'}>
                </label>
                <div class="form-actions-end">
                    <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn-primary">${editing ? 'Guardar cambios' : 'Crear cuenta'}</button>
                </div>
            </form>
        `);

        $('[data-close-modal]')?.addEventListener('click', closeModal);
        $('#user-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = $('button[type="submit"]', e.target);
            const fd = new FormData(e.target);
            const password = String(fd.get('password') || '').trim();
            const body = {
                name: String(fd.get('name')).trim(),
                email: String(fd.get('email')).trim(),
                roleId: Number(fd.get('roleId')),
                status: String(fd.get('status')),
                ...(password ? { password } : {})
            };

            submitBtn.disabled = true;
            try {
                if (editing) {
                    const res = await apiRequest(`/dashboard/users/${editing.id}`, { method: 'PUT', body });
                    showToast('Cuenta actualizada', res.message);
                } else {
                    const res = await apiRequest('/dashboard/users', { method: 'POST', body });
                    showToast('Cuenta creada', res.message);
                }
                closeModal();
                await reloadDashboardData();
            } catch (err) {
                showToast('Error al guardar cuenta', err.message, 'error');
            } finally {
                submitBtn.disabled = false;
            }
        });
    };

    const openPaymentModal = (studentId) => {
        const student = state.students.find((s) => Number(s.id) === Number(studentId));
        if (!student) return;

        openModal(`Liquidar pago · ${student.name}`, `
            <form class="stack-form" id="payment-form">
                <div class="summary-box">
                    <span>Alumno: <strong>${escapeHtml(student.name)}</strong> (${escapeHtml(student.code)}) · ${escapeHtml(student.calendarName)}</span>
                    <span>Base ${formatMoney(student.pagoBase)} - HUB ${formatMoney(student.pagoHub)} + Mat. ${formatMoney(student.pagoMaterial)} + Insc. ${formatMoney(student.pagoInscripcion)}</span>
                    <span>Ingreso neto a liquidar (pago único): <strong>${formatMoney(student.montoTotal)}</strong></span>
                </div>
                <div class="form-row-2">
                    <label>
                        Método de pago
                        <select name="method" required>
                            <option value="Transferencia">Transferencia SPEI</option>
                            <option value="Tarjeta">Tarjeta débito / crédito</option>
                            <option value="Efectivo">Efectivo en recepción</option>
                        </select>
                    </label>
                    <label>
                        Fecha de cobro
                        <input type="date" name="paymentDate" value="${new Date().toISOString().slice(0, 10)}" required>
                    </label>
                </div>
                <label>
                    Observaciones del pago
                    <input type="text" name="notes" placeholder="Referencia o comprobante (opcional)">
                </label>
                <div class="form-actions-end">
                    <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn-primary">Confirmar pago total y emitir folio</button>
                </div>
            </form>
        `);

        $('[data-close-modal]')?.addEventListener('click', closeModal);
        $('#payment-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = $('button[type="submit"]', e.target);
            const fd = new FormData(e.target);

            submitBtn.disabled = true;
            try {
                const res = await apiRequest(`/dashboard/students/${student.id}/pay`, {
                    method: 'POST',
                    body: {
                        paymentId: student.paymentId,
                        method: String(fd.get('method')),
                        paymentDate: String(fd.get('paymentDate')),
                        notes: String(fd.get('notes') || '').trim()
                    }
                });
                closeModal();
                showToast('Pago liquidado', res.message);
                await reloadDashboardData();
            } catch (err) {
                showToast('Error al registrar pago', err.message, 'error');
            } finally {
                submitBtn.disabled = false;
            }
        });
    };

    const openReceiptModal = (studentId) => {
        const student = state.students.find((s) => Number(s.id) === Number(studentId));
        if (!student) return;
        const cfg = state.schoolSettings || {};

        openModal(`Comprobante ${student.receipt || 'Colegiatura'}`, `
            <div class="receipt-box">
                <div class="receipt-top">
                    <div>
                        <strong>${escapeHtml(cfg.schoolName || 'EasyBase English Academy')}</strong>
                        <small>${escapeHtml(cfg.contactEmail || '')} · Tel. ${escapeHtml(cfg.contactPhone || '')}</small>
                    </div>
                    <span class="status-pill badge-success">Pagado</span>
                </div>
                <dl class="detail-list">
                    <div><dt>Folio</dt><dd>${escapeHtml(student.receipt || 'Sin folio')}</dd></div>
                    <div><dt>Matrícula / Alumno</dt><dd>${escapeHtml(student.code)} · ${escapeHtml(student.name)}</dd></div>
                    <div><dt>Modalidad / Nivel</dt><dd>${escapeHtml(student.modalityName)} · ${escapeHtml(student.sublevel)}</dd></div>
                    <div><dt>Calendario / Ciclo</dt><dd>${escapeHtml(student.calendarName)} (Ciclo #${student.cycleNumber})</dd></div>
                    <div><dt>Vigencia</dt><dd>${escapeHtml(student.periodStart || '-')} al ${escapeHtml(student.dueDate || '-')}</dd></div>
                    <div><dt>Pago Base</dt><dd>${formatMoney(student.pagoBase)}</dd></div>
                    <div><dt>Descuento / Pago HUB</dt><dd>-${formatMoney(student.pagoHub)}</dd></div>
                    <div><dt>Material</dt><dd>${formatMoney(student.pagoMaterial)}</dd></div>
                    <div><dt>Inscripción</dt><dd>${formatMoney(student.pagoInscripcion)}</dd></div>
                    <div><dt>Método y fecha</dt><dd>${escapeHtml(student.method)} · ${escapeHtml(student.paymentDate || '-')}</dd></div>
                    <div><dt>Ingreso neto total</dt><dd><strong>${formatMoney(student.montoTotal)}</strong></dd></div>
                </dl>
                <div class="form-actions-end">
                    <button type="button" class="btn-secondary" data-close-modal>Cerrar</button>
                    <button type="button" class="btn-primary" id="print-receipt-btn">
                        <i data-lucide="printer"></i> Imprimir comprobante
                    </button>
                </div>
            </div>
        `);
        $('[data-close-modal]')?.addEventListener('click', closeModal);
        $('#print-receipt-btn')?.addEventListener('click', () => {
            window.print();
        });
    };

    const exportCsv = (type) => {
        window.location.href = `/dashboard/export/${encodeURIComponent(type)}?period=${encodeURIComponent(state.period)}`;
        showToast('Exportación iniciada', `Descargando reporte CSV de ${type}.`);
    };

    const bindDynamicViewEvents = (root) => {
        $$('[data-route-tab]', root).forEach((btn) => {
            btn.addEventListener('click', () => setRoute(btn.dataset.routeTab));
        });
        $$('[data-navigate]', root).forEach((btn) => {
            btn.addEventListener('click', () => setRoute(btn.dataset.navigate));
        });
        $$('[data-view-student]', root).forEach((btn) => {
            btn.addEventListener('click', () => openStudentDrawer(btn.dataset.viewStudent));
        });
        $$('[data-edit-student]', root).forEach((btn) => {
            btn.addEventListener('click', () => openStudentModal(btn.dataset.editStudent));
        });
        $$('[data-pay-student]', root).forEach((btn) => {
            btn.addEventListener('click', () => openPaymentModal(btn.dataset.payStudent));
        });
        $$('[data-receipt-student]', root).forEach((btn) => {
            btn.addEventListener('click', () => openReceiptModal(btn.dataset.receiptStudent));
        });
        $$('[data-open-student-modal]', root).forEach((btn) => {
            btn.addEventListener('click', () => openStudentModal());
        });
        $$('[data-export-csv]', root).forEach((btn) => {
            btn.addEventListener('click', () => exportCsv(btn.dataset.exportCsv));
        });
        $$('[data-clear-filters]', root).forEach((btn) => {
            btn.addEventListener('click', () => {
                state.search = '';
                state.levelFilter = 'ALL';
                state.paymentFilter = 'ALL';
                state.calendarFilter = 'ALL';
                const searchInput = $('#dashboard-search');
                if (searchInput) searchInput.value = '';
                syncTopControls();
                renderCurrentView();
            });
        });
    };

    const init = () => {
        $$('[data-menu-open]').forEach((btn) => btn.addEventListener('click', () => setMenuOpen(true)));
        $$('[data-menu-close]').forEach((btn) => btn.addEventListener('click', () => setMenuOpen(false)));
        $$('[data-menu-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => setMenuOpen(!document.body.classList.contains('is-menu-open')));
        });
        $('#drawer-backdrop')?.addEventListener('click', () => setMenuOpen(false));

        if (window.innerWidth <= 1024) {
            setMenuOpen(false);
        }

        $$('[data-route]').forEach((link) => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                closeAllMenus();
                setRoute(link.dataset.route);
            });
        });

        const flyout = $('#rail-flyout');
        $$('.nav-group').forEach((group) => {
            const summary = $('summary', group);
            if (!summary) return;

            summary.addEventListener('click', (e) => {
                if (!document.body.classList.contains('is-menu-open') && window.innerWidth > 1024) {
                    e.preventDefault();
                    const defaultRoute = group.dataset.defaultRoute;
                    if (defaultRoute) {
                        setRoute(defaultRoute);
                    }
                }
            });

            group.addEventListener('mouseenter', () => showRailFlyoutForGroup(group));
            group.addEventListener('mouseleave', scheduleHideRailFlyout);
            summary.addEventListener('focus', () => showRailFlyoutForGroup(group));
        });

        flyout?.addEventListener('mouseenter', () => clearTimeout(flyoutCloseTimer));
        flyout?.addEventListener('mouseleave', scheduleHideRailFlyout);

        const searchInput = $('#dashboard-search');
        const searchForm = $('.dashboard-search');
        searchForm?.addEventListener('submit', (e) => e.preventDefault());
        searchInput?.addEventListener('input', (e) => {
            state.search = e.target.value;
            renderCurrentView();
        });

        const periodBtn = $('#period-filter-btn');
        const periodMenu = $('#period-menu');
        const levelBtn = $('#level-filter-btn');
        const levelMenu = $('#level-menu');
        const notifBtn = $('#notifications-btn');
        const notifPop = $('#notifications-popover');
        const userBtn = $('#user-menu-btn');
        const userMenu = $('#user-menu');

        const closeAllMenus = () => {
            [periodMenu, levelMenu, notifPop, userMenu].forEach((m) => {
                if (m) m.hidden = true;
            });
            [periodBtn, levelBtn, notifBtn, userBtn].forEach((b) => {
                if (b) b.setAttribute('aria-expanded', 'false');
            });
        };

        const toggleMenu = (btn, menu) => {
            if (!btn || !menu) return;
            const willOpen = menu.hidden;
            closeAllMenus();
            menu.hidden = !willOpen;
            btn.setAttribute('aria-expanded', String(willOpen));
        };

        periodBtn?.addEventListener('click', (e) => { e.stopPropagation(); toggleMenu(periodBtn, periodMenu); });
        levelBtn?.addEventListener('click', (e) => { e.stopPropagation(); toggleMenu(levelBtn, levelMenu); });
        notifBtn?.addEventListener('click', (e) => { e.stopPropagation(); toggleMenu(notifBtn, notifPop); });
        userBtn?.addEventListener('click', (e) => { e.stopPropagation(); toggleMenu(userBtn, userMenu); });

        $$('[data-period-option]').forEach((opt) => {
            opt.addEventListener('click', async () => {
                const chosen = opt.dataset.periodOption;
                closeAllMenus();
                try {
                    await reloadDashboardData(chosen);
                } catch (err) {
                    showToast('Error al cambiar periodo', err.message, 'error');
                }
            });
        });

        $$('[data-level-option]').forEach((opt) => {
            opt.addEventListener('click', () => {
                state.levelFilter = opt.dataset.levelOption;
                closeAllMenus();
                syncTopControls();
                renderCurrentView();
            });
        });

        $('#mark-all-read-btn')?.addEventListener('click', async () => {
            try {
                await apiRequest('/dashboard/notifications/read-all', { method: 'POST' });
                state.notifications.forEach((n) => { n.read = true; });
                renderNotifications();
            } catch (err) {
                showToast('Error', err.message, 'error');
            }
        });

        $('#new-student-hero-btn')?.addEventListener('click', () => openStudentModal());

        $('#modal-close-btn')?.addEventListener('click', closeModal);
        $('#modal-backdrop')?.addEventListener('click', (e) => {
            if (e.target.id === 'modal-backdrop') closeModal();
        });
        $('#detail-drawer-close')?.addEventListener('click', closeDrawer);
        $('#detail-drawer')?.addEventListener('click', (e) => {
            if (e.target.id === 'detail-drawer') closeDrawer();
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('.dropdown-wrap')) {
                closeAllMenus();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeAllMenus();
                closeModal();
                closeDrawer();
                hideRailFlyout();
                if (window.innerWidth <= 1024) {
                    setMenuOpen(false);
                }
            }
        });

        window.addEventListener('hashchange', () => {
            const hashRoute = window.location.hash.replace(/^#/, '');
            if (hashRoute && ROUTES[hashRoute] && hashRoute !== state.route) {
                setRoute(hashRoute, false);
            }
        });

        const initialHash = window.location.hash.replace(/^#/, '');
        if (initialHash && ROUTES[initialHash]) {
            state.route = initialHash;
        }
        renderNotifications();
        updateSidebarState();
        renderCurrentView();
    };

    document.addEventListener('DOMContentLoaded', init);
})();
