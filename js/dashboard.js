/**
 * Dashboard Aparcabicis - Logic
 */

let currentApbiId = null;
let eventSource = null;

$(document).ready(function() {
    // Initial Load
    loadAparcabicis();
    
    // Start SSE connection
    initSSE();

    // Event Delegation for Sidebar Items
    $('#lista-aparcabicis').on('click', '.aparcabicis-item', function() {
        const id = $(this).data('id');
        const name = $(this).find('.apbi-name').text();
        const address = $(this).find('.apbi-address').text();
        
        currentApbiId = id;

        // Update selection visual state
        $('.aparcabicis-item').removeClass('bg-primary-subtle border-primary').addClass('border-transparent');
        $(this).removeClass('border-transparent').addClass('bg-primary-subtle border-primary');
        
        // Load details
        loadPlazas(id, name, address);
    });
});

/**
 * Initialize Server-Sent Events
 */
function initSSE() {
    if (!!window.EventSource) {
        eventSource = new EventSource('api/sse_updates.php');

        eventSource.onmessage = function(e) {
            const data = JSON.parse(e.data);
            
            // 1. Update Sidebar Counters
            if (data.aparcabicis && data.aparcabicis.length > 0) {
                updateSidebarCounters(data.aparcabicis);
            }

            // 2. Update Plazas if we are viewing one
            if (data.plazas && data.plazas.length > 0) {
                updatePlazasUI(data.plazas);
            }
        };

        eventSource.onerror = function(e) {
            console.log("SSE Connection Error. Reconnecting...");
            // Browser automatically reconnects usually, but we can handle specific errors here
        };
    } else {
        console.warn("SSE not supported by this browser.");
    }
}

/**
 * Update the counters in the sidebar list
 */
function updateSidebarCounters(aparcabicisData) {
    aparcabicisData.forEach(item => {
        const el = $(`.aparcabicis-item[data-id="${item.apbi_id}"]`);
        if (el.length) {
            el.find('.count-libres').text(item.libres + ' L');
            el.find('.count-reservadas').text(item.reservadas + ' R');
            el.find('.count-ocupadas').text(item.ocupadas + ' O');
        }
    });
}

/**
 * Update the cards in the main view if they are currently displayed
 */
function updatePlazasUI(plazasData) {
    // Check if we are viewing a station
    if (!currentApbiId) return;

    // Filter updates for current station
    const relevantUpdates = plazasData.filter(p => p.apbi_id == currentApbiId);

    if (relevantUpdates.length > 0) {
        relevantUpdates.forEach(plaza => {
            // Find the card for this plaza
            const card = $(`.plaza-card[data-plaza-id="${plaza.id}"]`);
            if (card.length) {
                updateCardVisuals(card, plaza);
            }
        });
        
        recountHeaderFromDOM();
    }
}

function updateCardVisuals(card, plaza) {
    // 0=Libre, 1=Reservada, 2=Ocupada, 3=Bloqueada
    let statusClass = '';
    let statusLabel = '';
    let statusIcon = '';
    
    // Remove old bg classes
    const badge = card.find('.status-badge');
    badge.removeClass('bg-success bg-warning bg-danger bg-secondary');

    switch(plaza.status) {
        case 0:
            statusClass = 'bg-success';
            statusLabel = 'Libre';
            statusIcon = 'fa-check';
            break;
        case 1:
            statusClass = 'bg-warning text-dark';
            statusLabel = 'Reservada';
            statusIcon = 'fa-clock';
            break;
        case 2:
            statusClass = 'bg-danger';
            statusLabel = 'Ocupada';
            statusIcon = 'fa-bicycle';
            break;
        default:
            statusClass = 'bg-secondary';
            statusLabel = 'Bloq/Desc';
            statusIcon = 'fa-ban';
    }

    badge.addClass(statusClass);
    badge.html(`<i class="fa-solid ${statusIcon} me-1"></i> ${statusLabel}`);

    // Update User
    const usuarioDiv = card.find('.plaza-usuario');
    const usuarioText = plaza.usuario ? plaza.usuario : '--';
    usuarioDiv.text(usuarioText);
    usuarioDiv.attr('title', plaza.usuario || '');

    // Update Buttons visibility
    const btnLiberar = card.find('.btn-liberar');
    if (plaza.status === 0) {
        btnLiberar.prop('disabled', true).addClass('disabled btn-light').removeClass('btn-secondary');
    } else {
        btnLiberar.prop('disabled', false).removeClass('disabled btn-light').addClass('btn-secondary');
    }
}

function recountHeaderFromDOM() {
    let libres = $('.plaza-card .status-badge.bg-success').length;
    let reservadas = $('.plaza-card .status-badge.bg-warning').length;
    let ocupadas = $('.plaza-card .status-badge.bg-danger').length;

    $('#count-free').text(libres);
    $('#count-reserved').text(reservadas);
    $('#count-occupied').text(ocupadas);
}

/**
 * Load the list of bike stations
 */
