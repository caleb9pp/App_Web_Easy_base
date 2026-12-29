<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard | EasyBase</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800|libre-baskerville:400,700" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
@php
    $authUser = $initialPayload['authUser'];
    $allowedModules = $authUser['allowedModules'] ?? [];
    $initials = collect(preg_split('/\s+/', trim($authUser['name'] ?? 'EB')))
        ->filter()
        ->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
        ->implode('');
@endphp
<body class="dashboard-body is-menu-open">
    <div class="drawer-backdrop" id="drawer-backdrop" aria-hidden="true"></div>

    <aside class="menu-drawer" id="dashboard-menu" aria-label="Men&uacute; principal">
        <div class="drawer-header">
            <button class="brand dashboard-brand logo-toggle" type="button" data-menu-open aria-controls="dashboard-menu" aria-expanded="true" title="Expandir men&uacute;">
                <img src="{{ asset('img/logoicono.png') }}" alt="EasyBase">
                <span>EasyBase</span>
            </button>
            <button class="rail-toggle" type="button" data-menu-close aria-controls="dashboard-menu" aria-expanded="true" title="Colapsar men&uacute;">
                <i data-lucide="panel-left-close" aria-hidden="true"></i>
                <span class="sr-only">Cerrar men&uacute;</span>
            </button>
        </div>

        <nav class="dashboard-nav" aria-label="Secciones del panel">
            <p class="nav-label">Principal</p>
            <a class="is-active" href="#inicio" data-route="inicio" data-label="Inicio" title="Inicio">
                <span class="nav-icon" aria-hidden="true"><i data-lucide="layout-dashboard"></i></span>
                <span class="nav-text">Inicio</span>
            </a>

            @if (in_array('alumnos', $allowedModules, true))
            <details class="nav-group" data-section="alumnos" data-module="alumnos" data-default-route="alumnos/registro" data-label="Alumnos" open>
                <summary title="Alumnos">
                    <span class="nav-icon" aria-hidden="true"><i data-lucide="users"></i></span>
                    <span class="nav-text">Alumnos</span>
                    <i class="nav-chevron" data-lucide="chevron-down" aria-hidden="true"></i>
                </summary>
                <div class="submenu">
                    <a href="#alumnos/registro" data-route="alumnos/registro">Registro de alumnos</a>
                    <a href="#alumnos/expedientes" data-route="alumnos/expedientes">Expedientes</a>
                </div>
            </details>
            @endif

            @if (in_array('niveles', $allowedModules, true))
            <details class="nav-group" data-section="grupos" data-module="niveles" data-default-route="grupos/niveles" data-label="Grupos">
                <summary title="Grupos">
                    <span class="nav-icon" aria-hidden="true"><i data-lucide="layers"></i></span>
                    <span class="nav-text">Grupos</span>
                    <i class="nav-chevron" data-lucide="chevron-down" aria-hidden="true"></i>
                </summary>
                <div class="submenu">
                    <a href="#grupos/niveles" data-route="grupos/niveles">Niveles</a>
                    <a href="#grupos/modalidades" data-route="grupos/modalidades">Modalidades</a>
                </div>
            </details>
            @endif

            @if (in_array('pagos', $allowedModules, true))
            <details class="nav-group" data-section="pagos" data-module="pagos" data-default-route="pagos/colegiaturas" data-label="Pagos">
                <summary title="Pagos">
                    <span class="nav-icon" aria-hidden="true"><i data-lucide="credit-card"></i></span>
                    <span class="nav-text">Pagos</span>
                    <i class="nav-chevron" data-lucide="chevron-down" aria-hidden="true"></i>
                </summary>
                <div class="submenu">
                    <a href="#pagos/colegiaturas" data-route="pagos/colegiaturas">Colegiaturas</a>
                    <a href="#pagos/adeudos" data-route="pagos/adeudos">Adeudos</a>
                    <a href="#pagos/recibos" data-route="pagos/recibos">Recibos</a>
                    <a href="#pagos/calendario" data-route="pagos/calendario">Calendario 4 sem.</a>
                </div>
            </details>
            @endif

            @if (in_array('reportes', $allowedModules, true))
            <details class="nav-group" data-section="reportes" data-module="reportes" data-default-route="reportes/financieros" data-label="Reportes">
                <summary title="Reportes">
                    <span class="nav-icon" aria-hidden="true"><i data-lucide="chart-no-axes-combined"></i></span>
                    <span class="nav-text">Reportes</span>
                    <i class="nav-chevron" data-lucide="chevron-down" aria-hidden="true"></i>
                </summary>
                <div class="submenu">
                    <a href="#reportes/financieros" data-route="reportes/financieros">Financieros</a>
                    <a href="#reportes/exportaciones" data-route="reportes/exportaciones">Exportaciones</a>
                </div>
            </details>
            @endif

            @if (in_array('configuracion', $allowedModules, true))
            <p class="nav-label">Gesti&oacute;n</p>
            <details class="nav-group" data-section="configuracion" data-module="configuracion" data-default-route="configuracion/usuarios" data-label="Configuraci&oacute;n">
                <summary title="Configuraci&oacute;n">
                    <span class="nav-icon" aria-hidden="true"><i data-lucide="settings"></i></span>
                    <span class="nav-text">Configuraci&oacute;n</span>
                    <i class="nav-chevron" data-lucide="chevron-down" aria-hidden="true"></i>
                </summary>
                <div class="submenu">
                    <a href="#configuracion/usuarios" data-route="configuracion/usuarios">Usuarios</a>
                    <a href="#configuracion/permisos" data-route="configuracion/permisos">Permisos</a>
                    <a href="#configuracion/sistema" data-route="configuracion/sistema">Sistema y servicios</a>
                </div>
            </details>
            @endif
        </nav>

        <div class="drawer-footer">
            <p>Periodo activo</p>
            <strong><i data-lucide="calendar-check" aria-hidden="true"></i><span id="drawer-period">{{ $initialPayload['activePeriod']['label'] }}</span></strong>
        </div>
    </aside>

    <!-- Submenú flotante cuando el menú lateral está comprimido -->
    <div class="rail-flyout" id="rail-flyout" hidden role="menu" aria-label="Subsecciones"></div>

    <main class="dashboard-shell">
        <header class="dashboard-topbar">
            <div class="topbar-left">
                <button class="icon-button menu-toggle-btn" type="button" data-menu-toggle aria-controls="dashboard-menu" aria-expanded="true" aria-label="Alternar men&uacute;" title="Mostrar u ocultar men&uacute;">
                    <i data-lucide="menu" aria-hidden="true"></i>
                </button>

                <form class="dashboard-search" role="search">
                    <label class="sr-only" for="dashboard-search">Buscar por matr&iacute;cula, alumno, modalidad o folio</label>
                    <i data-lucide="search" aria-hidden="true"></i>
                    <input id="dashboard-search" type="search" placeholder="Buscar matr&iacute;cula, alumno, modalidad o folio...">
                </form>
            </div>

            <div class="topbar-actions">
                <div class="dropdown-wrap">
                    <button class="icon-button" type="button" id="notifications-btn" aria-label="Notificaciones" aria-expanded="false" aria-haspopup="true">
                        <i data-lucide="bell" aria-hidden="true"></i>
                        <span class="notif-badge" id="notifications-badge">0</span>
                    </button>
                    <div class="dropdown-menu popover-notifications" id="notifications-popover" hidden>
                        <div class="popover-head">
                            <strong>Notificaciones</strong>
                            <button type="button" class="btn-link" id="mark-all-read-btn">Marcar le&iacute;das</button>
                        </div>
                        <div class="notifications-list" id="notifications-list"></div>
                    </div>
                </div>

                <div class="dropdown-wrap">
                    <button class="user-chip" type="button" id="user-menu-btn" aria-expanded="false" aria-haspopup="true">
                        <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                        <span class="user-meta">
                            <strong>{{ $authUser['name'] }}</strong>
                            <small>{{ $authUser['roleName'] }}</small>
                        </span>
                        <i data-lucide="chevron-down" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-right" id="user-menu" hidden>
                        @if (in_array('configuracion', $allowedModules, true))
                        <a href="#configuracion/sistema" class="dropdown-item" data-route="configuracion/sistema">
                            <i data-lucide="settings-2" aria-hidden="true"></i> Sistema y servicios
                        </a>
                        @endif
                        <a href="{{ route('home') }}" class="dropdown-item">
                            <i data-lucide="globe" aria-hidden="true"></i> Ir al sitio p&uacute;blico
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item item-danger">
                                <i data-lucide="log-out" aria-hidden="true"></i> Cerrar sesi&oacute;n
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <section class="dashboard-hero" aria-labelledby="view-title">
            <div>
                <p class="section-kicker" id="view-kicker">Resumen operativo</p>
                <h1 id="view-title">Panel principal</h1>
                <p class="dashboard-copy" id="view-copy">Control diario de alumnos, modalidades, calendarios de 4 semanas y cobros.</p>
            </div>

            <div class="hero-filters">
                <div class="dropdown-wrap">
                    <button class="filter-pill" type="button" id="period-filter-btn" aria-expanded="false" aria-haspopup="true">
                        <i data-lucide="calendar-days" aria-hidden="true"></i>
                        <span id="period-label">{{ $initialPayload['activePeriod']['label'] }}</span>
                        <i data-lucide="chevron-down" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu" id="period-menu" hidden>
                        <button type="button" class="dropdown-item" data-period-option="ALL">Ciclo actual (Todos)</button>
                        @foreach ($initialPayload['periods'] as $period)
                        <button type="button" class="dropdown-item" data-period-option="{{ $period['code'] }}">{{ $period['label'] }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="dropdown-wrap">
                    <button class="filter-pill" type="button" id="level-filter-btn" aria-expanded="false" aria-haspopup="true">
                        <i data-lucide="list-filter" aria-hidden="true"></i>
                        <span id="level-label">Todos los niveles</span>
                        <i data-lucide="chevron-down" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu" id="level-menu" hidden>
                        <button type="button" class="dropdown-item" data-level-option="ALL">Todos los niveles</button>
                        @foreach ($initialPayload['stages'] as $stage)
                        <button type="button" class="dropdown-item" data-level-option="{{ $stage['code'] }}">{{ $stage['name'] }}</button>
                        @endforeach
                    </div>
                </div>

                @if (in_array('alumnos', $allowedModules, true))
                <button class="primary-action" type="button" id="new-student-hero-btn">
                    <i data-lucide="user-plus" aria-hidden="true"></i>
                    Nuevo alumno
                </button>
                @endif
            </div>
        </section>

        <div id="dashboard-view" aria-live="polite"></div>
    </main>

    <!-- Modal genérico -->
    <div class="modal-backdrop" id="modal-backdrop" hidden>
        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-title">
            <div class="modal-head">
                <h2 id="modal-title">Acci&oacute;n</h2>
                <button type="button" class="icon-button btn-close-sm" id="modal-close-btn" aria-label="Cerrar ventana">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>
            <div class="modal-body" id="modal-body"></div>
        </div>
    </div>

    <!-- Drawer lateral de expediente -->
    <div class="detail-drawer" id="detail-drawer" hidden>
        <aside class="detail-panel" role="dialog" aria-modal="true" aria-label="Expediente del alumno">
            <div class="modal-head">
                <h2>Expediente del alumno</h2>
                <button type="button" class="icon-button btn-close-sm" id="detail-drawer-close" aria-label="Cerrar expediente">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>
            <div class="detail-panel-body" id="detail-drawer-body"></div>
        </aside>
    </div>

    <!-- Notificaciones Toast -->
    <div class="toast-container" id="toast-container" aria-live="polite"></div>

    <script>
        window.__EASYBASE_INITIAL__ = @json($initialPayload);
    </script>
    <script src="{{ asset('js/dashboard.js') }}"></script>
</body>
</html>
