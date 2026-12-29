<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>EasyBase | Gesti&oacute;n para escuelas de ingl&eacute;s</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800|libre-baskerville:400,700" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
    <main class="landing-shell" id="inicio">
        <header class="site-header">
            <a class="brand" href="#inicio" aria-label="EasyBase">
                <img src="{{ asset('img/logoicono.png') }}" alt="EasyBase">
                <span>EasyBase</span>
            </a>

            <nav class="main-nav" aria-label="Principal">
                <a href="#soluciones">Soluciones</a>
                <a href="#servicios">Servicios</a>
                <a href="#contacto">Contacto</a>
            </nav>

            <div class="header-actions">
                <a class="signup-button glass-strong" href="{{ route('dashboard') }}">Probar gratis</a>
                <a class="signup-button glass-strong" href="{{ route('login') }}">Iniciar sesi&oacute;n</a>
            </div>
        </header>

        <section class="hero" aria-labelledby="hero-title">
            <div class="hero-content">
                <p class="feature-badge glass">
                    <strong>Nuevas actualizaciones:</strong>
                    <span>Gesti&oacute;n educativa m&aacute;s simple</span>
                </p>

                <h1 id="hero-title">Todo el control de tu escuela, en un solo lugar</h1>

                <p class="hero-copy">
                    Lleva el seguimiento de cada alumno, conoce en todo momento qui&eacute;n est&aacute; al corriente y qui&eacute;n tiene pagos pendientes desde una plataforma dise&ntilde;ada para hacer m&aacute;s sencillo el d&iacute;a a d&iacute;a de tu escuela de ingl&eacute;s.
                </p>

                <div class="hero-actions">
                    <a class="primary-button" href="#contacto">
                        Consigue una demo
                        <span aria-hidden="true">-&gt;</span>
                    </a>
                    <a class="secondary-button glass-strong" href="#soluciones">Explorar beneficios</a>
                </div>
            </div>
        </section>

        <div class="hero-cont">
            <section class="landing-section" id="soluciones" aria-labelledby="soluciones-title">
                <div class="section-container">
                    <div class="section-head">
                        <p class="feature-badge glass-strong section-kicker">Soluciones para tu academia</p>
                        <h2 id="soluciones-title">Dise&ntilde;ada para la operaci&oacute;n real de una escuela de ingl&eacute;s</h2>
                        <p class="section-copy">
                            Centraliza expedientes, niveles, horarios, profesores y colegiaturas en una sola interfaz pensada para direcci&oacute;n, coordinaci&oacute;n y recepci&oacute;n.
                        </p>
                    </div>

                    <div class="solutions-grid">
                        <article class="feature-card glass-strong">
                            <span class="card-icon tone-violet" aria-hidden="true">
                                <i data-lucide="users"></i>
                            </span>
                            <h3>Alumnos y expedientes</h3>
                            <p>Registra datos de contacto o tutor, nivel de ingl&eacute;s asignado, historial acad&eacute;mico y estatus activo en segundos.</p>
                            <span class="card-tag">Control individual</span>
                        </article>

                        <article class="feature-card glass-strong">
                            <span class="card-icon tone-aqua" aria-hidden="true">
                                <i data-lucide="panels-top-left"></i>
                            </span>
                            <h3>Grupos, niveles y aulas</h3>
                            <p>Organiza clases desde Beginner hasta C2, controla cupos m&aacute;ximos, horarios semanales y salones disponibles.</p>
                            <span class="card-tag">Niveles A1 - C2</span>
                        </article>

                        <article class="feature-card glass-strong">
                            <span class="card-icon tone-mint" aria-hidden="true">
                                <i data-lucide="credit-card"></i>
                            </span>
                            <h3>Pagos y colegiaturas</h3>
                            <p>Identifica al instante qui&eacute;n est&aacute; al corriente, detecta adeudos vencidos y mant&eacute;n el historial de recibos ordenado.</p>
                            <span class="card-tag">Cobranza clara</span>
                        </article>

                        <article class="feature-card glass-strong">
                            <span class="card-icon tone-amber" aria-hidden="true">
                                <i data-lucide="calendar-check"></i>
                            </span>
                            <h3>Asistencia por clase</h3>
                            <p>Toma lista por grupo de forma r&aacute;pida y detecta ausencias frecuentes a tiempo para mejorar la retenci&oacute;n.</p>
                            <span class="card-tag">Seguimiento diario</span>
                        </article>

                        <article class="feature-card glass-strong">
                            <span class="card-icon tone-rose" aria-hidden="true">
                                <i data-lucide="graduation-cap"></i>
                            </span>
                            <h3>Profesores y disponibilidad</h3>
                            <p>Consulta el directorio docente, asigna grupos seg&uacute;n su disponibilidad horaria y evita empalmes de clases.</p>
                            <span class="card-tag">Planta docente</span>
                        </article>

                        <article class="feature-card glass-strong">
                            <span class="card-icon tone-violet" aria-hidden="true">
                                <i data-lucide="chart-no-axes-combined"></i>
                            </span>
                            <h3>Reportes para direcci&oacute;n</h3>
                            <p>Visualiza ingresos del periodo, alumnos inscritos y ocupaci&oacute;n por nivel sin depender de hojas de c&aacute;lculo dispersas.</p>
                            <span class="card-tag">M&eacute;tricas clave</span>
                        </article>
                    </div>

                    <div class="workflow-banner glass-strong">
                        <div class="workflow-copy">
                            <p class="workflow-eyebrow">Todo conectado al panel administrativo</p>
                            <h3>Explora c&oacute;mo luce la operaci&oacute;n diaria dentro de EasyBase</h3>
                            <p>Revisa la vista previa del panel con los m&oacute;dulos de alumnos, grupos, colegiaturas y reportes.</p>
                        </div>
                        <a class="primary-button" href="{{ route('dashboard') }}">
                            Ver dashboard
                            <span aria-hidden="true">-&gt;</span>
                        </a>
                    </div>
                </div>
            </section>

            <section class="landing-section services-section" id="servicios" aria-labelledby="servicios-title">
                <div class="section-container">
                    <div class="section-head">
                        <p class="feature-badge glass-strong section-kicker">Servicios y acompa&ntilde;amiento</p>
                        <h2 id="servicios-title">Te acompa&ntilde;amos desde la migraci&oacute;n hasta el cierre de cada ciclo</h2>
                        <p class="section-copy">
                            Adem&aacute;s de la plataforma, ofrecemos un proceso guiado para que tu escuela comience a operar sin frenar sus clases actuales.
                        </p>
                    </div>

                    <div class="services-steps">
                        <article class="step-card glass-strong">
                            <span class="step-number">01</span>
                            <h3>Migraci&oacute;n de datos</h3>
                            <p>Pasamos tu padr&oacute;n actual de alumnos, grupos y saldos desde Excel o listas manuales a EasyBase.</p>
                        </article>

                        <article class="step-card glass-strong">
                            <span class="step-number">02</span>
                            <h3>Configuraci&oacute;n a medida</h3>
                            <p>Definimos tus niveles de ingl&eacute;s, fechas de corte, becas, recargos y formato de comprobantes.</p>
                        </article>

                        <article class="step-card glass-strong">
                            <span class="step-number">03</span>
                            <h3>Capacitaci&oacute;n pr&aacute;ctica</h3>
                            <p>Entrenamos a direcci&oacute;n, recepci&oacute;n y docentes con flujos reales de inscripci&oacute;n, asistencia y cobro.</p>
                        </article>

                        <article class="step-card glass-strong">
                            <span class="step-number">04</span>
                            <h3>Soporte cercano</h3>
                            <p>Atenci&oacute;n directa por correo y tel&eacute;fono para resolver dudas operativas y acompa&ntilde;ar tu crecimiento.</p>
                        </article>
                    </div>

                    <div class="plans-grid">
                        <article class="plan-card glass-strong">
                            <div class="plan-header">
                                <span class="plan-badge">Plan Inicial</span>
                                <h3>Academia en crecimiento</h3>
                                <p>Ideal para escuelas independientes que buscan ordenar inscripciones y colegiaturas.</p>
                            </div>
                            <ul class="plan-list">
                                <li><i data-lucide="check" aria-hidden="true"></i> Hasta 150 alumnos activos</li>
                                <li><i data-lucide="check" aria-hidden="true"></i> Control de grupos, niveles y aulas</li>
                                <li><i data-lucide="check" aria-hidden="true"></i> Registro de pagos y adeudos</li>
                                <li><i data-lucide="check" aria-hidden="true"></i> Migraci&oacute;n inicial guiada</li>
                            </ul>
                            <a class="secondary-button glass-strong plan-button" href="#contacto">Solicitar informaci&oacute;n</a>
                        </article>

                        <article class="plan-card plan-featured">
                            <div class="plan-header">
                                <span class="plan-badge featured-badge">M&aacute;s elegido</span>
                                <h3>Escuela Consolidada</h3>
                                <p>Pensado para escuelas con varios grupos diarios, control docente y reportes continuos.</p>
                            </div>
                            <ul class="plan-list">
                                <li><i data-lucide="check" aria-hidden="true"></i> Alumnos y grupos ilimitados</li>
                                <li><i data-lucide="check" aria-hidden="true"></i> Asistencia, horarios y profesores</li>
                                <li><i data-lucide="check" aria-hidden="true"></i> Reportes acad&eacute;micos y financieros</li>
                                <li><i data-lucide="check" aria-hidden="true"></i> Capacitaci&oacute;n en vivo y soporte prioritario</li>
                            </ul>
                            <a class="primary-button plan-button" href="#contacto">Agendar demo</a>
                        </article>

                        <article class="plan-card glass-strong">
                            <div class="plan-header">
                                <span class="plan-badge">Plan Multi-sede</span>
                                <h3>Red de planteles</h3>
                                <p>Para instituciones con m&uacute;ltiples sucursales que requieren supervisi&oacute;n centralizada.</p>
                            </div>
                            <ul class="plan-list">
                                <li><i data-lucide="check" aria-hidden="true"></i> Gesti&oacute;n por plantel y consolidado</li>
                                <li><i data-lucide="check" aria-hidden="true"></i> Roles y permisos personalizados</li>
                                <li><i data-lucide="check" aria-hidden="true"></i> Reportes ejecutivos comparativos</li>
                                <li><i data-lucide="check" aria-hidden="true"></i> Implementaci&oacute;n dedicada</li>
                            </ul>
                            <a class="secondary-button glass-strong plan-button" href="#contacto">Hablar con un asesor</a>
                        </article>
                    </div>
                </div>
            </section>

            <section class="landing-section contact-section" id="contacto" aria-labelledby="contacto-title">
                <div class="section-container">
                    <div class="contact-grid">
                        <div class="contact-info">
                            <p class="feature-badge glass-strong section-kicker">Contacto directo</p>
                            <h2 id="contacto-title">Hablemos sobre tu escuela de ingl&eacute;s</h2>
                            <p class="section-copy contact-copy">
                                Cu&eacute;ntanos cu&aacute;ntos alumnos atiendes y c&oacute;mo manejas tus grupos y colegiaturas. Te preparamos una demostraci&oacute;n enfocada en tu operaci&oacute;n.
                            </p>

                            <div class="contact-methods">
                                <a class="contact-item glass-strong" href="mailto:caleb9pp@gmail.com">
                                    <span class="card-icon tone-aqua" aria-hidden="true">
                                        <i data-lucide="mail"></i>
                                    </span>
                                    <span>
                                        <small>Correo electr&oacute;nico</small>
                                        <strong>caleb9pp@gmail.com</strong>
                                    </span>
                                </a>

                                <a class="contact-item glass-strong" href="tel:557415570">
                                    <span class="card-icon tone-mint" aria-hidden="true">
                                        <i data-lucide="phone"></i>
                                    </span>
                                    <span>
                                        <small>Tel&eacute;fono / Atenci&oacute;n directa</small>
                                        <strong>557415570</strong>
                                    </span>
                                </a>

                                <div class="contact-item glass-strong">
                                    <span class="card-icon tone-violet" aria-hidden="true">
                                        <i data-lucide="clock"></i>
                                    </span>
                                    <span>
                                        <small>Horario de atenci&oacute;n</small>
                                        <strong>Lunes a viernes, 9:00 a 18:00 h</strong>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="contact-card glass-strong">
                            <h3>Solicita una demostraci&oacute;n</h3>
                            <p class="contact-card-copy">Completa tus datos y te respondemos a la brevedad.</p>

                            <form class="contact-form" id="contact-form">
                                <div class="form-grid">
                                    <label>
                                        Nombre completo
                                        <input type="text" name="name" placeholder="Ej. Laura M&eacute;ndez" required>
                                    </label>

                                    <label>
                                        Escuela de ingl&eacute;s
                                        <input type="text" name="school" placeholder="Ej. English Hub" required>
                                    </label>
                                </div>

                                <div class="form-grid">
                                    <label>
                                        Correo electr&oacute;nico
                                        <input type="email" name="email" placeholder="nombre@escuela.com" required>
                                    </label>

                                    <label>
                                        Tel&eacute;fono
                                        <input type="tel" name="phone" placeholder="557415570" required>
                                    </label>
                                </div>

                                <label>
                                    N&uacute;mero aproximado de alumnos
                                    <select name="students" required>
                                        <option value="" disabled selected>Selecciona una opci&oacute;n</option>
                                        <option value="menos-80">Menos de 80 alumnos</option>
                                        <option value="80-200">Entre 80 y 200 alumnos</option>
                                        <option value="200-500">Entre 200 y 500 alumnos</option>
                                        <option value="mas-500">M&aacute;s de 500 alumnos</option>
                                    </select>
                                </label>

                                <label>
                                    &iquest;Qu&eacute; te gustar&iacute;a mejorar primero?
                                    <textarea name="message" rows="3" placeholder="Control de pagos, listas de asistencia, organizaci&oacute;n de niveles..." required></textarea>
                                </label>

                                <button class="primary-button form-submit" type="submit">
                                    Enviar solicitud
                                    <span aria-hidden="true">-&gt;</span>
                                </button>

                                <div class="form-feedback" id="contact-feedback" role="status" aria-live="polite" hidden></div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <footer class="site-footer">
            <div class="footer-brand">
                <a class="brand footer-logo" href="#inicio" aria-label="EasyBase">
                    <img src="{{ asset('img/logoicono.png') }}" alt="EasyBase">
                    <span>EasyBase</span>
                </a>
                <p>Gesti&oacute;n escolar simple para escuelas de ingl&eacute;s que quieren controlar alumnos, pagos y operaci&oacute;n diaria desde un solo lugar.</p>
            </div>

            <div class="footer-links">
                <div>
                    <h2>Contacto</h2>
                    <a href="mailto:caleb9pp@gmail.com">caleb9pp@gmail.com</a>
                    <a href="tel:557415570">557415570</a>
                </div>
                <div>
                    <h2>Empresa</h2>
                    <a href="#soluciones">Soluciones</a>
                    <a href="#servicios">Servicios</a>
                    <a href="#contacto">Contacto</a>
                </div>
                <div>
                    <h2>Acceso</h2>
                    <a href="{{ route('dashboard') }}">Probar gratis</a>
                    <a href="{{ route('login') }}">Iniciar sesi&oacute;n</a>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; {{ date('Y') }} EasyBase. Todos los derechos reservados.</span>
                <a href="{{ route('login') }}">Entrar al dashboard</a>
            </div>
        </footer>
    </main>

    <script>
        if (window.lucide) {
            lucide.createIcons();
        }

        const contactForm = document.getElementById('contact-form');
        const contactFeedback = document.getElementById('contact-feedback');

        if (contactForm && contactFeedback) {
            contactForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                const submitBtn = contactForm.querySelector('button[type="submit"]');
                const formData = new FormData(contactForm);
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                if (submitBtn) submitBtn.disabled = true;
                contactFeedback.hidden = true;
                contactFeedback.classList.remove('is-error');

                try {
                    const response = await fetch("{{ route('contact.store') }}", {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: formData
                    });

                    const payload = await response.json();
                    if (!response.ok) {
                        const firstError = payload.errors ? Object.values(payload.errors)[0][0] : payload.message;
                        throw new Error(firstError || 'No se pudo enviar la solicitud.');
                    }

                    contactFeedback.textContent = '';
                    const title = document.createElement('strong');
                    title.textContent = payload.message || 'Solicitud registrada correctamente.';
                    const detail = document.createElement('span');
                    detail.textContent = ' Nuestro equipo revisar\u00e1 tus datos y te contactar\u00e1 pronto.';

                    contactFeedback.appendChild(title);
                    contactFeedback.appendChild(detail);
                    contactFeedback.hidden = false;
                    contactForm.reset();
                } catch (err) {
                    contactFeedback.classList.add('is-error');
                    contactFeedback.textContent = err.message || 'Ocurri\u00f3 un error al guardar tu solicitud.';
                    contactFeedback.hidden = false;
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }
    </script>
</body>
</html>