function loadAparcabicis() {
    $.ajax({
        url: 'api/get_aparcabicis.php',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                renderAparcabicisList(response.data);
            } else {
                console.error('Error loading data:', response.message);
                $('#lista-aparcabicis').html('<div class="p-4 text-danger text-center">Error al cargar datos</div>');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
            $('#lista-aparcabicis').html('<div class="p-4 text-danger text-center">Error de conexión</div>');
        }
    });
}

/**
 * Render the sidebar list
 */
function renderAparcabicisList(data) {
    const container = $('#lista-aparcabicis');
    container.empty();

    if(data.length === 0) {
        container.html('<div class="p-4 text-muted text-center">No hay aparcabicis registrados</div>');
        return;
    }

    data.forEach(item => {
        const html = `
            <div class="aparcabicis-item cursor-pointer p-3 border-bottom border-start border-4 border-transparent hover-bg-light position-relative" data-id="${item.id}" style="cursor: pointer; transition: background-color 0.2s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <h6 class="apbi-name fw-semibold text-dark mb-1">${item.nombre}</h6>
                        <p class="apbi-address small text-muted mb-0 text-truncate" style="max-width: 200px;">
                            <i class="fa-solid fa-map-pin me-1"></i>${item.ubicacion}
                        </p>
                    </div>
                    <span class="badge bg-secondary rounded-pill ms-2" title="Total Puertas">${item.total_puertas}</span>
                </div>
                
                <div class="d-flex mt-2 gap-1 small fw-medium">
                    <span class="count-libres badge bg-success-subtle text-success border border-success-subtle" title="Libres">
                        ${item.libres} L
                    </span>
                    <span class="count-reservadas badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" title="Reservadas">
                        ${item.reservadas} R
                    </span>
                    <span class="count-ocupadas badge bg-danger-subtle text-danger border border-danger-subtle" title="Ocupadas">
                        ${item.ocupadas} O
                    </span>
                </div>
            </div>
        `;
        container.append(html);
    });
}

/**
 * Load parking spots for a specific station
 */
function loadPlazas(apbiId, name, address) {
    // Show loading state
    $('#panel-puertas').addClass('opacity-50 pe-none');
    
    // Update Header
    $('#selected-apbi-name').text(name);
    $('#selected-apbi-address').html(`<i class="fa-solid fa-location-dot me-1"></i>${address}`);
    $('#panel-header').removeClass('d-none');
    $('#empty-state').addClass('d-none');
    
    $.ajax({
        url: 'api/get_plazas.php',
        method: 'GET',
        data: { apbi_id: apbiId },
        dataType: 'json',
        success: function(response) {
            $('#panel-puertas').removeClass('opacity-50 pe-none');
            if(response.success) {
                renderPlazasGrid(response.data);
                updateHeaderCounts(response.data);
            } else {
                Swal.fire('Error', 'No se pudieron cargar las plazas: ' + response.message, 'error');
            }
        },
        error: function() {
            $('#panel-puertas').removeClass('opacity-50 pe-none');
            Swal.fire('Error', 'Error de conexión al cargar plazas', 'error');
        }
    });
}

/**
 * Update the header counters based on current loaded plazas
 */
function updateHeaderCounts(plazas) {
    let libres = 0;
    let reservadas = 0;
    let ocupadas = 0;

    plazas.forEach(plaza => {
        if(plaza.status == 0) libres++;
        else if(plaza.status == 1) reservadas++;
        else if(plaza.status == 2) ocupadas++;
    });

    $('#count-free').text(libres);
    $('#count-reserved').text(reservadas);
    $('#count-occupied').text(ocupadas);
}

/**
 * Render the grid of cards
 */
