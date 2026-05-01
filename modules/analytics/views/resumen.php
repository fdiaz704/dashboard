<?php
/**
 * views/resumen.php
 * Vista "Portada Ejecutiva" del módulo de Analítica Avanzada.
 * Esta vista se incluye dentro de index.php (tab-pane), por lo que
 * NO tiene <html>/<head>/<body>. Plotly.js ya está cargado en el <head>.
 */
?>

<!-- ═══════════════════════════════════════════════════════════════
     BARRA DE FILTROS Y CONTROLES
     ═══════════════════════════════════════════════════════════════ -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3 px-4">
        <div class="d-flex flex-wrap gap-3 align-items-end">

            <div>
                <label class="form-label small fw-semibold mb-1" for="an-fecha-desde">Desde</label>
                <input type="date" class="form-control form-control-sm" id="an-fecha-desde"
                       value="<?= date('Y-m-01') ?>">
            </div>
            <div>
                <label class="form-label small fw-semibold mb-1" for="an-fecha-hasta">Hasta</label>
                <input type="date" class="form-control form-control-sm" id="an-fecha-hasta"
                       value="<?= date('Y-m-d') ?>">
            </div>

            <!-- Atajos de período -->
            <div class="d-flex gap-1 align-self-end">
                <button class="btn btn-outline-secondary btn-sm an-periodo-btn" data-dias="7">7d</button>
                <button class="btn btn-outline-secondary btn-sm an-periodo-btn active" data-dias="30">30d</button>
                <button class="btn btn-outline-secondary btn-sm an-periodo-btn" data-dias="90">90d</button>
            </div>

            <button class="btn btn-primary btn-sm align-self-end ms-auto" id="an-btn-aplicar">
                <i class="fas fa-chart-line me-1"></i>Actualizar
            </button>
            <button class="btn btn-outline-secondary btn-sm align-self-end" id="an-btn-force"
                    title="Regenerar ignorando caché">
                <i class="fas fa-rotate me-1"></i>Regenerar
            </button>
        </div>
    </div>
</div>

<!-- Alerta de estado -->
<div id="an-alert" class="alert d-none mb-4" role="alert"></div>

