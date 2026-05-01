<?php
/**
 * views/rendimiento.php
 * Vista "Rendimiento" — Comparativa de eficiencia por BiciParking.
 * Se incluye dentro de index.php (tab-pane). Plotly.js ya cargado en <head>.
 */
?>

<!-- ═══════════════════════════════════════════════════════════════
     BARRA DE FILTROS
     ═══════════════════════════════════════════════════════════════ -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3 px-4">
        <div class="d-flex flex-wrap gap-3 align-items-end">
            <div>
                <label class="form-label small fw-semibold mb-1" for="rnd-fecha-desde">Desde</label>
                <input type="date" class="form-control form-control-sm" id="rnd-fecha-desde" value="<?= date('Y-m-01') ?>">
            </div>
            <div>
                <label class="form-label small fw-semibold mb-1" for="rnd-fecha-hasta">Hasta</label>
                <input type="date" class="form-control form-control-sm" id="rnd-fecha-hasta" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="d-flex gap-1 align-self-end">
                <button class="btn btn-outline-secondary btn-sm rnd-periodo-btn" data-dias="7">7d</button>
                <button class="btn btn-outline-secondary btn-sm rnd-periodo-btn active" data-dias="30">30d</button>
                <button class="btn btn-outline-secondary btn-sm rnd-periodo-btn" data-dias="90">90d</button>
            </div>
            <!-- Benchmark selector -->
            <div class="align-self-end">
                <label class="form-label small fw-semibold mb-1" for="rnd-benchmark">Benchmark</label>
                <select class="form-select form-select-sm" id="rnd-benchmark" style="min-width:180px">
                    <option value="red" selected>Toda la red</option>
                    <option value="top50">Top 50% capacidad</option>
                    <option value="low50">Bottom 50% capacidad</option>
                </select>
            </div>
            <button class="btn btn-primary btn-sm align-self-end ms-auto" id="rnd-btn-aplicar">
                <i class="fas fa-chart-scatter me-1"></i>Actualizar
            </button>
            <button class="btn btn-outline-secondary btn-sm align-self-end" id="rnd-btn-force" title="Regenerar caché">
                <i class="fas fa-rotate me-1"></i>Regenerar
            </button>
        </div>
    </div>
</div>

<div id="rnd-alert" class="alert d-none mb-4" role="alert"></div>

<!-- ═══════════════════════════════════════════════════════════════
     TARJETAS DE DIAGNÓSTICO
     ═══════════════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="analytics-kpi-card h-100" style="border-left:4px solid #ef4444">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="kpi-label">Saturados (&gt;85%)</span>
                <i class="fas fa-circle-info text-danger opacity-75 rnd-tt" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="Parkings con ocupación media superior al 85%. Riesgo de no poder absorber nueva demanda."></i>
            </div>
            <div class="kpi-value" id="rnd-saturados" style="color:#ef4444">—</div>
            <div style="color:#6b7280;font-size:.78rem" id="rnd-saturados-pct">de <span id="rnd-total">—</span> aparcamientos</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="analytics-kpi-card h-100" style="border-left:4px solid #6b7280">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="kpi-label">Infrautilizados (&lt;15%)</span>
                <i class="fas fa-circle-info text-secondary opacity-75 rnd-tt" style="cursor:help"
                   data-bs-toggle="tooltip" data-bs-placement="top"
                   title="Parkings con ocupación media inferior al 15%. Posible sobredimensionamiento o baja accesibilidad."></i>
            </div>
            <div class="kpi-value" id="rnd-infrautil" style="color:#6b7280">—</div>
            <div style="color:#6b7280;font-size:.78rem">ocupación &lt; 15 %</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="analytics-kpi-card h-100" style="border-left:4px solid #A31D31">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="kpi-label">MVP Eficiencia</span>
                <i class="fas fa-trophy" style="color:#A31D31;opacity:.7"></i>
            </div>
            <div class="kpi-value" id="rnd-mvp-rot" style="color:#A31D31">—</div>
            <div style="color:#6b7280;font-size:.78rem" id="rnd-mvp-nombre">mayor rotación del período</div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     GRÁFICO DISPERSIÓN + LEYENDA CUADRANTES
     ═══════════════════════════════════════════════════════════════ -->