function renderPlazasGrid(plazas) {
    const grid = $('#plazas-grid');
    grid.empty().removeClass('d-none'); // Ensure visible

    if(plazas.length === 0) {
        grid.html('<div class="col-12 text-center text-muted py-5">No hay plazas configuradas para este aparcabicis.</div>');
        return;
    }

    plazas.forEach(plaza => {
        // Determine Status Color and Label
        let statusClass = '';
        let statusLabel = '';
        let statusIcon = '';
        
        switch(plaza.status) {
            case 0:
                statusClass = 'bg-success';
                statusLabel = 'Libre';
                statusIcon = 'fa-check';
                break;
            case 1:
                statusClass = 'bg-warning text-dark';
                statusLabel = 'Reservada';
                statusIcon = 'fa-clock';
                break;
            case 2:
                statusClass = 'bg-danger';
                statusLabel = 'Ocupada';
                statusIcon = 'fa-bicycle';
                break;
            default:
                statusClass = 'bg-secondary';
                statusLabel = 'Bloq/Desc';
                statusIcon = 'fa-ban';
        }

        const usuario = plaza.usuario ? plaza.usuario : '--'; 
        const isFree = plaza.status === 0;

        const html = `
            <div class="col">
                <div class="plaza-card card h-100 shadow-sm" data-plaza-id="${plaza.id}" style="border: 3px solid #800000 !important;">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                        <span class="fw-bold text-dark">P-${plaza.pla_id}</span>
                        <span class="status-badge badge ${statusClass} rounded-pill">
                            <i class="fa-solid ${statusIcon} me-1"></i> ${statusLabel}
                        </span>
                    </div>

                    <div class="card-body d-flex flex-column justify-content-center align-items-center text-center py-3">
                        <small class="text-muted text-uppercase mb-1" style="font-size: 0.7rem;">Usuario Actual</small>
                        <div class="plaza-usuario fw-semibold text-truncate w-100 px-2" title="${plaza.usuario || ''}">
                            ${usuario}
                        </div>
                    </div>

                    <div class="card-footer bg-light p-2">
                        <div class="row g-2">
                            <div class="col-6">
                                <button onclick="accionAbrir(${plaza.id})" class="btn btn-sm btn-primary w-100 fw-bold">
                                    <i class="fa-solid fa-lock-open me-1"></i> Abrir
                                </button>
                            </div>
                            <div class="col-6">
                                <button onclick="accionLiberar(${plaza.id})" class="btn-liberar btn btn-sm w-100 fw-bold ${!isFree ? 'btn-secondary' : 'btn-light disabled'}" ${isFree ? 'disabled' : ''}>
                                    <i class="fa-solid fa-eraser me-1"></i> Liberar
                                </button>
                            </div>
                            <div class="col-12">
                                <button onclick="accionBloquear(${plaza.id})" class="btn btn-sm btn-outline-danger w-100 fw-bold">
                                    <i class="fa-solid fa-ban me-1"></i> Bloquear/Mantenimiento
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        grid.append(html);
    });
}

// --- Actions ---

function accionAbrir(plazaId) {
    Swal.fire({
        title: '¿Abrir puerta?',
        text: "Se requiere autorización para realizar esta acción.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2563eb', // Blue-600
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, abrir',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            sendAction('abrir', plazaId);
        }
    });
}

function accionLiberar(plazaId) {
    Swal.fire({
        title: '¿Liberar plaza?',
        text: "Esto marcará la plaza como libre y borrará el usuario.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#4b5563', // Gray-600
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, liberar'
    }).then((result) => {
        if (result.isConfirmed) {
            sendAction('liberar', plazaId);
        }
    });
}

function accionBloquear(plazaId) {
     Swal.fire({
        title: '¿Bloquear plaza?',
        text: "La plaza pasará a estado de mantenimiento/bloqueada.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ea580c', // Orange-600
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, bloquear'
    }).then((result) => {
        if (result.isConfirmed) {
            sendAction('bloquear', plazaId);
        }
    });
}

function sendAction(action, plazaId) {
    // Show loading
    Swal.fire({
        title: 'Procesando...',
        didOpen: () => {
            Swal.showLoading();
        }
    });

    $.ajax({
        url: 'api/acciones_plaza.php',
        method: 'POST',
        data: JSON.stringify({
            action: action,
            plaza_id: plazaId,
            apbi_id: currentApbiId
        }),
        contentType: 'application/json',
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Acción realizada',
                    text: response.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                // Note: The UI update will happen automatically via SSE
                // But we can optimistically update here if we wanted to be super snappy
            } else {
                Swal.fire('Error', response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            Swal.fire('Error', 'Error de comunicación con el servidor', 'error');
        }
    });
}

/**
 * INTEGRACIÓN CON MAPA
 * Agregar al final de dashboard.js existente
 */

/**
 * Función para seleccionar un aparcabicis desde el mapa
 * @param {number} aparcabiciId - ID del aparcabicis
 */
function seleccionarAparcabici(aparcabiciId) {
    console.log('Seleccionando aparcabicis ID:', aparcabiciId);
    
    // Encontrar elemento en sidebar y hacer click
    const item = $(`.aparcabicis-item[data-id="${aparcabiciId}"]`);
    if (item.length) {
        item.trigger('click');
        
        // Scroll al elemento
        $('#lista-aparcabicis').animate({
            scrollTop: item.offset().top - $('#lista-aparcabicis').offset().top + $('#lista-aparcabicis').scrollTop()
        }, 500);
    }
}

/**
 * Actualiza todo el dashboard
 */
function actualizarDashboard() {
    // Recargar lista de aparcabicis
    if (typeof loadAparcabicis === 'function') {
        loadAparcabicis();
    }
    
    // Si hay un aparcabicis seleccionado, recargar sus puertas
    if (typeof currentApbiId !== 'undefined' && currentApbiId) {
        // Necesitamos el nombre y dirección... pero loadPlazas ya tiene ID
        // Hacemos un trigger click en el seleccionado si existe
        const item = $(`.aparcabicis-item[data-id="${currentApbiId}"]`);
        if (item.length) {
            // No hacemos click completo para no parpadear, solo recargamos datos
            // Pero loadPlazas necesita argumentos. Mejor re-ejecutar click o extraer info.
            const name = item.find('.apbi-name').text();
            const address = item.find('.apbi-address').text();
            loadPlazas(currentApbiId, name, address);
        }
    }
}