<!-- ═══════════════════════════════════════════════════════════════
     FILA DE KPIs
     ═══════════════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4" id="an-kpi-row">

    <!-- KPI 1: Usos totales -->
    <div class="col-6 col-sm-4 col-md-3 col-xl">
        <div class="analytics-kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div class="kpi-label">Usos Totales</div>
                <i class="fas fa-circle-info text-primary opacity-75 an-tooltip" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="Total de aperturas de plaza en el período (&#39;Registro con apertura&#39; + &#39;Apertura simple&#39;). Incluye primeras aperturas y usos recurrentes."></i>
            </div>
            <div class="kpi-value mt-2" id="kpi-usos">—</div>
            <div class="kpi-trend" id="kpi-variacion">—</div>
        </div>
    </div>

    <!-- KPI 2: Ocupación actual -->
    <div class="col-6 col-sm-4 col-md-3 col-xl">
        <div class="analytics-kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div class="kpi-label">Ocupación Actual</div>
                <i class="fas fa-circle-info text-warning opacity-75 an-tooltip" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="% de plazas en estado ocupado o reservado AHORA MISMO (tiempo real desde tabla PLAZAS). La &#39;Media período&#39; es el promedio diario de plazas con al menos una apertura en los días del período."></i>
            </div>
            <div class="kpi-value mt-2" id="kpi-ocup-actual">—</div>
            <div class="kpi-trend" id="kpi-ocup-media" style="color:#6b7280;font-size:.78rem">Media período: —</div>
        </div>
    </div>

    <!-- KPI 3: Rotación -->
    <div class="col-6 col-sm-4 col-md-3 col-xl">
        <div class="analytics-kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div class="kpi-label">Rotación</div>
                <i class="fas fa-circle-info text-success opacity-75 an-tooltip" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="Usos totales ÷ Capacidad instalada total. Un valor de 2.5x significa que cada plaza se usó 2.5 veces en el período. Por encima de 1x indica buen aprovechamiento."></i>
            </div>
            <div class="kpi-value mt-2" id="kpi-rotacion">—</div>
            <div class="kpi-trend" style="color:#6b7280;font-size:.78rem">usos / capacidad</div>
        </div>
    </div>

    <!-- KPI 4: Usuarios activos -->
    <div class="col-6 col-sm-4 col-md-3 col-xl">
        <div class="analytics-kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div class="kpi-label">Usuarios Activos</div>
                <i class="fas fa-circle-info text-info opacity-75 an-tooltip" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="Número de usuarios de la app distintos que realizaron al menos una apertura en el período. No incluye reservas sin apertura."></i>
            </div>
            <div class="kpi-value mt-2" id="kpi-usuarios">—</div>
            <div class="kpi-trend" style="color:#6b7280;font-size:.78rem">distintos en período</div>
        </div>
    </div>

    <!-- KPI 5: Nuevos registros -->
    <div class="col-6 col-sm-4 col-md-3 col-xl">
        <div class="analytics-kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div class="kpi-label">Nuevos Registros</div>
                <i class="fas fa-circle-info opacity-75 an-tooltip" style="color:#A31D31;cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="Eventos &#39;Registro con apertura&#39;: primera vez que un usuario abre una plaza en un BiciParking. Indica captación de nuevos titulares activos."></i>
            </div>
            <div class="kpi-value mt-2" id="kpi-registros">—</div>
            <div class="kpi-trend" style="color:#6b7280;font-size:.78rem">1ª apertura</div>
        </div>
    </div>

    <!-- KPI 6: Reservas -->
    <div class="col-6 col-sm-4 col-md-3 col-xl">
        <div class="analytics-kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div class="kpi-label">Reservas</div>
                <i class="fas fa-circle-info text-secondary opacity-75 an-tooltip" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="Eventos &#39;Reserva de plaza&#39; registrados en el período. Una reserva no implica uso real; compara con Conversión para ver cuántas se materializaron en apertura."></i>
            </div>
            <div class="kpi-value mt-2" id="kpi-reservas">—</div>
            <div class="kpi-trend" style="color:#6b7280;font-size:.78rem">'Reserva de plaza'</div>
        </div>
    </div>

    <!-- KPI 7: Conversión -->
    <div class="col-6 col-sm-4 col-md-3 col-xl">
        <div class="analytics-kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div class="kpi-label">Conversión</div>
                <i class="fas fa-circle-info text-success opacity-75 an-tooltip" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="% de reservas que se convirtieron en una apertura real. Fórmula: (Aperturas ÷ Reservas) × 100. Un 100% significa que todas las reservas se usaron."></i>
            </div>
            <div class="kpi-value mt-2" id="kpi-conversion">—</div>
            <div class="kpi-trend" style="color:#6b7280;font-size:.78rem">aperturas / reservas</div>
        </div>
    </div>

    <!-- KPI 8: Abandono -->
    <div class="col-6 col-sm-4 col-md-3 col-xl">
        <div class="analytics-kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div class="kpi-label">Tasa Abandono</div>
                <i class="fas fa-circle-info text-danger opacity-75 an-tooltip" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="% de reservas que NO generaron una apertura posterior. Fórmula: 100% − Conversión. Un valor alto indica que los usuarios reservan pero no utilizan la plaza."></i>
            </div>
            <div class="kpi-value mt-2" id="kpi-abandono">—</div>
            <div class="kpi-trend" style="color:#6b7280;font-size:.78rem">reservas sin uso</div>
        </div>
    </div>

    <!-- KPI 9: Plazas en Mantenimiento (tiempo real) -->
    <div class="col-6 col-sm-4 col-md-3 col-xl">
        <div class="analytics-kpi-card h-100" style="border-left:3px solid #f59e0b">
            <div class="d-flex justify-content-between align-items-start">
                <div class="kpi-label">En Mantenimiento</div>
                <i class="fas fa-circle-info text-warning opacity-75 an-tooltip" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="Plazas AHORA MISMO asignadas al usuario AdminR3recymed (mantenimiento/bloqueo). Estas plazas NO se contabilizan en el cálculo de ocupación."></i>
            </div>
            <div class="kpi-value mt-2" id="kpi-mantenimiento" style="color:#f59e0b">—</div>
            <div class="kpi-trend" id="kpi-mant-detalle" style="color:#6b7280;font-size:.78rem">plazas bloqueadas</div>
        </div>
    </div>

