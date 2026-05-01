/**
 * Gestión del Mapa de Aparcabicis con Leaflet
 * Autor: Dashboard Aparcabicis
 * Fecha: 2026
 */

class MapaAparcabicis {
    constructor() {
        this.map = null;
        this.markers = [];
        this.aparcabicis = [];
        this.onSelectCallback = null;
        this.loading = false;
    }

    /**
     * Inicializa el mapa de Leaflet
     * @param {string} containerId - ID del contenedor HTML
     * @param {number} centerLat - Latitud central (por defecto Madrid)
     * @param {number} centerLng - Longitud central (por defecto Madrid)
     * @param {number} zoom - Nivel de zoom inicial
     */
    init(containerId, centerLat = 39.5696, centerLng = 2.6502, zoom = 13) { // Adjusted to Palma de Mallorca based on project context
        try {
            // Crear el mapa
            this.map = L.map(containerId, {
                center: [centerLat, centerLng],
                zoom: zoom,
                zoomControl: true,
                scrollWheelZoom: true,
                dragging: true,
                tap: true
            });

            // Añadir capa de OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 19,
                minZoom: 3
            }).addTo(this.map);

            // Cargar aparcabicis
            this.cargarAparcabicis();

            console.log('✓ Mapa inicializado correctamente');
        } catch (error) {
            console.error('✗ Error al inicializar mapa:', error);
            this.mostrarError('No se pudo inicializar el mapa');
        }
    }

    /**
     * Carga los aparcabicis desde el servidor vía AJAX
     */
    async cargarAparcabicis() {
        if (this.loading) return;
        
        this.loading = true;
        this.mostrarCargando(true);

        try {
            const response = await fetch('api/get_aparcabicis_mapa.php', { // Adjusted path to use api/ folder
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success && data.data && data.data.length > 0) {
                this.aparcabicis = data.data;
                this.renderizarMarcadores();
                console.log(`✓ Cargados ${data.total} aparcabicis`);
            } else {
                console.warn('No se encontraron aparcabicis con coordenadas');
                this.mostrarMensaje('No hay aparcabicis disponibles en el mapa');
            }
        } catch (error) {
            console.error('✗ Error al cargar aparcabicis:', error);
            this.mostrarError('Error al cargar los datos del mapa');
        } finally {
            this.loading = false;
            this.mostrarCargando(false);
        }
    }

    /**
     * Renderiza todos los marcadores en el mapa
     */
    renderizarMarcadores() {
        // Limpiar marcadores anteriores
        this.limpiarMarcadores();

        // Crear marcador para cada aparcabicis
        this.aparcabicis.forEach(aparcabici => {
            try {
                const marker = this.crearMarcador(aparcabici);
                this.markers.push(marker);
                marker.addTo(this.map);
            } catch (error) {
                console.error(`Error al crear marcador para ${aparcabici.nombre}:`, error);
            }
        });

        // Ajustar vista para mostrar todos los marcadores
        if (this.markers.length > 0) {
            const group = L.featureGroup(this.markers);
            this.map.fitBounds(group.getBounds().pad(0.1));
        }

        console.log(`✓ Renderizados ${this.markers.length} marcadores`);
    }

    /**
     * Crea un marcador individual para un aparcabicis
     * @param {Object} aparcabici - Datos del aparcabicis
     * @returns {L.Marker} Marcador de Leaflet
     */
    crearMarcador(aparcabici) {
        const { lat, lng, stats, totalPuertas } = aparcabici;

        const totalDesdeStats = (Number(stats?.libres) || 0) + (Number(stats?.reservadas) || 0) + (Number(stats?.ocupadas) || 0);
        const totalEfectivo = (Number(totalPuertas) || 0) > 0 ? Number(totalPuertas) : totalDesdeStats;

        const icon = this.crearIconoPersonalizado(Number(stats?.libres) || 0, totalEfectivo, aparcabici.id);

        // Crear marcador
        const marker = L.marker([lat, lng], { 
            icon: icon,
            title: aparcabici.nombre,
            riseOnHover: true
        });

        // Crear y vincular popup
        const popupContent = this.crearContenidoPopup(aparcabici);
        marker.bindPopup(popupContent, {
            maxWidth: 300,
            minWidth: 240,
            className: 'custom-popup',
            closeButton: true,
            autoClose: false,
            autoPan: true
        });

        // Manejar evento de apertura del popup
        marker.on('popupopen', () => {
            this.configurarEventosPopup(aparcabici.id);
        });

        return marker;
    }

    /**
     * Crea un icono personalizado con SVG inline
     * @param {number} libres - Número de plazas libres
     * @param {number} total - Total de plazas
     * @param {number|string} uid - ID único para el gradiente SVG
     * @returns {L.DivIcon} Icono personalizado
     */
    crearIconoPersonalizado(libres, total, uid = 0) {
        const porcentaje = total > 0 ? (libres / total) : 0;
        const granate  = '#6b0f1a';
        const verde    = '#10b981';
        const amarillo = '#f59e0b';

        // ocupadasPct = proporción de plazas no libres
        const ocupadasPct = Math.max(0, Math.min(1, 1 - porcentaje));
        const MIN_VISIBLE  = 0.12;

        // Verde si ocupación moderada (<=60%), amarillo si alta (>60%)
        let colorOcupadas;
        if (ocupadasPct <= 0) {
            colorOcupadas = granate;
        } else if (ocupadasPct <= 0.6) {
            colorOcupadas = verde;
        } else {
            colorOcupadas = amarillo;
        }

        // El trozo de ocupadas tiene un mínimo visual para que se note
        const visOcupadas = ocupadasPct > 0 ? Math.max(ocupadasPct, MIN_VISIBLE) : 0;
        // stop = punto donde acaba el granate (libres) y empieza el color (ocupadas)
        const stopPct = ((1 - visOcupadas) * 100).toFixed(1);
        const colorA  = granate;
        const colorB  = colorOcupadas;

        const w   = 44;
        const h   = 58;
        const gid = `mg${uid}`;

        const pinSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 44 58">
            <defs>
                <linearGradient id="${gid}" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="${stopPct}%" stop-color="${colorA}"/>
                    <stop offset="${stopPct}%" stop-color="${colorB}"/>
                </linearGradient>
            </defs>
            <path d="M22 2 C10.4 2 1 11.4 1 23 C1 37 22 56 22 56 C22 56 43 37 43 23 C43 11.4 33.6 2 22 2 Z"
                  fill="url(#${gid})" stroke="rgba(0,0,0,0.25)" stroke-width="1"/>
            <circle cx="22" cy="23" r="9" fill="rgba(255,255,255,0.15)"/>
        </svg>`;

        const bikeSize = 18;

        const html = `
            <div style="position:relative; width:${w}px; height:${h}px; filter:drop-shadow(0 3px 5px rgba(0,0,0,0.45));">
                ${pinSvg}
                <div style="
                    position:absolute;
                    left:50%;
                    top:38%;
                    transform:translate(-50%,-50%);
                    color:rgba(255,255,255,0.95);
                    font-size:${bikeSize}px;
                    line-height:1;
                    text-shadow:0 1px 3px rgba(0,0,0,0.6);
                    pointer-events:none;
                ">
                    <i class="fas fa-bicycle"></i>
                </div>
            </div>
        `;

        return L.divIcon({
            html,
            className: 'custom-marker',
            iconSize: [w, h],
            iconAnchor: [w / 2, h],
            popupAnchor: [0, -h]
        });
    }

    /**
     * Determina el color del marcador según disponibilidad
     * @param {number} libres - Número de plazas libres
     * @param {number} total - Total de plazas
     * @returns {string} Color en formato hex
     */
    obtenerColorPorDisponibilidad(libres, total) {
        const porcentaje = total > 0 ? (libres / total) * 100 : 0;
        
        if (porcentaje >= 50) return '#10b981'; // Verde (≥50% libres)
        if (porcentaje >= 25) return '#f59e0b'; // Amarillo (25-49% libres)
        return '#ef4444'; // Rojo (<25% libres)
    }

    /**
     * Crea el contenido HTML del popup
     * @param {Object} aparcabici - Datos del aparcabicis
     * @returns {string} HTML del popup
     */
    crearContenidoPopup(aparcabici) {
        const { id, nombre, ubicacion, totalPuertas, stats } = aparcabici;

        return `
            <div class="popup-header">
                <h3>${this.escapeHtml(nombre)}</h3>
                <p><i class="fas fa-map-marker-alt"></i> ${this.escapeHtml(ubicacion)}</p>
            </div>
            <div class="popup-stats">
                <div class="stat-row">
                    <span class="stat-label">
                        <span class="stat-indicator total"></span>
                        Total de plazas
                    </span>
                    <span class="stat-value">${totalPuertas}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">
                        <span class="stat-indicator libre"></span>
                        Libres
                    </span>
                    <span class="stat-value">${stats.libres}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">
                        <span class="stat-indicator reservada"></span>
                        Reservadas
                    </span>
                    <span class="stat-value">${stats.reservadas}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">
                        <span class="stat-indicator ocupada"></span>
                        Ocupadas
                    </span>
                    <span class="stat-value">${stats.ocupadas}</span>
                </div>
            </div>
            <div class="popup-footer">
                <button id="btn-detalles-${id}" class="btn-ver-detalles">
                    <i class="fas fa-eye"></i> Ver Detalles
                </button>
            </div>
        `;
    }

    /**
     * Configura eventos del popup (botón Ver Detalles)
     * @param {number} aparcabiciId - ID del aparcabicis
     */
    configurarEventosPopup(aparcabiciId) {
        const button = document.getElementById(`btn-detalles-${aparcabiciId}`);
        if (button) {
            button.onclick = () => {
                const aparcabici = this.aparcabicis.find(a => a.id === aparcabiciId);
                if (aparcabici) {
                    this.seleccionarAparcabici(aparcabici);
                }
            };
        }
    }

    /**
     * Maneja la selección de un aparcabicis
     * @param {Object} aparcabici - Aparcabicis seleccionado
     */
    seleccionarAparcabici(aparcabici) {
        console.log('→ Aparcabicis seleccionado:', aparcabici.nombre);
        
        // Ejecutar callback si está definido
        if (this.onSelectCallback && typeof this.onSelectCallback === 'function') {
            this.onSelectCallback(aparcabici);
        }
    }

    /**
     * Define el callback para cuando se selecciona un aparcabicis
     * @param {Function} callback - Función callback
     */
    onSelect(callback) {
        this.onSelectCallback = callback;
    }

    /**
     * Centra el mapa en un aparcabicis específico
     * @param {number} aparcabiciId - ID del aparcabicis
     */
    centrarEnAparcabici(aparcabiciId) {
        const aparcabici = this.aparcabicis.find(a => a.id === aparcabiciId);
        if (aparcabici && this.map) {
            this.map.setView([aparcabici.lat, aparcabici.lng], 16, {
                animate: true,
                duration: 1
            });

            // Abrir popup del marcador
            const marker = this.markers.find(m => {
                const latlng = m.getLatLng();
                return Math.abs(latlng.lat - aparcabici.lat) < 0.00001 && 
                       Math.abs(latlng.lng - aparcabici.lng) < 0.00001;
            });
            
            if (marker) {
                marker.openPopup();
            }
        }
    }

    /**
     * Actualiza los datos del mapa
     */
    actualizar() {
        console.log('↻ Actualizando mapa...');
        this.cargarAparcabicis();
    }

    /**
     * Limpia todos los marcadores del mapa
     */
    limpiarMarcadores() {
        this.markers.forEach(marker => {
            if (this.map) {
                this.map.removeLayer(marker);
            }
        });
        this.markers = [];
    }

    /**
     * Muestra/oculta indicador de carga
     * @param {boolean} mostrar - true para mostrar, false para ocultar
     */
    mostrarCargando(mostrar) {
        const container = document.getElementById('map-container');
        if (!container) return;

        let loadingDiv = document.getElementById('map-loading-overlay');
        
        if (mostrar) {
            if (!loadingDiv) {
                loadingDiv = document.createElement('div');
                loadingDiv.id = 'map-loading-overlay';
                loadingDiv.className = 'map-loading';
                loadingDiv.innerHTML = `
                    <div class="map-loading-spinner"></div>
                    <div class="map-loading-text">Cargando mapa...</div>
                `;
                container.appendChild(loadingDiv);
            }
        } else {
            if (loadingDiv) {
                loadingDiv.remove();
            }
        }
    }

    /**
     * Muestra un mensaje de error
     * @param {string} mensaje - Mensaje a mostrar
     */
    mostrarError(mensaje) {
        const container = document.getElementById('map-container');
        if (!container) return;

        const errorDiv = document.createElement('div');
        errorDiv.className = 'map-error';
        errorDiv.innerHTML = `
            <div class="map-error-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="map-error-message">${this.escapeHtml(mensaje)}</div>
            <button class="btn-retry" onclick="location.reload()">
                <i class="fas fa-redo"></i> Reintentar
            </button>
        `;
        container.appendChild(errorDiv);
    }

    /**
     * Muestra un mensaje informativo
     * @param {string} mensaje - Mensaje a mostrar
     */
    mostrarMensaje(mensaje) {
        console.info('ℹ', mensaje);
        // Puedes implementar un toast o notification aquí
    }

    /**
     * Escapa HTML para prevenir XSS
     * @param {string} text - Texto a escapar
     * @returns {string} Texto escapado
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Invalida el tamaño del mapa (útil después de cambios de CSS)
     */
    invalidateSize() {
        if (this.map) {
            setTimeout(() => {
                this.map.invalidateSize();
            }, 100);
        }
    }

    /**
     * Destruye el mapa y limpia recursos
     */
    destroy() {
        this.limpiarMarcadores();
        if (this.map) {
            this.map.remove();
            this.map = null;
        }
        this.aparcabicis = [];
        console.log('✓ Mapa destruido');
    }
}

// Exportar para uso global
if (typeof window !== 'undefined') {
    window.MapaAparcabicis = MapaAparcabicis;
}
