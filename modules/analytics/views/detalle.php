<?php
/**
 * views/detalle.php — Ficha técnica individual de BiciParking.
 * Se carga la lista de parkings al mostrar el tab, luego el usuario selecciona uno.
 * Navegación cruzada: window.anDetalleParking = {id, nombre} lo pre-selecciona.
 */
?>
<!-- Cabecera de selección -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body py-3 px-4">
    <div class="d-flex flex-wrap gap-3 align-items-end">
      <div style="min-width:280px;flex:1">
        <label class="form-label small fw-semibold mb-1" for="dtl-selector">BiciParking</label>
        <select class="form-select form-select-sm" id="dtl-selector">
          <option value="">— Selecciona un aparcamiento —</option>
        </select>
      </div>
      <div>
        <label class="form-label small fw-semibold mb-1" for="dtl-desde">Desde</label>
        <input type="date" class="form-control form-control-sm" id="dtl-desde" value="<?= date('Y-m-01') ?>">
      </div>
      <div>
        <label class="form-label small fw-semibold mb-1" for="dtl-hasta">Hasta</label>
        <input type="date" class="form-control form-control-sm" id="dtl-hasta" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="d-flex gap-1 align-self-end">
        <button class="btn btn-outline-secondary btn-sm dtl-periodo" data-dias="7">7d</button>
        <button class="btn btn-outline-secondary btn-sm dtl-periodo active" data-dias="30">30d</button>
        <button class="btn btn-outline-secondary btn-sm dtl-periodo" data-dias="90">90d</button>
      </div>
      <button class="btn btn-primary btn-sm align-self-end" id="dtl-btn-cargar">
        <i class="fas fa-magnifying-glass me-1"></i>Analizar
      </button>
      <button class="btn btn-outline-secondary btn-sm align-self-end" id="dtl-btn-force">
        <i class="fas fa-rotate me-1"></i>Regenerar
      </button>
    </div>
  </div>
</div>

<div id="dtl-alert" class="alert d-none mb-4" role="alert"></div>

<!-- Placeholder vacío -->
<div id="dtl-empty" class="text-center py-5 text-muted">
  <i class="fas fa-warehouse fa-3x mb-3 opacity-25"></i>
  <h5>Selecciona un BiciParking</h5>
  <p class="small">Elige un aparcamiento en el selector superior para ver su ficha técnica completa.</p>
</div>