</div>

<!-- ═══════════════════════════════════════════════════════════════
     FILA CENTRAL: Evolución + Insights
     ═══════════════════════════════════════════════════════════════ -->
<div class="row g-4 mb-4">

    <!-- Gráfico 1: Evolución temporal -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                <h6 class="mb-0">
                    <i class="fas fa-chart-line me-2" style="color:#A31D31"></i>
                    Evolución de Usos
                </h6>
                <span class="badge-wip">Granate = Total · Azul = Registros nuevos</span>
            </div>
            <div class="card-body p-3" style="min-height:300px; position:relative;">
                <div id="chart-evolucion" class="plotly-chart-container"></div>
                <div class="chart-loading" id="loading-evolucion">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel de Insights Automáticos -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom">
                <h6 class="mb-0">
                    <i class="fas fa-lightbulb me-2 text-warning"></i>
                    Insights Automáticos
                </h6>
            </div>
            <div class="card-body p-3">
                <ul class="list-unstyled mb-0" id="an-insights">
                    <li class="text-muted small py-2">
                        <i class="fas fa-spinner fa-spin me-2"></i>Calculando...
                    </li>
                </ul>
            </div>
        </div>
    </div>

</div>

<!-- ═══════════════════════════════════════════════════════════════
     FILA INFERIOR: Heatmap + Ranking
     ═══════════════════════════════════════════════════════════════ -->
<div class="row g-4">

    <!-- Gráfico 2: Heatmap horario -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom">
                <h6 class="mb-0">
                    <i class="fas fa-th me-2 text-info"></i>
                    Heatmap de Actividad Horaria
                </h6>
            </div>
            <div class="card-body p-3" style="min-height:280px; position:relative;">
                <div id="chart-heatmap" class="plotly-chart-container"></div>
                <div class="chart-loading" id="loading-heatmap">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráfico 3: Ranking por BiciParking -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom">
                <h6 class="mb-0">
                    <i class="fas fa-trophy me-2" style="color:#A31D31"></i>
                    Ranking por Ubicación
                </h6>
            </div>
            <div class="card-body p-3" style="min-height:280px; position:relative;">
                <div id="chart-ranking" class="plotly-chart-container"></div>
                <div class="chart-loading" id="loading-ranking">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div><!-- End fila inferior -->


<!-- ═══════════════════════════════════════════════════════════════
     JAVASCRIPT — Carga de datos y renderizado Plotly
     ═══════════════════════════════════════════════════════════════ -->
