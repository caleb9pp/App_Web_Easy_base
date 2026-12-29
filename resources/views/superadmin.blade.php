<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Super Admin | EasyBase</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800|libre-baskerville:400,700" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body class="dashboard-body">
    <main style="max-width: 1120px; margin: 0 auto; padding: 24px 20px 48px;">
        <header class="dashboard-topbar" style="position: static; margin-bottom: 24px;">
            <div class="brand">
                <img src="{{ asset('img/logoicono.png') }}" alt="EasyBase">
                <span>EasyBase &middot; Super Admin</span>
            </div>
            <div class="topbar-actions">
                <span class="chip-neutral">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn-secondary btn-sm">Cerrar sesi&oacute;n</button>
                </form>
            </div>
        </header>

        @if (session('status'))
            <div class="calendar-preview-box" style="margin-bottom: 16px; background: #ecfdf5; border-color: #a7f3d0; color: #065f46;">
                <strong>{{ session('status') }}</strong>
            </div>
        @endif

        @if ($errors->any())
            <div class="calendar-preview-box" style="margin-bottom: 16px; background: #fff1f2; border-color: #fecdd3; color: #9f1239;">
                <strong>{{ $errors->first() }}</strong>
            </div>
        @endif

        <section class="overview-grid" style="margin-top: 0;">
            <article class="card panel-card">
                <div class="card-head">
                    <div>
                        <h2>Nueva sucursal</h2>
                        <p>Crea la sucursal, su configuraci&oacute;n inicial y opcionalmente su admin.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('superadmin.sucursales.store') }}" class="stack-form">
                    @csrf
                    <div class="form-row-2">
                        <label>
                            Nombre de la sucursal *
                            <input type="text" name="nombre" value="{{ old('nombre') }}" placeholder="Ej. EasyBase Norte" required>
                        </label>
                        <label>
                            Prefijo de folios
                            <input type="text" name="receipt_prefix" value="{{ old('receipt_prefix') }}" placeholder="Ej. NTE-2026-">
                        </label>
                    </div>
                    <div class="form-row-2">
                        <label>
                            Tel&eacute;fono
                            <input type="text" name="telefono" value="{{ old('telefono') }}" placeholder="55 0000 0000">
                        </label>
                        <label>
                            Correo
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="norte@easybase.edu">
                        </label>
                    </div>
                    <label>
                        Direcci&oacute;n
                        <input type="text" name="direccion" value="{{ old('direccion') }}" placeholder="Calle, colonia, ciudad">
                    </label>
                    <div class="charges-fieldset">
                        <p class="fieldset-title">Admin inicial (opcional)</p>
                        <div class="form-row-2">
                            <label>
                                Nombre del admin
                                <input type="text" name="admin_name" value="{{ old('admin_name') }}" placeholder="Ej. Carlos Ruiz">
                            </label>
                            <label>
                                Correo de acceso
                                <input type="email" name="admin_email" value="{{ old('admin_email') }}" placeholder="admin.norte@easybase.edu">
                            </label>
                        </div>
                        <label>
                            Contrase&ntilde;a (m&iacute;n. 8 caracteres)
                            <input type="password" name="admin_password" minlength="8" placeholder="Contrase&ntilde;a inicial">
                        </label>
                    </div>
                    <div class="form-actions-end">
                        <button type="submit" class="btn-primary">Crear sucursal</button>
                    </div>
                </form>
            </article>

            <article class="card panel-card">
                <div class="card-head">
                    <div>
                        <h2>Crear admin de sucursal</h2>
                        <p>Asigna una nueva cuenta de Direcci&oacute;n a una sucursal existente.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('superadmin.admins.store') }}" class="stack-form">
                    @csrf
                    <label>
                        Sucursal *
                        <select name="sucursal_id" required>
                            @foreach ($sucursales as $sucursal)
                                <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }} ({{ $sucursal->estado }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Nombre completo *
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="Ej. Mar&iacute;a L&oacute;pez" required>
                    </label>
                    <label>
                        Correo de acceso *
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="admin@sucursal.edu" required>
                    </label>
                    <label>
                        Contrase&ntilde;a (m&iacute;n. 8 caracteres) *
                        <input type="password" name="password" minlength="8" placeholder="M&iacute;nimo 8 caracteres" required>
                    </label>
                    <div class="form-actions-end">
                        <button type="submit" class="btn-primary">Crear admin</button>
                    </div>
                </form>
            </article>
        </section>

        <section class="card panel-card mt-md">
            <div class="card-head">
                <div>
                    <h2>Sucursales registradas ({{ $sucursales->count() }})</h2>
                    <p>Cada sucursal opera con datos, alumnos, modalidades y folios independientes.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sucursal</th>
                            <th>Prefijo folio</th>
                            <th>Alumnos</th>
                            <th>Usuarios</th>
                            <th>Estado</th>
                            <th class="text-right">Acci&oacute;n</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sucursales as $sucursal)
                            <tr>
                                <td>
                                    <strong>{{ $sucursal->nombre }}</strong>
                                    <small>{{ $sucursal->email ?: '-' }} &middot; {{ $sucursal->telefono ?: '-' }}</small>
                                </td>
                                <td><span class="chip-neutral">{{ $sucursal->settings?->receipt_prefix ?: '-' }}</span></td>
                                <td class="num">{{ $sucursal->students_count }}</td>
                                <td class="num">{{ $sucursal->users_count }}</td>
                                <td>
                                    <span class="status-pill {{ $sucursal->estado === 'Activa' ? 'badge-success' : 'badge-danger' }}">
                                        {{ $sucursal->estado }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('superadmin.sucursales.toggle', $sucursal) }}" style="margin: 0;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-secondary btn-sm">
                                            {{ $sucursal->estado === 'Activa' ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card panel-card mt-md">
            <div class="card-head">
                <div>
                    <h2>Administradores por sucursal ({{ $admins->count() }})</h2>
                    <p>Inician sesi&oacute;n en el mismo <code>/login</code> y entran solo a su sucursal.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Admin</th>
                            <th>Sucursal</th>
                            <th>Estado</th>
                            <th class="text-right">Acci&oacute;n</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($admins as $admin)
                            <tr>
                                <td>
                                    <strong>{{ $admin->name }}</strong>
                                    <small>{{ $admin->email }}</small>
                                </td>
                                <td>{{ $admin->sucursal?->nombre ?? '-' }}</td>
                                <td>
                                    <span class="status-pill {{ $admin->status === 'Activo' ? 'badge-success' : 'badge-danger' }}">
                                        {{ $admin->status }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('superadmin.admins.toggle', $admin) }}" style="margin: 0;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-secondary btn-sm">
                                            {{ $admin->status === 'Activo' ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