<!-- Contenido (oculto hasta selección) -->
<div id="dtl-content" class="d-none">

  <!-- Bloque identidad -->
  <div class="card border-0 shadow-sm mb-4" id="dtl-ficha-card">
    <div class="card-body px-4 py-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1 fw-bold" id="dtl-nombre">—</h4>
          <div class="d-flex gap-3 text-muted small flex-wrap">
            <span><i class="fas fa-hashtag me-1"></i>ID: <strong id="dtl-id">—</strong></span>
            <span><i class="fas fa-warehouse me-1"></i>Capacidad: <strong id="dtl-cap">—</strong> plazas</span>
            <span><i class="fas fa-screwdriver-wrench me-1"></i>Mantenimiento: <strong id="dtl-mant">—</strong></span>
            <span><i class="fas fa-clock me-1"></i>Última actividad: <strong id="dtl-ult">—</strong></span>
          </div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <div>
            <div class="small text-muted mb-1">Ocupación actual</div>
            <div class="fw-bold fs-5" id="dtl-ocup-pct">—</div>
          </div>
          <span id="dtl-estado-badge" class="badge fs-6 px-3 py-2">—</span>
        </div>
      </div>
    </div>
  </div>

  <!-- KPIs -->
  <div class="row g-3 mb-4" id="dtl-kpi-row">
    <?php
    $dtl_kpis = [
      ['id'=>'dtl-usos',      'label'=>'Usos Totales',    'sub'=>'',             'color'=>'text-primary',   'tt'=>'Total de usos válidos en este parking (aperturas con y sin reserva).'],
      ['id'=>'dtl-variacion', 'label'=>'Variación',       'sub'=>'vs período ant.','color'=>'',             'tt'=>'Variación porcentual de usos frente al período inmediatamente anterior de la misma duración.'],
      ['id'=>'dtl-rotacion',  'label'=>'Rotación',        'sub'=>'usos/plaza',   'color'=>'text-success',   'tt'=>'Número de veces que se ha utilizado cada plaza en promedio.'],
      ['id'=>'dtl-usuarios',  'label'=>'Usuarios Únicos', 'sub'=>'en período',   'color'=>'text-info',      'tt'=>'Cantidad de usuarios diferentes que han utilizado este aparcamiento.'],
      ['id'=>'dtl-registros', 'label'=>'Nuevos Reg.',     'sub'=>'1ª apertura',  'color'=>'',               'tt'=>'Cantidad de primeras aperturas (Registro con apertura) en este punto.'],
      ['id'=>'dtl-reservas',  'label'=>'Reservas',        'sub'=>'',             'color'=>'text-secondary', 'tt'=>'Cantidad total de reservas previas de plaza registradas.'],
      ['id'=>'dtl-conv',      'label'=>'Conversión',      'sub'=>'reservas→uso', 'color'=>'text-success',   'tt'=>'Porcentaje de reservas que terminaron en una apertura real y validada.'],
      ['id'=>'dtl-aband',     'label'=>'Abandono',        'sub'=>'reservas sin uso','color'=>'text-danger', 'tt'=>'Porcentaje de reservas que caducaron o se cancelaron sin realizar apertura.'],
      ['id'=>'dtl-percentil', 'label'=>'Percentil Red',   'sub'=>'en rotación',  'color'=>'',               'tt'=>'Posición de este aparcamiento respecto al resto. Top 10% indica muy alta rotación.'],
    ];
    foreach ($dtl_kpis as $kp):
    ?>
    <div class="col-6 col-sm-4 col-xl">
      <div class="analytics-kpi-card h-100">
        <div class="d-flex justify-content-between align-items-start">
          <span class="kpi-label"><?= $kp['label'] ?></span>
          <i class="fas fa-circle-info text-muted opacity-75 dtl-tt" style="cursor:help" data-bs-toggle="tooltip" data-bs-placement="top" title="<?= htmlspecialchars($kp['tt']) ?>"></i>
        </div>
        <div class="kpi-value mt-2 <?= $kp['color'] ?>" id="<?= $kp['id'] ?>">—</div>
        <div style="color:#6b7280;font-size:.78rem"><?= $kp['sub'] ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Fila 1: Evolución + Heatmap -->
  <div class="row g-4 mb-4">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white border-bottom">
          <h6 class="mb-0"><i class="fas fa-chart-line me-2" style="color:#A31D31"></i>Evolución de Usos</h6>
        </div>
        <div class="card-body p-3" style="min-height:280px;position:relative">
          <div id="dtl-chart-evo" style="width:100%;height:260px;"></div>
          <div class="chart-loading" id="dtl-load-evo"><div class="spinner-border text-primary" role="status"></div></div>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white border-bottom">
          <h6 class="mb-0"><i class="fas fa-th me-2 text-info"></i>Heatmap Horario</h6>
        </div>
        <div class="card-body p-3" style="min-height:280px;position:relative">
          <div id="dtl-chart-heat" style="width:100%;height:260px;"></div>
          <div class="chart-loading" id="dtl-load-heat"><div class="spinner-border text-primary" role="status"></div></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Fila 2: Scatter contexto (ocupación total) -->
  <div class="row g-4 mb-4">
    <div class="col-12">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
          <h6 class="mb-0"><i class="fas fa-circle-nodes me-2" style="color:#A31D31"></i>Posición en la Red — Ocupación vs. Rotación</h6>
          <small class="text-muted">★ = este parking · ● = resto de la red</small>
        </div>
        <div class="card-body p-3" style="min-height:320px;position:relative">
          <div id="dtl-chart-scatter" style="width:100%;height:300px;"></div>
          <div class="chart-loading" id="dtl-load-scatter"><div class="spinner-border text-primary" role="status"></div></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Log de últimos eventos -->
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
      <h6 class="mb-0"><i class="fas fa-list-check me-2 text-muted"></i>Últimos 20 Eventos</h6>
      <span class="badge bg-light text-dark border small" id="dtl-log-ts">—</span>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 small">
          <thead class="table-light">
            <tr>
              <th class="ps-3">Fecha / Hora</th>
              <th>Acción</th>
              <th>Usuario</th>
              <th class="text-center">Plaza</th>
              <th class="text-center">Tipo</th>
            </tr>
          </thead>
          <tbody id="dtl-log-body">
            <tr><td colspan="5" class="text-center text-muted py-3">
              <i class="fas fa-spinner fa-spin me-2"></i>Cargando...
            </td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div><!-- /dtl-content -->

