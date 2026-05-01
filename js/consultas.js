/**
 * js/consultas.js
 * Módulo de Consultas — Dashboard BiciEspai / Palma
 * DataTables Server-Side + Select2 + Vista Dual + Skeleton + Export
 */

(function ($) {
    'use strict';

    // ── Configuración global ──────────────────────────────────────────────────

    const API = {
        logEstado:        'api/consultas/log_estado.php',
        actividadPlaza:   'api/consultas/actividad_plaza.php',
        actividadUsuario: 'api/consultas/actividad_usuario.php',
        plazasOcupadas:   'api/consultas/plazas_ocupadas.php',
        filters:          'api/consultas/get_filters.php',
        exportLog:        'api/consultas/export_log_estado.php',
        exportPlaza:      'api/consultas/export_actividad_plaza.php',
        exportUsuario:    'api/consultas/export_actividad_usuario.php',
        exportPlazasOc:   'api/consultas/export_plazas_ocupadas.php',
    };

    const LS_KEY  = 'cq_state_v2';   // clave LocalStorage global
    const COLORS  = [
        'rgba(37,99,235,.75)', 'rgba(16,185,129,.75)', 'rgba(245,158,11,.75)',
        'rgba(239,68,68,.75)', 'rgba(139,92,246,.75)', 'rgba(236,72,153,.75)',
        'rgba(20,184,166,.75)','rgba(249,115,22,.75)'
    ];

    // ── Utilidades ────────────────────────────────────────────────────────────

    function escapeHtml(s) {
        if (s === null || s === undefined) return '';
        return String(s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function formatFecha(str) {
        if (!str || str.startsWith('0000')) return '—';
        return str.replace('T', ' ');
    }

    /** Devuelve {desde, hasta} con los últimos 3 meses */
    function defaultDates() {
        const today = new Date();
        const from  = new Date(today);
        from.setMonth(from.getMonth() - 3);
        const fmt   = d => d.toISOString().slice(0, 10);
        return { desde: fmt(from), hasta: fmt(today) };
    }

    // ── LocalStorage state ────────────────────────────────────────────────────

    function loadState() {
        try { return JSON.parse(localStorage.getItem(LS_KEY)) || {}; }
        catch (e) { return {}; }
    }
    function saveState(patch) {
        try {
            const s = loadState();
            localStorage.setItem(LS_KEY, JSON.stringify(Object.assign(s, patch)));
        } catch (e) {}
    }

    // ── Chart helper ──────────────────────────────────────────────────────────

    const _charts = {};
    function renderChart(canvasId, chartData) {
        if (_charts[canvasId]) { _charts[canvasId].destroy(); delete _charts[canvasId]; }
        const ctx = document.getElementById(canvasId);
        if (!ctx || !chartData || !chartData.labels.length) return;
        _charts[canvasId] = new Chart(ctx, {
            type: 'bar',
            data: { labels: chartData.labels, datasets: chartData.datasets },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    x: { stacked: true },
                    y: { stacked: true, beginAtZero: true }
                }
            }
        });
    }

    // ── Skeleton ──────────────────────────────────────────────────────────────

    function skeletonRows(cols, rows = 7) {
        const sizes = ['w-lg', 'w-md', 'w-sm', 'w-xs'];
        let html = '<div class="dt-skeleton">';
        for (let r = 0; r < rows; r++) {
            html += '<div class="skeleton-row">';
            for (let c = 0; c < cols; c++) {
                html += `<div class="skeleton-cell ${sizes[c % sizes.length]}"></div>`;
            }
            html += '</div>';
        }
        return html + '</div>';
    }

    // ── Badge helpers ─────────────────────────────────────────────────────────

    function tipoEventoBadge(t) {
        if (!t) return '<span class="cell-na">—</span>';
        const cls = t === 'INACTIVACION'
            ? 'bg-danger-subtle text-danger border border-danger-subtle'
            : 'bg-success-subtle text-success border border-success-subtle';
        return `<span class="badge ${cls}">${escapeHtml(t)}</span>`;
    }

    function sancionBadge(s) {
        if (!s) return '<span class="cell-na">—</span>';
        const map = { MUY_GRAVE: 'danger', GRAVE: 'warning', MODERADA: 'info', LEVE: 'secondary' };
        return `<span class="badge bg-${map[s] || 'secondary'}">${escapeHtml(s)}</span>`;
    }

    function usuarioActivoBadge(activo) {
        if (activo === null || activo === undefined) return '<span class="cell-na">—</span>';
        return activo == 1
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Activo</span>'
            : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Inactivo</span>';
    }

    // ── View Manager (Tabla ↔ Cards) ──────────────────────────────────────────

    const ViewManager = {
        set(tabKey, view, tableEl, cardsEl, btnTable, btnCards) {
            const showTable = view === 'table';
            $(tableEl).closest('.dt-table-wrap').toggle(showTable);
            $(cardsEl).toggle(!showTable);
            $(btnTable).toggleClass('active', showTable);
            $(btnCards).toggleClass('active', !showTable);
            saveState({ [`view_${tabKey}`]: view });
        },
        get(tabKey) {
            return loadState()[`view_${tabKey}`] || 'table';
        }
    };

    // ── Filtros → URL params ──────────────────────────────────────────────────

    function gatherFilters(filterBarId) {
        const bar    = document.getElementById(filterBarId);
        if (!bar) return {};
        const inputs = bar.querySelectorAll('input, select');
        const out    = {};
        inputs.forEach(el => {
            if (el.name && el.value !== undefined) out[el.name] = el.value;
        });
        return out;
    }

    // ── Reset filtros ─────────────────────────────────────────────────────────

    function bindReset(btnId, filterBarId, defaults, s2Selects, afterReset) {
        $('#' + btnId).on('click', function () {
            const bar = document.getElementById(filterBarId);
            if (!bar) return;
            bar.querySelectorAll('input[type=date]').forEach(el => {
                el.value = defaults[el.name] || '';
            });
            bar.querySelectorAll('input[type=number], input[type=email], input[type=text]')
               .forEach(el => el.value = '');
            s2Selects.forEach(id => {
                $(`#${id}`).val(null).trigger('change');
            });
            bar.querySelectorAll('select:not(.select2-hidden-accessible)').forEach(el => {
                el.selectedIndex = 0;
            });
            if (typeof afterReset === 'function') afterReset();
        });
    }

    // ── Export buttons ────────────────────────────────────────────────────────

    function bindExport(btnExcelId, btnPdfId, urlFn) {
        $('#' + btnExcelId).on('click', function () {
            window.open(urlFn('excel'), '_blank');
        });
        $('#' + btnPdfId).on('click', function () {
            window.open(urlFn('pdf'), '_blank');
        });
    }

    function buildExportUrl(base, filterBarId, format) {
        const p = new URLSearchParams(gatherFilters(filterBarId));
        p.set('format', format);
        return base + '?' + p.toString();
    }

    // ── Stats banner (plazas ocupadas) ────────────────────────────────────────

    function renderStatsBanner(containerId, stats) {
        if (!stats) return;
        const el = document.getElementById(containerId);
        if (!el) return;
        // Formatear horas de forma legible
        const horas = stats.horas_limite;
        const limiteLabel = horas >= 48
            ? `${(horas / 24).toFixed(0)} días`
            : `${horas} horas`;
        const promLabel = stats.promedio_horas >= 48
            ? `${(stats.promedio_horas / 24).toFixed(1)} días`
            : `${stats.promedio_horas} h`;
        el.innerHTML = `
            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <div class="consulta-stat-mini">
                        <div class="stat-val text-primary">${stats.total_ocupadas}</div>
                        <div class="stat-lbl">Total plazas ocupadas</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="consulta-stat-mini">
                        <div class="stat-val text-danger">${stats.total_filtradas}</div>
                        <div class="stat-lbl">Supera ${limiteLabel}</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="consulta-stat-mini">
                        <div class="stat-val text-warning">${promLabel}</div>
                        <div class="stat-lbl">Tiempo promedio ocupado</div>
                    </div>
                </div>
            </div>`;
    }

    // ── Cards renderers ───────────────────────────────────────────────────────

    function renderCardsLogEstado(data, containerId) {
        const el = document.getElementById(containerId);
        if (!el) return;
        if (!data.length) { el.innerHTML = '<div class="alert alert-warning">No hay registros.</div>'; return; }
        el.innerHTML = '<div class="cards-grid">' + data.map(r => {
            const esInac = r.tipo_evento === 'INACTIVACION';
            return `
            <div class="transaction-card">
                <div class="tc-header">
                    <span class="tc-title" title="${escapeHtml(r.usuario_correo)}">${escapeHtml(r.usuario_correo)}</span>
                    ${tipoEventoBadge(r.tipo_evento)}
                </div>
                <div class="tc-row"><i class="fas fa-calendar-alt"></i> ${formatFecha(r.fecha_evento)}</div>
                ${r.observaciones ? `<div class="tc-row"><i class="fas fa-comment"></i> ${escapeHtml(r.observaciones)}</div>` : ''}
                ${esInac ? `<div class="tc-row"><i class="fas fa-gavel text-danger"></i> <strong>${escapeHtml(r.tipo_sancion || '—')}</strong></div>` : ''}
                ${esInac && r.duracion_sancion_horas ? `<div class="tc-row"><i class="fas fa-hourglass-half"></i> ${r.duracion_sancion_horas} h sanción</div>` : ''}
            </div>`;
        }).join('') + '</div>';
    }

    function renderCardsActividadPlaza(data, containerId) {
        const el = document.getElementById(containerId);
        if (!el) return;
        if (!data.length) { el.innerHTML = '<div class="alert alert-warning">No hay registros.</div>'; return; }
        el.innerHTML = '<div class="cards-grid">' + data.map(r => `
            <div class="transaction-card">
                <div class="tc-header">
                    <span class="tc-title">${escapeHtml(r.apbi_description || r.id_locker)}</span>
                    <span class="badge bg-primary-subtle text-primary tc-badge">${escapeHtml(r.Accion)}</span>
                </div>
                <div class="tc-row"><i class="fas fa-door-open"></i> Plaza <strong>${escapeHtml(r.id_space)}</strong></div>
                <div class="tc-row"><i class="fas fa-user"></i> ${escapeHtml(r.Usuario_app)}</div>
                <div class="tc-row"><i class="fas fa-calendar-alt"></i> ${escapeHtml(r.fecha)} ${escapeHtml(r.hora)}</div>
                <div class="tc-row"><i class="fas fa-hashtag"></i> Cantidad: <strong>${escapeHtml(r.total)}</strong></div>
            </div>`).join('') + '</div>';
    }

    function renderCardsActividadUsuario(data, containerId) {
        const el = document.getElementById(containerId);
        if (!el) return;
        if (!data.length) { el.innerHTML = '<div class="alert alert-warning">No hay registros.</div>'; return; }
        el.innerHTML = '<div class="cards-grid">' + data.map(r => `
            <div class="transaction-card">
                <div class="tc-header">
                    <span class="tc-title">${escapeHtml(r.apbi_description || r.id_locker)}</span>
                    <span class="badge bg-info-subtle text-info tc-badge">${escapeHtml(r.Accion)}</span>
                </div>
                <div class="tc-row"><i class="fas fa-door-open"></i> Plaza <strong>${escapeHtml(r.id_space)}</strong></div>
                <div class="tc-row"><i class="fas fa-calendar-alt"></i> ${escapeHtml(r.fecha)} ${escapeHtml(r.hora)}</div>
                <div class="tc-row"><i class="fas fa-hashtag"></i> Cantidad: <strong>${escapeHtml(r.total)}</strong></div>
            </div>`).join('') + '</div>';
    }

    function renderCardsPlazasOcupadas(data, containerId) {
        const el = document.getElementById(containerId);
        if (!el) return;
        if (!data.length) { el.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>No hay plazas con esa ocupación.</div>'; return; }
        el.innerHTML = '<div class="cards-grid">' + data.map(r => {
            const h   = parseInt(r.horas_ocupada) || 0;
            const lbl = h >= 48 ? `${(h / 24).toFixed(0)} días` : `${h} h`;
            const cls = h > 720 ? 'text-danger' : (h > 336 ? 'text-warning' : 'text-success');
            return `
            <div class="transaction-card">
                <div class="tc-header">
                    <span class="tc-title">${escapeHtml(r.apbi_description)}</span>
                    <span class="badge bg-secondary-subtle text-secondary tc-badge">Plaza ${escapeHtml(r.pla_id)}</span>
                </div>
                <div class="tc-row"><i class="fas fa-user"></i> ${escapeHtml(r.usuario_app)}</div>
                <div class="tc-row"><i class="fas fa-calendar-alt"></i> ${formatFecha(r.fecha_ocupacion)}</div>
                <div class="tc-row"><i class="fas fa-clock ${cls}"></i> <strong class="${cls}">${lbl}</strong></div>
                <div class="tc-row"><i class="fas fa-circle-info"></i> ${usuarioActivoBadge(r.usuario_activo)}</div>
            </div>`;
        }).join('') + '</div>';
    }

    // ── DataTable Factory ─────────────────────────────────────────────────────

    /**
     * Inicializa una instancia de DataTables con server-side processing.
     * @param {object} cfg
     *   tableId, filterBarId, apiUrl, columns, order, tabKey,
     *   cardsContainerId, cardsRenderer,
     *   extraData  → función() que devuelve objeto con params adicionales
     *   onDraw     → callback(json) tras cada carga (para charts, stats, etc.)
     */
    function initDataTable(cfg) {
        const {
            tableId, filterBarId, apiUrl, columns,
            order, tabKey, cardsContainerId, cardsRenderer,
            extraData, onDraw
        } = cfg;

        const savedView = ViewManager.get(tabKey);

        const dt = $(`#${tableId}`).DataTable({
            processing:    true,
            serverSide:    true,
            stateSave:     true,
            stateDuration: -1,
            autoWidth:     false,   // evita bloqueos cuando el tab está oculto
            language: {
                url: 'https://cdn.datatables.net/plug-ins/2.0.8/i18n/es-ES.json',
                processing: skeletonRows(columns.length, 8)
            },
            ajax: {
                url:  apiUrl,
                type: 'GET',
                data: function (d) {
                    // Añadir filtros externos al request de DT
                    const extras = typeof extraData === 'function' ? extraData() : {};
                    return Object.assign({}, d, extras);
                },
                dataSrc: function (json) {
                    if (typeof onDraw === 'function') onDraw(json);
                    return json.data || [];
                },
                error: function () {
                    console.error('[Consultas] Error en petición AJAX a ' + apiUrl);
                }
            },
            columns:  columns,
            order:    order || [[0, 'asc']],
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            dom: '<"row align-items-center mb-2"<"col-auto"B><"col ms-auto"p>>rt<"row mt-2"<"col-sm-6"i><"col-sm-6"p>>',
            buttons: [
                {
                    extend: 'colvis',
                    text: '<i class="fas fa-columns me-1"></i>Columnas',
                    className: 'btn btn-sm btn-outline-secondary',
                }
            ],
            initComplete: function () {
                // Restaurar vista guardada
                if (savedView === 'cards') {
                    $(`#btn-cards-${tabKey}`).trigger('click');
                }
            }
        });

        // ── Bind filtros → reload ─────────────────────────────────────────
        $(`#${filterBarId}`).find('input, select').on('change', function () {
            dt.ajax.reload(null, false);
        });

        // ── Toggle Vista ──────────────────────────────────────────────────
        $(`#btn-table-${tabKey}`).on('click', function () {
            ViewManager.set(tabKey, 'table',
                `#${tableId}`, `#cards-${tabKey}`,
                `#btn-table-${tabKey}`, `#btn-cards-${tabKey}`
            );
        });
        $(`#btn-cards-${tabKey}`).on('click', function () {
            ViewManager.set(tabKey, 'cards',
                `#${tableId}`, `#cards-${tabKey}`,
                `#btn-table-${tabKey}`, `#btn-cards-${tabKey}`
            );
            // Renderizar cards con los datos actuales de la página
            if (typeof cardsRenderer === 'function' && cardsContainerId) {
                const pageData = dt.rows({ page: 'current' }).data().toArray();
                cardsRenderer(pageData, cardsContainerId);
            }
        });

        // Actualizar cards al cambiar de página si está en vista cards
        dt.on('draw', function () {
            const currentView = ViewManager.get(tabKey);
            if (currentView === 'cards' && typeof cardsRenderer === 'function' && cardsContainerId) {
                const pageData = dt.rows({ page: 'current' }).data().toArray();
                cardsRenderer(pageData, cardsContainerId);
            }
        });

        return dt;
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // ── 1. LOG DE ESTADO ───────────────────────────────────────────────────────
    // ═══════════════════════════════════════════════════════════════════════════

    function initLogEstado() {
        if (!document.getElementById('dt-log-estado')) return;

        const dates = defaultDates();

        // Valores por defecto de fechas
        const $desde = $('#log-fecha-inicio');
        const $hasta = $('#log-fecha-fin');
        if (!$desde.val()) $desde.val(loadState().log_desde || dates.desde);
        if (!$hasta.val()) $hasta.val(loadState().log_hasta || dates.hasta);

        // Select2 — Usuario (búsqueda AJAX)
        $('#log-usuario-s2').select2({
            theme: 'bootstrap-5',
            placeholder: 'Todos los usuarios',
            allowClear: true,
            ajax: {
                url: API.filters,
                dataType: 'json',
                delay: 300,
                data: params => ({ type: 'usuarios_log', q: params.term }),
                processResults: data => ({ results: data.results || [] })
            }
        });

        // Select2 — Tipo evento estático
        $('#log-tipo-evento').select2({ theme: 'bootstrap-5', placeholder: 'Todos', allowClear: true });

        const dt = initDataTable({
            tableId:         'dt-log-estado',
            filterBarId:     'filter-bar-log',
            apiUrl:          API.logEstado,
            tabKey:          'log',
            cardsContainerId:'cards-log',
            cardsRenderer:   renderCardsLogEstado,
            order:           [[2, 'desc']],
            extraData: () => ({
                usuario_correo: $('#log-usuario-s2').val() || '',
                fecha_inicio:   $desde.val(),
                fecha_fin:      $hasta.val(),
                tipo_evento:    $('#log-tipo-evento').val() || '',
            }),
            columns: [
                // 0
                { data: 'usuario_correo', title: 'Usuario' },
                // 1
                {
                    data: 'tipo_evento', title: 'Tipo Evento',
                    render: (d) => tipoEventoBadge(d)
                },
                // 2
                { data: 'fecha_evento', title: 'Fecha', render: d => formatFecha(d) },
                // 3
                { data: 'observaciones', title: 'Observaciones', defaultContent: '<span class="cell-na">—</span>' },
                // 4 — columna dual según tipo_evento
                {
                    data: 'col_apertura_motivo', title: '1ª Apert. / Motivo',
                    render: (d) => d ? formatFecha(d) : '<span class="cell-na">—</span>'
                },
                // 5 — solo INACTIVACION
                {
                    data: 'fecha_liberacion', title: 'Fecha Liberación',
                    render: (d, type, row) => row.tipo_evento === 'INACTIVACION'
                        ? formatFecha(d)
                        : '<span class="cell-na">—</span>'
                },
                // 6
                {
                    data: 'tiempo_uso_fmt', title: 'Duración',
                    render: (d, type, row) => row.tipo_evento === 'INACTIVACION'
                        ? (d || '<span class="cell-na">—</span>')
                        : '<span class="cell-na">—</span>'
                },
                // 7
                {
                    data: 'tipo_sancion', title: 'Tipo Sanción',
                    render: (d, type, row) => row.tipo_evento === 'INACTIVACION'
                        ? sancionBadge(d)
                        : '<span class="cell-na">—</span>'
                },
                // 8
                {
                    data: 'duracion_sancion_horas', title: 'Dur. Sanción (h)',
                    render: (d, type, row) => row.tipo_evento === 'INACTIVACION'
                        ? (d !== null ? d + ' h' : '<span class="cell-na">—</span>')
                        : '<span class="cell-na">—</span>',
                    className: 'text-end'
                },
                // 9
                {
                    data: 'fecha_fin_sancion', title: 'Fin Sanción',
                    render: (d, type, row) => row.tipo_evento === 'INACTIVACION'
                        ? formatFecha(d)
                        : '<span class="cell-na">—</span>'
                },
            ]
        });

        // Guardar fechas en estado al cambiar
        $desde.on('change', () => saveState({ log_desde: $desde.val() }));
        $hasta.on('change', () => saveState({ log_hasta: $hasta.val() }));

        bindReset('btn-reset-log', 'filter-bar-log',
            { 'fecha_inicio': dates.desde, 'fecha_fin': dates.hasta },
            ['log-usuario-s2', 'log-tipo-evento'],
            () => { $desde.val(dates.desde); $hasta.val(dates.hasta); dt.ajax.reload(null, false); }
        );

        // ── Export con modal de rango ampliado (Log de Estado) ──────────
        (function bindExportLog() {
            const MAX_DIAS_EXPORT = 365;
            const modal = document.getElementById('modalExportLog');
            if (!modal) return;

            const bsModal   = new bootstrap.Modal(modal);
            const $expDesde = $('#exp-log-desde');
            const $expHasta = $('#exp-log-hasta');
            const $aviso    = $('#exp-log-aviso');
            const $avisoTxt = $('#exp-log-aviso-txt');

            function validarRango() {
                const d = $expDesde.val(), h = $expHasta.val();
                $aviso.addClass('d-none');
                if (!d || !h) {
                    $avisoTxt.text('Debes indicar fecha de inicio y fecha de fin.');
                    $aviso.removeClass('d-none'); return false;
                }
                if (h < d) {
                    $avisoTxt.text('La fecha "Hasta" debe ser igual o posterior a "Desde".');
                    $aviso.removeClass('d-none'); return false;
                }
                const dias = (new Date(h) - new Date(d)) / 86400000;
                if (dias > MAX_DIAS_EXPORT) {
                    $avisoTxt.text(`El rango no puede superar ${MAX_DIAS_EXPORT} días (seleccionados: ${Math.round(dias)} días).`);
                    $aviso.removeClass('d-none'); return false;
                }
                return true;
            }

            function abrirModal() {
                $expDesde.val($desde.val() || '');
                $expHasta.val($hasta.val() || '');
                $aviso.addClass('d-none');
                bsModal.show();
            }

            function descargar(format) {
                if (!validarRango()) return;
                const baseFilters = gatherFilters('filter-bar-log');
                const p = new URLSearchParams(baseFilters);
                p.set('fecha_inicio', $expDesde.val());
                p.set('fecha_fin',    $expHasta.val());
                p.set('format',       format);
                window.open(API.exportLog + '?' + p.toString(), '_blank');
                bsModal.hide();
            }

            $('#btn-excel-log').on('click', abrirModal);
            $('#btn-pdf-log').on('click',   abrirModal);
            $('#exp-log-btn-excel').on('click', () => descargar('excel'));
            $('#exp-log-btn-pdf').on('click',   () => descargar('pdf'));
            $expDesde.on('change', validarRango);
            $expHasta.on('change', validarRango);
        })();
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // ── 2. PLAZAS OCUPACIÓN PROLONGADA ────────────────────────────────────────
    // ═══════════════════════════════════════════════════════════════════════════

    function initPlazasOcupadas() {
        if (!document.getElementById('dt-plazas')) return;

        // Select2 — BiciParking
        $('#po-apbi-s2').select2({ theme: 'bootstrap-5', placeholder: 'Todos los BiciParking', allowClear: true });

        const dt = initDataTable({
            tableId:         'dt-plazas',
            filterBarId:     'filter-bar-plazas',
            apiUrl:          API.plazasOcupadas,
            tabKey:          'plazas',
            cardsContainerId:'cards-plazas',
            cardsRenderer:   renderCardsPlazasOcupadas,
            order:           [[5, 'desc']],
            extraData: () => ({
                horas_limite: $('#po-horas').val() || 24,  // defecto 24h
                apbi_id:      $('#po-apbi-s2').val() || '',
            }),
            onDraw: (json) => {
                if (json.stats) renderStatsBanner('stats-plazas', json.stats);
            },
            columns: [
                { data: 'apbi_description', title: 'BiciParking' },
                { data: 'pla_id',           title: 'Plaza' },
                { data: 'usuario_app',      title: 'Usuario' },
                {
                    data: 'usuario_activo', title: 'Estado',
                    render: (d) => usuarioActivoBadge(d)
                },
                {
                    data: 'fecha_ocupacion', title: 'Desde',
                    render: d => formatFecha(d)
                },
                {
                    // Columna 5: horas_ocupada con formato legible
                    data: 'horas_ocupada', title: 'Tiempo ocupada',
                    render: d => {
                        const h   = parseInt(d) || 0;
                        const lbl = h >= 48 ? `${(h / 24).toFixed(0)} días` : `${h} h`;
                        const cls = h > 720 ? 'text-danger' : (h > 336 ? 'text-warning' : 'text-success');
                        return `<strong class="${cls}">${lbl}</strong>`;
                    },
                    className: 'text-end'
                },
            ]
        });

        bindReset('btn-reset-plazas', 'filter-bar-plazas', {}, ['po-apbi-s2'],
            () => { $('#po-horas').val(''); dt.ajax.reload(null, false); }
        );

        bindExport('btn-excel-plazas', 'btn-pdf-plazas', format =>
            buildExportUrl(API.exportPlazasOc, 'filter-bar-plazas', format));
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // ── 3. ACTIVIDAD POR PLAZA ─────────────────────────────────────────────────
    // ═══════════════════════════════════════════════════════════════════════════

    function initActividadPlaza() {
        if (!document.getElementById('dt-act-plaza')) return;

        const dates = defaultDates();
        const $desde = $('#ap-fecha-inicio');
        const $hasta = $('#ap-fecha-fin');
        if (!$desde.val()) $desde.val(loadState().plaza_desde || dates.desde);
        if (!$hasta.val()) $hasta.val(loadState().plaza_hasta || dates.hasta);

        // Select2 — BiciParking
        $('#ap-apbi-s2').select2({ theme: 'bootstrap-5', placeholder: 'Todos', allowClear: true });

        /**
         * Plazas estáticas 1-16 para cuando no hay biciparking seleccionado.
         * Cada objeto tiene el formato { id, text } que espera Select2.
         */
        const PLAZAS_GLOBAL = Array.from({ length: 16 }, (_, i) => ({ id: String(i + 1), text: String(i + 1) }));

        /**
         * Inicializa (o re-inicializa) el Select2 de plaza.
         * - Sin apbi → lista estática 1-16.
         * - Con apbi → AJAX con las plazas reales de ese aparcabicis.
         */
        function initPlazaSelect2(apbiId) {
            const $pla = $('#ap-pla-s2');

            // Destruir instancia anterior si existe
            if ($pla.hasClass('select2-hidden-accessible')) {
                $pla.select2('destroy');
            }

            if (!apbiId) {
                // ── Modo "Todos": lista estática 1-16 ────────────────────
                $pla.select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Plaza (1-16)',
                    allowClear: true,
                    data: PLAZAS_GLOBAL,
                    // Filtrado local por lo que escribe el usuario
                    matcher: function (params, data) {
                        if (!params.term || params.term.trim() === '') return data;
                        if (data.text.startsWith(params.term.trim())) return data;
                        return null;
                    }
                });
            } else {
                // ── Modo aparcabicis concreto: AJAX con plazas reales ─────
                $pla.select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Todas las plazas',
                    allowClear: true,
                    ajax: {
                        url: API.filters,
                        dataType: 'json',
                        delay: 200,
                        data: params => ({
                            type: 'plazas',
                            apbi_id: apbiId,
                            q: params.term || ''
                        }),
                        processResults: d => ({ results: d.results || [] })
                    }
                });
            }
        }

        // Inicializar con estado actual (sin apbi al arrancar)
        initPlazaSelect2($('#ap-apbi-s2').val() || '');

        // Select2 — Acción
        $('#ap-accion-s2').select2({
            theme: 'bootstrap-5', placeholder: 'Todas las acciones', allowClear: true,
            ajax: {
                url: API.filters,
                dataType: 'json',
                data: () => ({ type: 'acciones' }),
                processResults: d => ({ results: d.results || [] })
            }
        });

        // Al cambiar apbi: limpiar plaza y reconstruir su Select2
        $('#ap-apbi-s2').on('change', function () {
            $('#ap-pla-s2').val(null).trigger('change');
            initPlazaSelect2($(this).val() || '');
        });

        const dt = initDataTable({
            tableId:         'dt-act-plaza',
            filterBarId:     'filter-bar-plaza',
            apiUrl:          API.actividadPlaza,
            tabKey:          'plaza',
            cardsContainerId:'cards-plaza',
            cardsRenderer:   renderCardsActividadPlaza,
            order:           [[0, 'asc']],
            extraData: () => ({
                apbi_id:      $('#ap-apbi-s2').val()  || '',
                pla_id:       $('#ap-pla-s2').val()   || '',
                accion:       $('#ap-accion-s2').val() || '',
                fecha_inicio: $desde.val(),
                fecha_fin:    $hasta.val(),
            }),
            onDraw: (json) => {
                if (json.chart) renderChart('chart-act-plaza', json.chart);
            },
            columns: [
                { data: 'fecha', title: 'Fecha' },
                { data: 'hora',  title: 'Hora'  },
                { data: 'apbi_description', title: 'BiciParking', defaultContent: '<span class="cell-na">—</span>' },
                { data: 'id_space',   title: 'Plaza' },
                { data: 'Usuario_app',title: 'Usuario App' },
                {
                    data: 'Accion', title: 'Acción',
                    render: d => `<span class="badge bg-primary-subtle text-primary">${escapeHtml(d)}</span>`
                },
                { data: 'total', title: 'Cantidad', className: 'text-end' },
            ]
        });

        $desde.on('change', () => saveState({ plaza_desde: $desde.val() }));
        $hasta.on('change', () => saveState({ plaza_hasta: $hasta.val() }));

        bindReset('btn-reset-plaza', 'filter-bar-plaza',
            { 'fecha_inicio': dates.desde, 'fecha_fin': dates.hasta },
            ['ap-apbi-s2', 'ap-pla-s2', 'ap-accion-s2'],
            () => { $desde.val(dates.desde); $hasta.val(dates.hasta); dt.ajax.reload(null, false); }
        );

        // ── Export con modal de rango ampliado ─────────────────────────────
        // Los botones Excel/PDF abren un modal donde se puede ajustar el rango
        // más allá de los 90 días que limita la tabla.
        (function bindExportPlaza() {
            const MAX_DIAS_EXPORT = 365;
            const modal = document.getElementById('modalExportPlaza');
            if (!modal) return; // Por si el usuario no tiene permiso

            const bsModal   = new bootstrap.Modal(modal);
            const $expDesde = $('#exp-plaza-desde');
            const $expHasta = $('#exp-plaza-hasta');
            const $aviso    = $('#exp-plaza-aviso');
            const $avisoTxt = $('#exp-plaza-aviso-txt');

            /** Valida el rango y muestra/oculta aviso. Devuelve true si es válido. */
            function validarRango() {
                const d = $expDesde.val();
                const h = $expHasta.val();
                $aviso.addClass('d-none');

                if (!d || !h) {
                    $avisoTxt.text('Debes indicar fecha de inicio y fecha de fin.');
                    $aviso.removeClass('d-none');
                    return false;
                }
                if (h < d) {
                    $avisoTxt.text('La fecha "Hasta" debe ser igual o posterior a "Desde".');
                    $aviso.removeClass('d-none');
                    return false;
                }
                const dias = (new Date(h) - new Date(d)) / 86400000;
                if (dias > MAX_DIAS_EXPORT) {
                    $avisoTxt.text(`El rango no puede superar ${MAX_DIAS_EXPORT} días (seleccionados: ${Math.round(dias)} días).`);
                    $aviso.removeClass('d-none');
                    return false;
                }
                return true;
            }

            /** Abre el modal pre-rellenando las fechas actuales del filtro de tabla */
            function abrirModal() {
                // Pre-rellenar con las fechas del filtro de tabla
                $expDesde.val($desde.val() || '');
                $expHasta.val($hasta.val() || '');
                $aviso.addClass('d-none');
                bsModal.show();
            }

            /** Genera la URL de export con los filtros de tabla + fechas propias del modal */
            function descargar(format) {
                if (!validarRango()) return;
                // Recoger filtros de la barra (apbi_id, pla_id, accion) pero sobrescribir fechas
                const baseFilters = gatherFilters('filter-bar-plaza');
                const p = new URLSearchParams(baseFilters);
                p.set('fecha_inicio', $expDesde.val());
                p.set('fecha_fin',    $expHasta.val());
                p.set('format',       format);
                window.open(API.exportPlaza + '?' + p.toString(), '_blank');
                bsModal.hide();
            }

            // Botones de los encabezados (abren el modal)
            $('#btn-excel-plaza').on('click', abrirModal);
            $('#btn-pdf-plaza').on('click',   abrirModal);

            // Botones dentro del modal (ejecutan la descarga)
            $('#exp-plaza-btn-excel').on('click', () => descargar('excel'));
            $('#exp-plaza-btn-pdf').on('click',   () => descargar('pdf'));

            // Revalidar al cambiar fechas dentro del modal
            $expDesde.on('change', validarRango);
            $expHasta.on('change', validarRango);
        })();
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // ── 4. ACTIVIDAD POR USUARIO ───────────────────────────────────────────────
    // ═══════════════════════════════════════════════════════════════════════════

    function initActividadUsuario() {
        if (!document.getElementById('dt-act-usuario')) return;

        const dates = defaultDates();
        const $desde = $('#au-fecha-inicio');
        const $hasta = $('#au-fecha-fin');
        if (!$desde.val()) $desde.val(loadState().usr_desde || dates.desde);
        if (!$hasta.val()) $hasta.val(loadState().usr_hasta || dates.hasta);

        // Select2 — Usuario con búsqueda AJAX
        $('#au-usuario-s2').select2({
            theme: 'bootstrap-5',
            placeholder: 'Selecciona o busca un usuario',
            allowClear: true,
            ajax: {
                url: API.filters,
                dataType: 'json',
                delay: 300,
                data: params => ({ type: 'usuarios_app', q: params.term }),
                processResults: data => ({ results: data.results || [] })
            }
        });

        const $infoBanner = $('#info-usuario-banner');

        const dt = initDataTable({
            tableId:         'dt-act-usuario',
            filterBarId:     'filter-bar-usuario',
            apiUrl:          API.actividadUsuario,
            tabKey:          'usuario',
            cardsContainerId:'cards-usuario',
            cardsRenderer:   renderCardsActividadUsuario,
            order:           [[0, 'asc']],
            extraData: () => ({
                usuario:      $('#au-usuario-s2').val() || '',
                fecha_inicio: $desde.val(),
                fecha_fin:    $hasta.val(),
            }),
            onDraw: (json) => {
                if (json.chart) renderChart('chart-act-usuario', json.chart);
                // Info del usuario
                if (json.info_usuario && $infoBanner.length) {
                    const iu = json.info_usuario;
                    const badge = iu.activo == 1
                        ? '<span class="badge bg-success">Activo</span>'
                        : `<span class="badge bg-danger">Inactivo hasta ${formatFecha(iu.inactivohasta)}</span>`;
                    $infoBanner.html(`
                        <div class="alert alert-info mb-3 py-2">
                            <i class="fas fa-user me-2"></i>Estado en App: ${badge}
                            &nbsp;|&nbsp; Última actividad: ${formatFecha(iu.last_activity)}
                        </div>`).show();
                } else {
                    $infoBanner.hide();
                }
            },
            columns: [
                { data: 'fecha', title: 'Fecha' },
                { data: 'hora',  title: 'Hora'  },
                { data: 'apbi_description', title: 'BiciParking', defaultContent: '<span class="cell-na">—</span>' },
                { data: 'id_space', title: 'Plaza' },
                {
                    data: 'Accion', title: 'Acción',
                    render: d => `<span class="badge bg-info-subtle text-info">${escapeHtml(d)}</span>`
                },
                { data: 'total', title: 'Cantidad', className: 'text-end' },
            ]
        });

        $desde.on('change', () => saveState({ usr_desde: $desde.val() }));
        $hasta.on('change', () => saveState({ usr_hasta: $hasta.val() }));

        bindReset('btn-reset-usuario', 'filter-bar-usuario',
            { 'fecha_inicio': dates.desde, 'fecha_fin': dates.hasta },
            ['au-usuario-s2'],
            () => { $desde.val(dates.desde); $hasta.val(dates.hasta); dt.ajax.reload(null, false); }
        );

        // ── Export con modal de rango ampliado (Actividad por Usuario) ────
        (function bindExportUsuario() {
            const MAX_DIAS_EXPORT = 365;
            const modal = document.getElementById('modalExportUsuario');
            if (!modal) return;

            const bsModal   = new bootstrap.Modal(modal);
            const $expDesde = $('#exp-usr-desde');
            const $expHasta = $('#exp-usr-hasta');
            const $aviso    = $('#exp-usr-aviso');
            const $avisoTxt = $('#exp-usr-aviso-txt');

            function validarRango() {
                const d = $expDesde.val(), h = $expHasta.val();
                $aviso.addClass('d-none');
                if (!d || !h) {
                    $avisoTxt.text('Debes indicar fecha de inicio y fecha de fin.');
                    $aviso.removeClass('d-none'); return false;
                }
                if (h < d) {
                    $avisoTxt.text('La fecha "Hasta" debe ser igual o posterior a "Desde".');
                    $aviso.removeClass('d-none'); return false;
                }
                const dias = (new Date(h) - new Date(d)) / 86400000;
                if (dias > MAX_DIAS_EXPORT) {
                    $avisoTxt.text(`El rango no puede superar ${MAX_DIAS_EXPORT} días (seleccionados: ${Math.round(dias)} días).`);
                    $aviso.removeClass('d-none'); return false;
                }
                return true;
            }

            function abrirModal() {
                $expDesde.val($desde.val() || '');
                $expHasta.val($hasta.val() || '');
                $aviso.addClass('d-none');
                bsModal.show();
            }

            function descargar(format) {
                if (!validarRango()) return;
                const baseFilters = gatherFilters('filter-bar-usuario');
                const p = new URLSearchParams(baseFilters);
                p.set('fecha_inicio', $expDesde.val());
                p.set('fecha_fin',    $expHasta.val());
                p.set('format',       format);
                window.open(API.exportUsuario + '?' + p.toString(), '_blank');
                bsModal.hide();
            }

            $('#btn-excel-usuario').on('click', abrirModal);
            $('#btn-pdf-usuario').on('click',   abrirModal);
            $('#exp-usr-btn-excel').on('click', () => descargar('excel'));
            $('#exp-usr-btn-pdf').on('click',   () => descargar('pdf'));
            $expDesde.on('change', validarRango);
            $expHasta.on('change', validarRango);
        })();
    }

    // ── Inicialización ────────────────────────────────────────────────────────

    $(document).ready(function () {
        // Solo actuar si el tab de consultas existe en el DOM
        if (!document.getElementById('tab-consultas')) return;

        const tabConsultasBtn = document.getElementById('tab-consultas-btn');
        if (!tabConsultasBtn) return;

        // Registro de qué sub-tabs ya se inicializaron
        const _inited = { log: false, plazas: false, plaza: false, usuario: false };

        // Mapa: id del botón de sub-tab → función de inicialización
        const subTabMap = {
            'sub-tab-log-btn':      { key: 'log',     fn: initLogEstado },
            'sub-tab-plazas-btn':   { key: 'plazas',  fn: initPlazasOcupadas },
            'sub-tab-act-plaza':    { key: 'plaza',   fn: initActividadPlaza },
            'sub-tab-act-usr-btn':  { key: 'usuario', fn: initActividadUsuario },
        };

        /**
         * Inicializa el DataTable del sub-tab activo si aún no lo está,
         * y luego ajusta columnas (necesario cuando estaba oculto).
         */
        function initSubTab(btnId) {
            const entry = subTabMap[btnId];
            if (!entry) return;
            if (!_inited[entry.key]) {
                _inited[entry.key] = true;
                entry.fn();
            } else {
                // Ya estaba inicializado: solo ajustar columnas
                const tableId = {
                    log:     'dt-log-estado',
                    plazas:  'dt-plazas',
                    plaza:   'dt-act-plaza',
                    usuario: 'dt-act-usuario',
                }[entry.key];
                if (tableId && $.fn.DataTable.isDataTable('#' + tableId)) {
                    $('#' + tableId).DataTable().columns.adjust();
                }
            }
        }

        /**
         * Escucha shown.bs.tab en los botones de sub-tab (pills internas)
         * para inicializar lazy.
         */
        function bindSubTabListeners() {
            Object.keys(subTabMap).forEach(function (btnId) {
                const btn = document.getElementById(btnId);
                if (!btn) return;
                // Bootstrap 5 emite 'shown.bs.tab' en el propio botón
                btn.addEventListener('shown.bs.tab', function () {
                    initSubTab(btnId);
                });
            });

            // Inicializar el sub-tab que ya esté activo (el primero: Log de Estado)
            const activePill = document.querySelector('#consultas-pills .nav-link.active');
            if (activePill && activePill.id) {
                initSubTab(activePill.id);
            }
        }

        // Cuando el tab principal Consultas se muestre, enlazar sub-tabs
        if (tabConsultasBtn.classList.contains('active')) {
            bindSubTabListeners();
        } else {
            tabConsultasBtn.addEventListener('shown.bs.tab', bindSubTabListeners);
        }
    });

})(jQuery);

