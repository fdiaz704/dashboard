document.addEventListener('DOMContentLoaded', function() {
    console.log('📚 Inicializando módulo de ayuda...');

    const btnAyudaTour = document.getElementById('btnIniciarTour');
    if (btnAyudaTour) {
        btnAyudaTour.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Botón iniciar tour clickeado');
            // Cerrar el modal de ayuda si está abierto
            const modalEl = document.getElementById('modalAyuda');
            if (modalEl) {
                const modalAyuda = bootstrap.Modal.getInstance(modalEl);
                if (modalAyuda) {
                    modalAyuda.hide();
                    // Esperar a que el modal se cierre completamente
                    setTimeout(iniciarTour, 400);
                    return;
                }
            }
            iniciarTour();
        });
    }

    // Configurar Shepherd.js
    let tour = null;

    function iniciarTour() {
        console.log('Iniciando tour...');
        try {
            if (tour) {
                tour.cancel();
            }

            tour = new Shepherd.Tour({
                useModalOverlay: true,
                defaultStepOptions: {
                    classes: 'shepherd-theme-arrows shadow-lg',
                    scrollTo: true,
                    cancelIcon: {
                        enabled: true
                    }
                }
            });

        // Configuración de botones comunes
        const btnSiguiente = {
            text: 'Siguiente <i class="fas fa-arrow-right ms-1"></i>',
            action: tour.next,
            classes: 'shepherd-button-primary'
        };

        const btnAtras = {
            text: '<i class="fas fa-arrow-left me-1"></i> Atrás',
            action: tour.back
        };

        const btnFinalizar = {
            text: 'Entendido ✓',
            action: tour.complete,
            classes: 'shepherd-button-primary'
        };

        // --- PASOS DEL TOUR ---

        // 1. Bienvenida (centrado)
        tour.addStep({
            id: 'bienvenida',
            title: '<i class="fas fa-info-circle text-primary"></i> Bienvenido al Dashboard',
            text: 'Este breve tour te mostrará las funciones principales de BiciEspai. Puedes saltarlo en cualquier momento usando la X arriba a la derecha.',
            buttons: [btnSiguiente]
        });

        // 2. Navegación (Tabs)
        const tabsContainer = document.getElementById('mainTabs');
        if (tabsContainer) {
            tour.addStep({
                id: 'tabs-navegacion',
                title: '<i class="fas fa-layer-group"></i> Menú de Módulos',
                text: 'Aquí puedes cambiar entre las diferentes secciones del sistema. Los módulos visibles dependen de tus permisos asignados.',
                attachTo: {
                    element: '#mainTabs',
                    on: 'bottom'
                },
                buttons: [btnAtras, btnSiguiente]
            });
        }

        // Pasos condicionales basados en los permisos de PHP pasados a window.userPermissions
        const perms = window.userPermissions || {};
        
        if (perms.ver_mapa && document.getElementById('tab-mapa-btn')) {
            tour.addStep({
                id: 'tab-mapa',
                title: '<i class="fas fa-map text-primary"></i> Vista Mapa',
                text: 'Este módulo muestra un mapa interactivo con la ubicación en tiempo real de todos los aparcabicis. Al hacer clic en uno, pasarás directamente a ver su estado detallado.',
                attachTo: {
                    element: '#tab-mapa-btn',
                    on: 'bottom'
                },
                buttons: [btnAtras, btnSiguiente]
            });
        }

        if (perms.ver_dashboard && document.getElementById('tab-dashboard-btn')) {
            tour.addStep({
                id: 'tab-dashboard',
                title: '<i class="fas fa-list text-primary"></i> Dashboard de Plazas',
                text: 'Aquí podrás seleccionar un aparcabicis para ver el estado de ocupación de cada puerta en tiempo real. También podrás realizar acciones como aperturas remotas si tienes permiso.',
                attachTo: {
                    element: '#tab-dashboard-btn',
                    on: 'bottom'
                },
                buttons: [btnAtras, btnSiguiente]
            });
        }

        if ((perms.crear_app || perms.editar_app || perms.borrar_app || perms.is_admin) && document.getElementById('tab-usuarios-btn')) {
            tour.addStep({
                id: 'tab-usuarios',
                title: '<i class="fas fa-users text-primary"></i> Gestión de Usuarios',
                text: 'El directorio de usuarios de la aplicación móvil. Puedes buscar por DNI, aplicar filtros rápidos, gestionar bloqueos y añadir nuevos usuarios manualmente.',
                attachTo: {
                    element: '#tab-usuarios-btn',
                    on: 'bottom'
                },
                buttons: [btnAtras, btnSiguiente]
            });
        }

        if (perms.ver_consultas && document.getElementById('tab-consultas-btn')) {
            tour.addStep({
                id: 'tab-consultas',
                title: '<i class="fas fa-magnifying-glass-chart text-primary"></i> Consultas y Reportes',
                text: 'Genera informes detallados: log de estados, plazas con ocupación prolongada (>24h), y el historial completo de actividad tanto por plaza como por usuario.',
                attachTo: {
                    element: '#tab-consultas-btn',
                    on: 'bottom'
                },
                buttons: [btnAtras, btnSiguiente]
            });
        }

        if (perms.ver_analitica && document.getElementById('tab-analitica-btn')) {
            tour.addStep({
                id: 'tab-analitica',
                title: '<i class="fas fa-chart-line text-primary"></i> Analítica Avanzada',
                text: 'Módulo de inteligencia de negocio. Visualiza tendencias de uso, ocupación por ciudades y exporta reportes en CSV o PDF de los KPIs del sistema.',
                attachTo: {
                    element: '#tab-analitica-btn',
                    on: 'bottom'
                },
                buttons: [btnAtras, btnSiguiente]
            });
        }

        // Dropdown de usuario
        const userDropdown = document.getElementById('userDropdown');
        if (userDropdown) {
            tour.addStep({
                id: 'user-menu',
                title: '<i class="fas fa-user-circle text-primary"></i> Opciones de tu cuenta',
                text: 'Desde aquí puedes activar el modo oscuro, cambiar tu contraseña, acceder a la gestión de operadores (si eres Admin) o cerrar sesión de forma segura.',
                attachTo: {
                    element: '#userDropdown',
                    on: 'bottom'
                },
                buttons: [btnAtras, btnFinalizar]
            });
        }

        // Iniciar el tour
        console.log('Añadiendo pasos y arrancando tour...');
        tour.start();
        
        // Guardar que ya se ha visto el tour manual
        localStorage.setItem('dashboard_tour_visto', 'true');
        } catch (error) {
            console.error('Error al iniciar el tour de Shepherd:', error);
        }
    }

    // Auto-iniciar la primera vez
    if (!localStorage.getItem('dashboard_tour_visto')) {
        // Pequeño retraso para dejar que la UI cargue
        setTimeout(() => {
            // Toastr preguntando si quiere el tour
            toastr.info(
                '<div>¿Quieres un recorrido rápido por el panel?</div><div class="mt-2"><button type="button" class="btn btn-sm btn-light text-dark fw-bold w-100 shadow-sm" id="btnConfirmarTour">¡Sí, empezar!</button></div>',
                '¡Bienvenido a BiciEspai!',
                {
                    timeOut: 15000,
                    extendedTimeOut: 5000,
                    closeButton: true,
                    tapToDismiss: false,
                    positionClass: 'toast-top-right'
                }
            );

            // Escuchar el click dentro del toast
            setTimeout(() => {
                const btnConfirmar = document.getElementById('btnConfirmarTour');
                if (btnConfirmar) {
                    btnConfirmar.addEventListener('click', function() {
                        toastr.clear();
                        iniciarTour();
                    });
                }
            }, 500);

            // Marcarlo como visto para que no salte en el siguiente reload automáticamente
            localStorage.setItem('dashboard_tour_visto', 'true');
        }, 1500);
    }
});