<div class="row g-4 mb-4">

    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                <h6 class="mb-0">
                    <i class="fas fa-circle-nodes me-2" style="color:#A31D31"></i>
                    Mapa de Eficiencia — Ocupación vs. Rotación
                </h6>
                <small class="text-muted">Tamaño = Capacidad · Color = Rotación</small>
            </div>
            <div class="card-body p-3" style="min-height:380px;position:relative;">
                <div id="chart-scatter" style="width:100%;height:360px;"></div>
                <div class="chart-loading" id="rnd-loading-scatter">
                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom">
                <h6 class="mb-0"><i class="fas fa-th-large me-2 text-info"></i>Guía de Cuadrantes</h6>
            </div>
            <div class="card-body p-3 d-flex flex-column gap-3">
                <div class="rnd-quadrant q-alto">
                    <div class="fw-semibold small mb-1">
                        <i class="fas fa-rocket me-1 text-success"></i>Alto Rendimiento
                    </div>
                    <div class="text-muted" style="font-size:.8rem">Alta ocupación + Alta rotación.<br>Plaza muy demandada y bien gestionada.</div>
                </div>
                <div class="rnd-quadrant q-bloqueo">
                    <div class="fw-semibold small mb-1">
                        <i class="fas fa-lock me-1 text-danger"></i>Bloqueo
                    </div>
                    <div class="text-muted" style="font-size:.8rem">Alta ocupación + Baja rotación.<br>Las plazas están monopolizadas. Revisar estancias largas.</div>
                </div>
                <div class="rnd-quadrant q-margen">
                    <div class="fw-semibold small mb-1">
                        <i class="fas fa-arrow-up-right-dots me-1 text-primary"></i>Margen de Uso
                    </div>
                    <div class="text-muted" style="font-size:.8rem">Baja ocupación + Alta rotación.<br>Infraestructura eficiente, baja demanda global.</div>
                </div>
                <div class="rnd-quadrant q-infra">
                    <div class="fw-semibold small mb-1">
                        <i class="fas fa-battery-empty me-1 text-secondary"></i>Infrautilización
                    </div>
                    <div class="text-muted" style="font-size:.8rem">Baja ocupación + Baja rotación.<br>Poca demanda o mala accesibilidad. Revisar ubicación.</div>
                </div>

                <div class="mt-auto pt-2 border-top">
                    <div class="small text-muted mb-1">Medias de la red</div>
                    <div class="d-flex gap-3">
                        <span class="small">Ocup. media: <strong id="rnd-media-ocup">—</strong></span>
                        <span class="small">Rot. media: <strong id="rnd-media-rot">—</strong>x</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     TABLA DE DETALLE (ordenable)
     ═══════════════════════════════════════════════════════════════ -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="fas fa-table me-2 text-muted"></i>Detalle por BiciParking</h6>
        <input type="search" class="form-control form-control-sm" id="rnd-table-search"
               placeholder="Filtrar por nombre..." style="max-width:220px">
    </div>
    <div class="card-body p-0" style="position:relative;min-height:120px">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 small" id="rnd-tabla">
                <thead class="table-light">
                    <tr>
                        <th class="rnd-sortable ps-3" data-col="nombre">Nombre <i class="fas fa-sort text-muted ms-1 rnd-sort-icon"></i></th>
                        <th class="rnd-sortable text-end" data-col="capacidad">Plazas <i class="fas fa-sort text-muted ms-1 rnd-sort-icon"></i></th>
                        <th class="rnd-sortable text-end" data-col="ocup_media">Ocup. Media <i class="fas fa-sort text-muted ms-1 rnd-sort-icon"></i></th>
                        <th class="rnd-sortable text-end" data-col="ocup_actual">Ocup. Actual <i class="fas fa-sort text-muted ms-1 rnd-sort-icon"></i></th>
                        <th class="rnd-sortable text-end" data-col="rotacion" style="color:#A31D31">Rotación ↕ <i class="fas fa-sort text-muted ms-1 rnd-sort-icon"></i></th>
                        <th class="rnd-sortable text-end" data-col="usos">Usos <i class="fas fa-sort text-muted ms-1 rnd-sort-icon"></i></th>
                        <th class="rnd-sortable text-end" data-col="usuarios">Usuarios <i class="fas fa-sort text-muted ms-1 rnd-sort-icon"></i></th>
                        <th class="text-center">Acción Recomendada</th>
                        <th class="text-center"></th>
                    </tr>
                </thead>
                <tbody id="rnd-tabla-body">
                    <tr><td colspan="8" class="text-center text-muted py-4">
                        <i class="fas fa-spinner fa-spin me-2"></i>Cargando datos...
                    </td></tr>
                </tbody>
            </table>
        </div>
        <div class="chart-loading d-none" id="rnd-loading-tabla">
            <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div>
        </div>
    </div>
