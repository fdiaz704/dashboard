<?php /** views/comportamiento.php — Calidad de servicio desde perspectiva del usuario */ ?>

<!-- Filtros -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body py-3 px-4">
    <div class="d-flex flex-wrap gap-3 align-items-end">
      <div>
        <label class="form-label small fw-semibold mb-1" for="cmp-desde">Desde</label>
        <input type="date" class="form-control form-control-sm" id="cmp-desde" value="<?= date('Y-m-01') ?>">
      </div>
      <div>
        <label class="form-label small fw-semibold mb-1" for="cmp-hasta">Hasta</label>
        <input type="date" class="form-control form-control-sm" id="cmp-hasta" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="d-flex gap-1 align-self-end">
        <button class="btn btn-outline-secondary btn-sm cmp-periodo" data-dias="7">7d</button>
        <button class="btn btn-outline-secondary btn-sm cmp-periodo active" data-dias="30">30d</button>
        <button class="btn btn-outline-secondary btn-sm cmp-periodo" data-dias="90">90d</button>
      </div>
      <button class="btn btn-primary btn-sm align-self-end ms-auto" id="cmp-btn-aplicar">
        <i class="fas fa-user-check me-1"></i>Actualizar
      </button>
      <button class="btn btn-outline-secondary btn-sm align-self-end" id="cmp-btn-force">
        <i class="fas fa-rotate me-1"></i>Regenerar
      </button>
    </div>
  </div>
</div>

<div id="cmp-alert" class="alert d-none mb-4" role="alert"></div>

<!-- KPIs -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl">
    <div class="analytics-kpi-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <span class="kpi-label">Usuarios Únicos</span>
        <i class="fas fa-circle-info text-primary opacity-75 cmp-tt" style="cursor:help" data-bs-toggle="tooltip" data-bs-placement="top" title="Usuarios distintos que realizaron al menos una acción válida en el período."></i>
      </div>
      <div class="kpi-value mt-2" id="cmp-usuarios">—</div>
      <div style="color:#6b7280;font-size:.78rem">en el período</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="analytics-kpi-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <span class="kpi-label">Frecuencia Media</span>
        <i class="fas fa-circle-info text-info opacity-75 cmp-tt" style="cursor:help" data-bs-toggle="tooltip" data-bs-placement="top" title="Media de usos (aperturas) por usuario activo en el período. Indica fidelización."></i>
      </div>
      <div class="kpi-value mt-2" id="cmp-frecuencia">—</div>
      <div style="color:#6b7280;font-size:.78rem">usos / usuario</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="analytics-kpi-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <span class="kpi-label">Estancia Media</span>
        <i class="fas fa-circle-info text-success opacity-75 cmp-tt" style="cursor:help" data-bs-toggle="tooltip" data-bs-placement="top" title="Media de horas entre dos 'Registro con apertura' consecutivos en la misma plaza. Proxy de duración de estancia."></i>
      </div>
      <div class="kpi-value mt-2" id="cmp-estancia">—</div>
      <div style="color:#6b7280;font-size:.78rem">horas de media</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="analytics-kpi-card h-100" style="border-left:3px solid #A31D31">
      <div class="d-flex justify-content-between align-items-start">
        <span class="kpi-label">Estancias &gt;24h</span>
        <i class="fas fa-circle-info text-danger opacity-75 cmp-tt" style="cursor:help" data-bs-toggle="tooltip" data-bs-placement="top" title="% de sesiones con duración superior a 24h. Valores altos indican posibles bloqueos o uso indebido de plazas."></i>
      </div>
      <div class="kpi-value mt-2" id="cmp-largas" style="color:#A31D31">—</div>
      <div style="color:#6b7280;font-size:.78rem" id="cmp-largas-abs">del total de sesiones</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="analytics-kpi-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <span class="kpi-label">Tasa de Éxito</span>
        <i class="fas fa-circle-info text-success opacity-75 cmp-tt" style="cursor:help" data-bs-toggle="tooltip" data-bs-placement="top" title="% de usuarios activos que consiguieron realizar al menos una apertura exitosa."></i>
      </div>
      <div class="kpi-value mt-2" id="cmp-exito">—</div>
      <div style="color:#6b7280;font-size:.78rem">usuarios con apertura</div>
    </div>
  </div>