<script>
(function(){
'use strict';
var PCFG={responsive:true,displayModeBar:false};
var _parkings=[];

function fmtN(n,d){d=d||0;return n==null?'—':Number(n).toLocaleString('es-ES',{minimumFractionDigits:d,maximumFractionDigits:d});}
function fmtP(n){return n==null?'—':fmtN(n,1)+' %';}
function showAlert(m,t){var e=document.getElementById('dtl-alert');e.className='alert alert-'+(t||'danger')+' mb-4';e.innerHTML='<i class="fas fa-circle-exclamation me-2"></i>'+m;e.classList.remove('d-none');}
function hideAlert(){document.getElementById('dtl-alert').classList.add('d-none');}
function showLoad(id,on){var e=document.getElementById('dtl-load-'+id);if(e){if(on)e.classList.remove('d-none');else e.classList.add('d-none');}}
function setLoading(on){['evo','heat','scatter'].forEach(function(id){showLoad(id,on);});}

// Cargar lista de parkings
function cargarSelectParkings(){
    fetch('api/get_aparcabicis.php')
        .then(function(r){return r.json();})
        .then(function(data){
            var arr = Array.isArray(data)?data:(data.aparcabicis||data.data||[]);
            _parkings = arr;
            var sel=document.getElementById('dtl-selector');
            sel.innerHTML='<option value="">— Selecciona un aparcamiento —</option>';
            arr.forEach(function(p){
                var o=document.createElement('option');
                o.value=p.apbi_id||(p.id);
                o.textContent=(p.apbi_description||p.nombre||'Parking '+o.value);
                sel.appendChild(o);
            });
            // ¿Navegación cruzada?
            if(window.anDetalleParking){
                sel.value=window.anDetalleParking.id;
                window.anDetalleParking=null;
                cargar(false);
            }
        })
        .catch(function(){/* Silencioso: la lista se carga al abrir el tab */});
}

// Renderizar ficha
function renderFicha(f){
    document.getElementById('dtl-nombre').textContent  = f.nombre;
    document.getElementById('dtl-id').textContent      = f.id;
    document.getElementById('dtl-cap').textContent     = fmtN(f.capacidad);
    document.getElementById('dtl-mant').textContent    = f.en_mant+' plazas';
    document.getElementById('dtl-ocup-pct').textContent= fmtP(f.ocup_pct);
    var ult = f.ult_actividad ? f.ult_actividad.slice(0,16).replace('T',' ') : '—';
    document.getElementById('dtl-ult').textContent = ult;
    var badge=document.getElementById('dtl-estado-badge');
    var map={Online:'bg-success',Alerta:'bg-warning text-dark',Offline:'bg-secondary',Mantenimiento:'bg-warning text-dark'};
    badge.className='badge fs-6 px-3 py-2 '+(map[f.estado]||'bg-secondary');
    badge.textContent=f.estado;
}

// Renderizar KPIs
function renderKPIs(k){
    document.getElementById('dtl-usos').textContent      = fmtN(k.usos);
    document.getElementById('dtl-rotacion').textContent  = fmtN(k.rotacion,2)+'x';
    document.getElementById('dtl-usuarios').textContent  = fmtN(k.usuarios);
    document.getElementById('dtl-registros').textContent = fmtN(k.registros);
    document.getElementById('dtl-reservas').textContent  = fmtN(k.reservas);
    document.getElementById('dtl-conv').textContent      = fmtP(k.conv);
    document.getElementById('dtl-aband').textContent     = fmtP(k.aband);
    var pct=k.percentil_rotacion;
    document.getElementById('dtl-percentil').textContent = pct!=null?'Top '+pct+'%':'—';
    var varEl=document.getElementById('dtl-variacion');
    if(k.variacion==null){varEl.textContent='—';}
    else{var ar=k.variacion>=0?'▲':'▼';varEl.className='kpi-value mt-2 '+(k.variacion>=0?'text-success':'text-danger');varEl.textContent=ar+' '+Math.abs(k.variacion).toFixed(1)+' %';}
}

// Renderizar gráficos
function renderCharts(data){
    setLoading(false);
    try{Plotly.newPlot('dtl-chart-evo',    data.evolucion.data,   data.evolucion.layout,   PCFG);}catch(e){}
    try{Plotly.newPlot('dtl-chart-heat',   data.heatmap.data,     data.heatmap.layout,     PCFG);}catch(e){}
    try{Plotly.newPlot('dtl-chart-scatter',data.scatter_ctx.data, data.scatter_ctx.layout, PCFG);}catch(e){}
}

// Renderizar log
function renderLog(log){
    var ACCION_TIPO={
        'Registro con apertura':'<span class="badge bg-primary">1ª Apertura</span>',
        'Apertura simple':'<span class="badge bg-success">Apertura</span>',
        'Reserva de plaza':'<span class="badge bg-info text-dark">Reserva</span>',
    };
    if(!log||!log.length){
        document.getElementById('dtl-log-body').innerHTML='<tr><td colspan="5" class="text-center text-muted py-3">Sin eventos recientes</td></tr>';
        return;
    }
    document.getElementById('dtl-log-ts').textContent='Actualizado '+new Date().toLocaleTimeString('es-ES');
    var html=log.map(function(e){
        var tipo=ACCION_TIPO[e.accion]||('<span class="badge bg-light text-dark border">'+e.accion+'</span>');
        var fecha=e.fecha?e.fecha.slice(0,16).replace('T',' '):'—';
        return '<tr>'
            +'<td class="ps-3 text-muted small">'+fecha+'</td>'
            +'<td>'+e.accion+'</td>'
            +'<td class="text-muted small">'+e.usuario+'</td>'
            +'<td class="text-center">'+e.plaza+'</td>'
            +'<td class="text-center">'+tipo+'</td>'
            +'</tr>';
    }).join('');
    document.getElementById('dtl-log-body').innerHTML=html;
}

function initTooltips(){
    try{document.querySelectorAll('.dtl-tt').forEach(function(el){
        var p=bootstrap.Tooltip.getInstance(el);if(p)p.dispose();
        new bootstrap.Tooltip(el,{trigger:'hover focus',html:false});
    });}catch(e){}
}

// Carga principal
function cargar(force){
    var pid=document.getElementById('dtl-selector').value;
    if(!pid){showAlert('Selecciona un aparcamiento primero.','warning');return;}
    hideAlert();
    document.getElementById('dtl-empty').classList.add('d-none');
    document.getElementById('dtl-content').classList.remove('d-none');
    setLoading(true);
    var desde=document.getElementById('dtl-desde').value;
    var hasta=document.getElementById('dtl-hasta').value;
    if(!desde||!hasta||desde>hasta){showAlert('Rango de fechas inválido.');setLoading(false);return;}
    var url='api/analytics/detalle_data.php?parking_id='+pid+'&date_from='+desde+'&date_to='+hasta+(force?'&force=1':'');
    fetch(url)
        .then(function(r){return r.json();})
        .then(function(d){
            if(d.error){showAlert('Error: '+d.error);setLoading(false);return;}
            renderFicha(d.ficha);
            renderKPIs(d.kpis);
            renderCharts(d);
            renderLog(d.log);
            initTooltips();
            if(d._cache)showAlert('Datos desde caché. Usa "Regenerar" para actualizar.','info');
        })
        .catch(function(e){showAlert('Error de red: '+e.message);setLoading(false);});
}

// Eventos
var bC=document.getElementById('dtl-btn-cargar'),bF=document.getElementById('dtl-btn-force');
if(bC)bC.addEventListener('click',function(){cargar(false);});
if(bF)bF.addEventListener('click',function(){cargar(true);});
document.getElementById('dtl-selector').addEventListener('change',function(){if(this.value)cargar(false);});
document.querySelectorAll('.dtl-periodo').forEach(function(b){
    b.addEventListener('click',function(){
        document.querySelectorAll('.dtl-periodo').forEach(function(x){x.classList.remove('active');});
        this.classList.add('active');
        var dias=parseInt(this.dataset.dias),h=new Date(),d=new Date();
        d.setDate(d.getDate()-dias+1);
        document.getElementById('dtl-hasta').value=h.toISOString().slice(0,10);
        document.getElementById('dtl-desde').value=d.toISOString().slice(0,10);
        if(document.getElementById('dtl-selector').value)cargar(false);
    });
});

// Activación por tab — cargar lista al mostrar
var subBtn=document.getElementById('sub-analitica-detalle-btn');
var outerBtn=document.getElementById('tab-analitica-btn');
var _listaCargada=false;
function onTabShow(){
    if(!_listaCargada){_listaCargada=true;cargarSelectParkings();}
    // Navegación cruzada post-carga
    else if(window.anDetalleParking){
        document.getElementById('dtl-selector').value=window.anDetalleParking.id;
        window.anDetalleParking=null;
        cargar(false);
    }
}
if(subBtn)subBtn.addEventListener('shown.bs.tab',function(){onTabShow();});
if(outerBtn)outerBtn.addEventListener('shown.bs.tab',function(){
    var p=document.getElementById('sub-analitica-detalle');
    if(p&&p.classList.contains('show'))onTabShow();
});
window.addEventListener('load',function(){
    initTooltips();
    var p=document.getElementById('sub-analitica-detalle');
    if(p&&p.classList.contains('show'))onTabShow();
});

// API pública: navegar a detalle desde otra pestaña
window.irADetalleParking=function(id,nombre){
    window.anDetalleParking={id:id,nombre:nombre};
    var btn=document.getElementById('sub-analitica-detalle-btn');
    if(btn){btn.click();}
};

})();
</script>