</div>

<!-- Estilos inline para los cuadrantes -->
<style>
.rnd-quadrant {
    padding: .75rem 1rem;
    border-radius: 8px;
    border-left: 4px solid transparent;
}
.q-alto    { background: rgba(34,197,94,.08);  border-color: #22c55e; }
.q-bloqueo { background: rgba(239,68,68,.08);  border-color: #ef4444; }
.q-margen  { background: rgba(37,99,235,.08);  border-color: #2563eb; }
.q-infra   { background: rgba(107,114,128,.08);border-color: #6b7280; }
.rnd-sortable { cursor:pointer; user-select:none; white-space:nowrap; }
.rnd-sortable:hover { background: #f8f9fa; }
</style>

<!-- ═══════════════════════════════════════════════════════════════
     JAVASCRIPT
     ═══════════════════════════════════════════════════════════════ -->
<script>
(function () {
    'use strict';

    var PLOTLY_CFG = { responsive: true, displayModeBar: false };
    var _datos     = [];   // caché local del array tabla
    var _sortCol   = 'rotacion';
    var _sortAsc   = false;

    // ── Helpers ────────────────────────────────────────────────────────────
    function fmtN(n, d) { d = d||0; return n==null?'—':Number(n).toLocaleString('es-ES',{minimumFractionDigits:d,maximumFractionDigits:d}); }
    function fmtP(n)    { return n==null?'—':fmtN(n,1)+' %'; }

    function showAlert(msg, type) {
        var el = document.getElementById('rnd-alert');
        el.className = 'alert alert-'+(type||'danger')+' mb-4';
        el.innerHTML = '<i class="fas fa-circle-exclamation me-2"></i>'+msg;
        el.classList.remove('d-none');
    }
    function hideAlert() { document.getElementById('rnd-alert').classList.add('d-none'); }
    function showLoad(id, on) {
        var el = document.getElementById('rnd-loading-'+id);
        if (el) { if(on) el.classList.remove('d-none'); else el.classList.add('d-none'); }
    }

    // ── Diagnóstico ────────────────────────────────────────────────────────
    function renderDiag(d) {
        document.getElementById('rnd-saturados').textContent = d.saturados;
        document.getElementById('rnd-infrautil').textContent  = d.infrautil;
        document.getElementById('rnd-total').textContent      = d.total_parkings;
        if (d.mvp) {
            document.getElementById('rnd-mvp-rot').textContent    = fmtN(d.mvp.rotacion,2)+'x';
            document.getElementById('rnd-mvp-nombre').textContent = d.mvp.nombre;
        }
    }

    // ── Scatter ────────────────────────────────────────────────────────────
    function renderScatter(s) {
        showLoad('scatter', false);
        try {
            Plotly.newPlot('chart-scatter', s.data, s.layout, PLOTLY_CFG);
        } catch(e) { console.error('Scatter error', e); }
        if (s.medias) {
            document.getElementById('rnd-media-ocup').textContent = fmtP(s.medias.ocup);
            document.getElementById('rnd-media-rot').textContent  = fmtN(s.medias.rot,2);
        }
    }

    // ── Tabla ──────────────────────────────────────────────────────────────
    var BADGE_CLASS = { warning:'bg-warning text-dark', success:'bg-success text-white',
                        secondary:'bg-secondary text-white', danger:'bg-danger text-white',
                        light:'bg-light text-dark border' };

    function renderTabla(rows) {
        var q    = (document.getElementById('rnd-table-search').value||'').toLowerCase();
        var data = rows.filter(function(r){ return !q || r.nombre.toLowerCase().includes(q); });

        // Ordenar
        data.sort(function(a, b) {
            var av = a[_sortCol], bv = b[_sortCol];
            if (typeof av === 'string') av = av.toLowerCase();
            if (typeof bv === 'string') bv = bv.toLowerCase();
            if (av < bv) return _sortAsc ? -1 :  1;
            if (av > bv) return _sortAsc ?  1 : -1;
            return 0;
        });

        var html = data.length === 0
            ? '<tr><td colspan="9" class="text-center text-muted py-3">Sin datos</td></tr>'
            : data.map(function(r) {
                var bc   = BADGE_CLASS[r.badge.clase] || 'bg-light text-dark border';
                var bOcup = r.ocup_media > 80 ? ' fw-semibold text-danger' : (r.ocup_media < 15 ? ' text-secondary' : '');
                var bRot  = r.rotacion >= 2 ? ' fw-semibold text-success' : (r.rotacion < 0.5 ? ' text-secondary' : '');
                var pid   = r.parking_id || '';
                var btnDet = pid
                    ? '<button class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="irADetalleParking(\''+pid+'\',\''+r.nombre.replace(/\'/g,"\'")+'\')"><i class="fas fa-magnifying-glass"></i></button>'
                    : '';
                return '<tr>'
                    + '<td class="ps-3 fw-semibold">'+r.nombre+'</td>'
                    + '<td class="text-end">'+fmtN(r.capacidad)+'</td>'
                    + '<td class="text-end'+bOcup+'">'+fmtP(r.ocup_media)+'</td>'
                    + '<td class="text-end">'+fmtP(r.ocup_actual)+'</td>'
                    + '<td class="text-end'+bRot+'" style="color:#A31D31;font-weight:600">'+fmtN(r.rotacion,2)+'x</td>'
                    + '<td class="text-end">'+fmtN(r.usos)+'</td>'
                    + '<td class="text-end">'+fmtN(r.usuarios)+'</td>'
                    + '<td class="text-center"><span class="badge rounded-pill '+bc+'">'+r.badge.label+'</span></td>'
                    + '<td class="text-center">'+btnDet+'</td>'
                    + '</tr>';
            }).join('');

        document.getElementById('rnd-tabla-body').innerHTML = html;
    }

    function actualizarOrden(col) {
        if (_sortCol === col) { _sortAsc = !_sortAsc; }
        else { _sortCol = col; _sortAsc = col === 'nombre'; }
        // Iconos de cabecera
        document.querySelectorAll('.rnd-sort-icon').forEach(function(ic) {
            ic.className = 'fas fa-sort text-muted ms-1 rnd-sort-icon';
        });
        var th = document.querySelector('.rnd-sortable[data-col="'+col+'"] .rnd-sort-icon');
        if (th) th.className = 'fas fa-sort-'+ (_sortAsc?'up':'down') +' ms-1 rnd-sort-icon' + (col==='rotacion'?' text-danger':' text-primary');
        renderTabla(_datos);
    }

    // ── Carga principal ────────────────────────────────────────────────────
    function cargarRendimiento(force) {
        hideAlert();
        showLoad('scatter', true);

        var desde = document.getElementById('rnd-fecha-desde').value;
        var hasta = document.getElementById('rnd-fecha-hasta').value;
        if (!desde || !hasta || desde > hasta) {
            showAlert('El rango de fechas no es válido.'); showLoad('scatter', false); return;
        }

        var url = 'api/analytics/rendimiento_data.php?date_from='+desde+'&date_to='+hasta+(force?'&force=1':'');
        fetch(url)
            .then(function(r){ return r.json(); })
            .then(function(data) {
                if (data.error) { showAlert('Error: '+data.error); showLoad('scatter',false); return; }
                renderDiag(data.diagnostico);
                renderScatter(data.scatter);
                _datos = data.tabla || [];
                _sortCol = 'rotacion'; _sortAsc = false;
                actualizarOrden('rotacion');  // aplica orden inicial DESC por rotación
                if (data._cache) showAlert('Datos desde caché. Usa "Regenerar" para actualizar.','info');
                initTooltips();
            })
            .catch(function(e){ showAlert('Error de red: '+e.message); showLoad('scatter',false); });
    }

    // ── Tooltips ───────────────────────────────────────────────────────────
    function initTooltips() {
        try {
            document.querySelectorAll('.rnd-tt').forEach(function(el) {
                var p = bootstrap.Tooltip.getInstance(el);
                if (p) p.dispose();
                new bootstrap.Tooltip(el, { trigger:'hover focus', html:false });
            });
        } catch(e) {}
    }

    // ── Eventos ────────────────────────────────────────────────────────────
    var btnA = document.getElementById('rnd-btn-aplicar');
    var btnF = document.getElementById('rnd-btn-force');
    if (btnA) btnA.addEventListener('click', function(){ cargarRendimiento(false); });
    if (btnF) btnF.addEventListener('click', function(){ cargarRendimiento(true);  });

    document.querySelectorAll('.rnd-periodo-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.rnd-periodo-btn').forEach(function(b){ b.classList.remove('active'); });
            this.classList.add('active');
            var dias  = parseInt(this.dataset.dias);
            var hasta = new Date(), desde = new Date();
            desde.setDate(desde.getDate() - dias + 1);
            document.getElementById('rnd-fecha-hasta').value = hasta.toISOString().slice(0,10);
            document.getElementById('rnd-fecha-desde').value = desde.toISOString().slice(0,10);
            cargarRendimiento(false);
        });
    });

    // Columnas ordenables
    document.querySelectorAll('.rnd-sortable').forEach(function(th) {
        th.addEventListener('click', function(){ actualizarOrden(this.dataset.col); });
    });

    // Búsqueda en tabla
    var searchInput = document.getElementById('rnd-table-search');
    if (searchInput) searchInput.addEventListener('input', function(){ renderTabla(_datos); });

    // Activación via tab
    var tabBtn = document.getElementById('tab-analitica-btn');
    var subBtn = document.getElementById('sub-analitica-rendimiento-btn');
    function onTabActive() { if (_datos.length === 0) cargarRendimiento(false); }
    if (tabBtn) tabBtn.addEventListener('shown.bs.tab', function(){
        var pane = document.getElementById('sub-analitica-rendimiento');
        if (pane && pane.classList.contains('show')) onTabActive();
    });
    if (subBtn) subBtn.addEventListener('shown.bs.tab', function(){ onTabActive(); });

    window.addEventListener('load', function(){
        initTooltips();
        var pane = document.getElementById('sub-analitica-rendimiento');
        if (pane && pane.classList.contains('show')) cargarRendimiento(false);
    });

})();
</script>