</div>

<!-- Gráficos centrales -->
<div class="row g-4 mb-4">
  <!-- Histograma de estancias -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="fas fa-chart-bar me-2 text-muted"></i>Distribución de Estancias</h6>
        <span class="badge" style="background:#A31D31;font-size:.7rem">&gt;24h = Alerta</span>
      </div>
      <div class="card-body p-3" style="min-height:320px;position:relative">
        <div id="chart-histo" style="width:100%;height:300px;"></div>
        <div class="chart-loading" id="cmp-load-histo">
          <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div>
        </div>
      </div>
    </div>
  </div>
  <!-- Embudo de uso -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white border-bottom">
        <h6 class="mb-0"><i class="fas fa-filter me-2" style="color:#A31D31"></i>Embudo de Uso</h6>
      </div>
      <div class="card-body p-3" style="min-height:320px;position:relative">
        <div id="chart-funnel" style="width:100%;height:300px;"></div>
        <div class="chart-loading" id="cmp-load-funnel">
          <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Tabla de fricción -->
<div class="card border-0 shadow-sm">
  <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
    <h6 class="mb-0">
      <i class="fas fa-triangle-exclamation me-2 text-warning"></i>Fricción — Estancias Largas por BiciParking
    </h6>
    <small class="text-muted">Sesiones &gt;24h detectadas en el período</small>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-sm mb-0 small">
        <thead class="table-light">
          <tr>
            <th class="ps-3">BiciParking</th>
            <th class="text-end">Estancias &gt;24h</th>
            <th class="text-end">Anomalías &gt;7d</th>
            <th class="text-center">Riesgo</th>
            <th>Última detección</th>
          </tr>
        </thead>
        <tbody id="cmp-friccion-body">
          <tr><td colspan="5" class="text-center text-muted py-3">
            <i class="fas fa-spinner fa-spin me-2"></i>Cargando...
          </td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function(){
'use strict';
var PCFG = {responsive:true,displayModeBar:false};
function fmtN(n,d){d=d||0;return n==null?'—':Number(n).toLocaleString('es-ES',{minimumFractionDigits:d,maximumFractionDigits:d});}
function fmtP(n){return n==null?'—':fmtN(n,1)+' %';}
function fmtH(h){if(h==null)return'—';if(h<1)return Math.round(h*60)+'min';if(h<24)return fmtN(h,1)+'h';return fmtN(h/24,1)+' días';}
function showAlert(m,t){var e=document.getElementById('cmp-alert');e.className='alert alert-'+(t||'danger')+' mb-4';e.innerHTML='<i class="fas fa-circle-exclamation me-2"></i>'+m;e.classList.remove('d-none');}
function hideAlert(){document.getElementById('cmp-alert').classList.add('d-none');}
function showLoad(id,on){var e=document.getElementById('cmp-load-'+id);if(e){if(on)e.classList.remove('d-none');else e.classList.add('d-none');}}

function renderKPIs(k){
    document.getElementById('cmp-usuarios').textContent  = fmtN(k.usuarios_unicos);
    document.getElementById('cmp-frecuencia').textContent= fmtN(k.frecuencia_media,2);
    document.getElementById('cmp-estancia').textContent  = fmtH(k.estancia_media_h);
    document.getElementById('cmp-largas').textContent    = fmtP(k.pct_largas_24h);
    document.getElementById('cmp-largas-abs').textContent= fmtN(k.total_sesiones)+' sesiones analizadas';
    document.getElementById('cmp-exito').textContent     = fmtP(k.tasa_exito_pct);
}

function renderCharts(data){
    showLoad('histo',false); showLoad('funnel',false);
    try { Plotly.newPlot('chart-histo',  data.histograma.data, data.histograma.layout, PCFG); } catch(e){}
    try { Plotly.newPlot('chart-funnel', data.funnel.data,     data.funnel.layout,     PCFG); } catch(e){}
}

function renderFriccion(rows){
    if(!rows||!rows.length){
        document.getElementById('cmp-friccion-body').innerHTML='<tr><td colspan="5" class="text-center text-muted py-3">Sin estancias largas detectadas en el período ✓</td></tr>';
        return;
    }
    var html = rows.map(function(r){
        var badge = r.anomalias > 0
            ? '<span class="badge bg-danger">Crítico</span>'
            : (r.largas > 3 ? '<span class="badge bg-warning text-dark">Moderado</span>'
                            : '<span class="badge bg-light text-dark border">Leve</span>');
        var ult = r.ultima ? r.ultima.slice(0,16).replace('T',' ') : '—';
        return '<tr>'
            +'<td class="ps-3 fw-semibold">'+r.nombre+'</td>'
            +'<td class="text-end fw-semibold" style="color:#A31D31">'+r.largas+'</td>'
            +'<td class="text-end text-danger">'+r.anomalias+'</td>'
            +'<td class="text-center">'+badge+'</td>'
            +'<td class="text-muted small">'+ult+'</td>'
            +'</tr>';
    }).join('');
    document.getElementById('cmp-friccion-body').innerHTML = html;
}

function initTooltips(){
    try{document.querySelectorAll('.cmp-tt').forEach(function(el){
        var p=bootstrap.Tooltip.getInstance(el);if(p)p.dispose();
        new bootstrap.Tooltip(el,{trigger:'hover focus',html:false});
    });}catch(e){}
}

function cargar(force){
    hideAlert();
    showLoad('histo',true); showLoad('funnel',true);
    var desde=document.getElementById('cmp-desde').value;
    var hasta=document.getElementById('cmp-hasta').value;
    if(!desde||!hasta||desde>hasta){showAlert('Rango de fechas inválido.');showLoad('histo',false);showLoad('funnel',false);return;}
    fetch('api/analytics/comportamiento_data.php?date_from='+desde+'&date_to='+hasta+(force?'&force=1':''))
        .then(function(r){return r.json();})
        .then(function(d){
            if(d.error){showAlert('Error: '+d.error);showLoad('histo',false);showLoad('funnel',false);return;}
            renderKPIs(d.kpis);
            renderCharts(d);
            renderFriccion(d.friccion);
            initTooltips();
            if(d._cache)showAlert('Datos desde caché. Usa "Regenerar" para actualizar.','info');
        })
        .catch(function(e){showAlert('Error red: '+e.message);showLoad('histo',false);showLoad('funnel',false);});
}

// Eventos
var bA=document.getElementById('cmp-btn-aplicar'),bF=document.getElementById('cmp-btn-force');
if(bA)bA.addEventListener('click',function(){cargar(false);});
if(bF)bF.addEventListener('click',function(){cargar(true);});
document.querySelectorAll('.cmp-periodo').forEach(function(b){
    b.addEventListener('click',function(){
        document.querySelectorAll('.cmp-periodo').forEach(function(x){x.classList.remove('active');});
        this.classList.add('active');
        var dias=parseInt(this.dataset.dias),h=new Date(),d=new Date();
        d.setDate(d.getDate()-dias+1);
        document.getElementById('cmp-hasta').value=h.toISOString().slice(0,10);
        document.getElementById('cmp-desde').value=d.toISOString().slice(0,10);
        cargar(false);
    });
});

// Activación por tab
var outerTab=document.getElementById('tab-analitica-btn');
var subTab=document.getElementById('sub-analitica-comportamiento-btn');
var _loaded=false;
function onShow(){if(!_loaded){_loaded=true;cargar(false);}}
if(outerTab)outerTab.addEventListener('shown.bs.tab',function(){
    var p=document.getElementById('sub-analitica-comportamiento');
    if(p&&p.classList.contains('show'))onShow();
});
if(subTab)subTab.addEventListener('shown.bs.tab',function(){onShow();});
window.addEventListener('load',function(){
    initTooltips();
    var p=document.getElementById('sub-analitica-comportamiento');
    if(p&&p.classList.contains('show'))cargar(false);
});
})();
</script>