<script>
(function () {
    'use strict';

    // ── Config Plotly ──────────────────────────────────────────────────────
    const PLOTLY_CFG = { responsive: true, displayModeBar: false, locale: 'es' };

    // ── Helpers ────────────────────────────────────────────────────────────
    const fmt  = (n, dec = 0) => n == null ? '—' : Number(n).toLocaleString('es-ES', { minimumFractionDigits: dec, maximumFractionDigits: dec });
    const fmtP = (n) => n == null ? '—' : fmt(n, 1) + ' %';

    function showLoading(id, show) {
        const el = document.getElementById('loading-' + id);
        if (el) el.style.display = show ? 'flex' : 'none';
    }

    function showAlert(msg, type = 'danger') {
        const el = document.getElementById('an-alert');
        el.className = `alert alert-${type} mb-4`;
        el.innerHTML = `<i class="fas fa-circle-exclamation me-2"></i>${msg}`;
        el.classList.remove('d-none');
    }

    function hideAlert() {
        document.getElementById('an-alert').classList.add('d-none');
    }

    // ── KPIs ───────────────────────────────────────────────────────────────
    function renderKPIs(k) {
        document.getElementById('kpi-usos').textContent     = fmt(k.usos_totales);
        document.getElementById('kpi-usuarios').textContent = fmt(k.usuarios_activos);
        document.getElementById('kpi-registros').textContent= fmt(k.registros_nuevos);
        document.getElementById('kpi-reservas').textContent = fmt(k.reservas);
        document.getElementById('kpi-rotacion').textContent = fmt(k.rotacion, 2) + 'x';
        document.getElementById('kpi-conversion').textContent = fmtP(k.conversion_pct);
        document.getElementById('kpi-abandono').textContent   = fmtP(k.abandono_pct);
        document.getElementById('kpi-ocup-actual').textContent= fmtP(k.ocupacion_actual_pct);
        document.getElementById('kpi-ocup-media').textContent = 'Media período: ' + fmtP(k.ocupacion_media_pct);

        // Mantenimiento
        var mant = k.plazas_mantenimiento || 0;
        document.getElementById('kpi-mantenimiento').textContent = mant;
        var det = [];
        if (k.plazas_mant_bloqueadas) det.push(k.plazas_mant_bloqueadas + ' bloqueadas');
        if (k.plazas_mant_en_uso)     det.push(k.plazas_mant_en_uso + ' asignadas');
        document.getElementById('kpi-mant-detalle').textContent = det.length ? det.join(' · ') : 'sin plazas en mantenimiento';

        // Variación con color y flecha
        const varEl = document.getElementById('kpi-variacion');
        const v = k.variacion_pct;
        if (v == null) { varEl.textContent = '—'; return; }
        const arrow = v >= 0 ? '▲' : '▼';
        varEl.className = 'kpi-trend ' + (v >= 0 ? 'up' : 'down');
        varEl.textContent = `${arrow} ${Math.abs(v).toFixed(1)} % vs período anterior`;
    }

    // ── Insights automáticos ───────────────────────────────────────────────
    function renderInsights(k, ranking) {
        const list = document.getElementById('an-insights');
        const top  = ranking?.table?.[0];
        const insights = [];

        if (k.variacion_pct > 10)
            insights.push({ icon: 'fa-arrow-trend-up', color: 'text-success', text: `El uso creció un <strong>${k.variacion_pct}%</strong> respecto al período anterior.` });
        else if (k.variacion_pct < -10)
            insights.push({ icon: 'fa-arrow-trend-down', color: 'text-danger', text: `El uso bajó un <strong>${Math.abs(k.variacion_pct)}%</strong>. Analiza posibles causas.` });

        if (k.ocupacion_actual_pct > 80)
            insights.push({ icon: 'fa-exclamation-triangle', color: 'text-warning', text: `Ocupación actual alta (<strong>${k.ocupacion_actual_pct}%</strong>). Posible saturación.` });

        if (k.abandono_pct > 30)
            insights.push({ icon: 'fa-ban', color: 'text-danger', text: `Tasa de abandono elevada: <strong>${k.abandono_pct}%</strong> de reservas no se materializan.` });

        if (top)
            insights.push({ icon: 'fa-trophy', color: 'text-warning', text: `BiciParking más activo: <strong>${top.nombre}</strong> con ${fmt(top.usos)} usos (rotación ${fmt(top.rotacion, 2)}x).` });

        if (k.rotacion < 1)
            insights.push({ icon: 'fa-info-circle', color: 'text-info', text: `Rotación baja (<strong>${fmt(k.rotacion, 2)}x</strong>). Cada plaza se usó menos de una vez en el período.` });

        if (insights.length === 0)
            insights.push({ icon: 'fa-check-circle', color: 'text-success', text: 'Métricas dentro de rangos normales.' });

        list.innerHTML = insights.map(i => `
            <li class="d-flex align-items-start gap-2 py-2 border-bottom">
                <i class="fas ${i.icon} ${i.color} mt-1" style="font-size:1rem;flex-shrink:0"></i>
                <span class="small">${i.text}</span>
            </li>`).join('');
    }

    // ── Gráficos Plotly ────────────────────────────────────────────────────
    function renderCharts(data) {
        showLoading('evolucion', false);
        showLoading('heatmap',   false);
        showLoading('ranking',   false);

        Plotly.newPlot('chart-evolucion', data.evolucion.data, data.evolucion.layout, PLOTLY_CFG);
        Plotly.newPlot('chart-heatmap',   data.heatmap.data,   data.heatmap.layout,   PLOTLY_CFG);
        Plotly.newPlot('chart-ranking',   data.ranking.data,   data.ranking.layout,   PLOTLY_CFG);
    }

    // ── Carga principal ────────────────────────────────────────────────────
    async function cargarResumen(force = false) {
        hideAlert();
        showLoading('evolucion', true);
        showLoading('heatmap',   true);
        showLoading('ranking',   true);

        const desde = document.getElementById('an-fecha-desde').value;
        const hasta = document.getElementById('an-fecha-hasta').value;

        if (!desde || !hasta || desde > hasta) {
            showAlert('El rango de fechas no es válido.');
            ['evolucion','heatmap','ranking'].forEach(id => showLoading(id, false));
            return;
        }

        try {
            const url = `api/analytics/resumen_data.php?date_from=${desde}&date_to=${hasta}${force ? '&force=1' : ''}`;
            const res  = await fetch(url);
            const data = await res.json();

            if (data.error) {
                showAlert(`Error del servidor: ${data.error}`, 'danger');
                ['evolucion','heatmap','ranking'].forEach(id => showLoading(id, false));
                return;
            }

            renderKPIs(data.kpis);
            renderInsights(data.kpis, data.ranking);
            renderCharts(data);

            if (data._cache) {
                const ts = new Date(data.kpis.generado_en).toLocaleTimeString('es-ES');
                showAlert(`Datos desde caché (generados a las ${ts}). Usa "Regenerar" para actualizar.`, 'info');
            }
        } catch (err) {
            console.error(err);
            showAlert(`Error de red: ${err.message}`);
            ['evolucion','heatmap','ranking'].forEach(id => showLoading(id, false));
        }
    }

    // ── Tooltips (inicialización diferida, Bootstrap debe estar cargado) ──
    function initTooltips() {
        try {
            document.querySelectorAll('.an-tooltip').forEach(function(el) {
                var prev = bootstrap.Tooltip.getInstance(el);
                if (prev) prev.dispose();
                new bootstrap.Tooltip(el, { trigger: 'hover focus', html: false });
            });
        } catch(e) { /* Bootstrap no listo todavía */ }
    }

    // ── Eventos de botones (con null-guard para evitar TypeError) ──────────
    var btnAplicar = document.getElementById('an-btn-aplicar');
    var btnForce   = document.getElementById('an-btn-force');
    if (btnAplicar) btnAplicar.addEventListener('click', function() { cargarResumen(false); });
    if (btnForce)   btnForce.addEventListener('click',   function() { cargarResumen(true);  });

    // Atajos de período
    document.querySelectorAll('.an-periodo-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.an-periodo-btn').forEach(function(b) {
                b.classList.remove('active');
            });
            this.classList.add('active');
            var dias  = parseInt(this.dataset.dias);
            var hasta = new Date();
            var desde = new Date();
            desde.setDate(desde.getDate() - dias + 1);
            document.getElementById('an-fecha-hasta').value = hasta.toISOString().slice(0, 10);
            document.getElementById('an-fecha-desde').value = desde.toISOString().slice(0, 10);
            cargarResumen(false);
        });
    });

    // Redibujar gráficos al cambiar tamaño
    window.addEventListener('resize', function() {
        ['chart-evolucion','chart-heatmap','chart-ranking'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el && el.data) { try { Plotly.relayout(id, {}); } catch(e) {} }
        });
    });

    // ── Carga al activar el tab externo de Analítica ───────────────────────
    var tabBtn = document.getElementById('tab-analitica-btn');
    if (tabBtn) {
        tabBtn.addEventListener('shown.bs.tab', function() {
            initTooltips();
            cargarResumen(false);
        });
    }

    // ── window.load: Bootstrap ya cargado → tooltips + carga si tab activo ─
    // (window.load es diferente de DOMContentLoaded: siempre se dispara
    //  después de todos los scripts, incluso en páginas ya cargadas.)
    window.addEventListener('load', function() {
        initTooltips();
        var pane = document.getElementById('tab-analitica');
        if (pane && pane.classList.contains('active')) {
            cargarResumen(false);
        }
    });

})();
</script>

