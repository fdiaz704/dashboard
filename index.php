<?php
require_once __DIR__ . '/auth/middleware.php';
$usuario = requerirAutenticacion();

// Precargar lista de aparcabicis para pestaña Consultas (solo si tiene permiso)
$apbis = [];
if (tienePermiso('ver_consultas')) {
    require_once __DIR__ . '/config/database.php';
    try {
        $connApbi = getDbConnection();
        $apbis = $connApbi->query("SELECT apbi_id, apbi_description FROM APARCABICIS ORDER BY apbi_description")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $apbis = [];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <script>
        (function() {
            try {
                const t = localStorage.getItem('dashboard_theme');
                if (t === 'dark' || t === 'light') {
                    document.documentElement.setAttribute('data-bs-theme', t);
                }
            } catch (e) {}
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Aparcabicis - Gestión y Mapa</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" 
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" 
          crossorigin=""/>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <?php if (tienePermiso('ver_consultas')): ?>
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.2/css/buttons.bootstrap5.min.css">
    <!-- Select2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
    <?php endif; ?>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/shepherd.js@11.0.1/dist/css/shepherd.css"/>
    <link rel="stylesheet" href="css/ayuda.css?v=<?= filemtime('css/ayuda.css') ?>">
    <link rel="stylesheet" href="css/mapa.css">
    <link rel="stylesheet" href="css/usuarios.css">
    <?php if (tienePermiso('ver_consultas')): ?>
    <link rel="stylesheet" href="css/consultas.css">
    <?php endif; ?>
    <?php if (tienePermiso('ver_analitica')): ?>
    <!-- Plotly.js -->
    <script src="https://cdn.plot.ly/plotly-2.35.2.min.js" charset="utf-8"></script>
    <link rel="stylesheet" href="css/analitica.css">
    <?php endif; ?>
    
    <style>
        /* Estilos adicionales para los tabs */
        .nav-tabs-custom {
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 24px;
        }
        
        .nav-tabs-custom .nav-link {
            border: none;
            color: #6b7280;
            font-weight: 500;
            padding: 12px 24px;
            transition: all 0.3s;
        }
        
        .nav-tabs-custom .nav-link:hover {
            color: #800000;
            background-color: #f3f4f6;
            border-radius: 8px 8px 0 0;
        }
        
        .nav-tabs-custom .nav-link.active {
            color: #800000;
            background-color: transparent;
            border-bottom: 3px solid #800000;
            font-weight: 600;
        }

        .app-copyright-footer {
            position: fixed;
            bottom: 10px;
            right: 14px;
            font-size: 0.72rem;
            color: #198754;
            pointer-events: none;
            z-index: 9999;
            line-height: 1.4;
            text-align: right;
            font-weight: 500;
        }

        /* Override Bootstrap btn-primary → granate */
        .btn-primary {
            background-color: #800000 !important;
            border-color: #800000 !important;
            color: #fff !important;
        }
        .btn-primary:hover {
            background-color: #6b0f1a !important;
            border-color: #6b0f1a !important;
        }
        .btn-primary:focus, .btn-primary:active,
        .btn-primary.active, .show > .btn-primary.dropdown-toggle {
            background-color: #5a0010 !important;
            border-color: #5a0010 !important;
            box-shadow: 0 0 0 0.25rem rgba(128, 0, 0, 0.35) !important;
        }
        .btn-check:checked + .btn-outline-secondary,
        .btn-outline-secondary.active,
        .btn-outline-secondary:active {
            background-color: #800000 !important;
            border-color: #800000 !important;
            color: #fff !important;
        }
        
        .vista-container {
            animation: fadeIn 0.4s ease-in;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Ajustes para scroll en lista */
        #lista-aparcabicis {
            max-height: 70vh;
            overflow-y: auto;
        }
        
        /* Estilos para cards de plazas */
        .plaza-card {
            transition: transform 0.2s;
        }
        .plaza-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important;
        }
        
        .height-label {
            min-height: 22px;
        }

        html[data-bs-theme="dark"] body.bg-light {
            background-color: var(--bs-body-bg) !important;
        }

        html[data-bs-theme="dark"] header.bg-white,
        html[data-bs-theme="dark"] .card-header.bg-white,
        html[data-bs-theme="dark"] .input-group-text.bg-white {
            background-color: var(--bs-body-bg) !important;
        }
    </style>
</head>
<body class="bg-light">
    
    <!-- Header -->
    <header class="bg-white shadow-sm border-bottom sticky-top">
        <div class="container-fluid py-3 px-4">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-4">
                    <h1 class="h3 mb-0 d-flex align-items-center">
                        <img src="assets/biciespai 1024x500.png" alt="Biciespai" style="max-height: 80px; width: auto; max-width: 680px; object-fit: contain;">
                    </h1>
                
                <!-- Tabs de navegación -->
                <ul class="nav nav-tabs nav-tabs-custom border-0 mb-0" id="mainTabs" role="tablist">
                    <?php if (tienePermiso('ver_mapa')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-mapa-btn" data-bs-toggle="tab" 
                                data-bs-target="#tab-mapa" type="button" role="tab">
                            <i class="fas fa-map me-2"></i>Vista Mapa
                        </button>
                    </li>
                    <?php endif; ?>
                    <?php if (tienePermiso('ver_dashboard')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo !tienePermiso('ver_mapa') ? 'active' : ''; ?>" id="tab-dashboard-btn" data-bs-toggle="tab" 
                                data-bs-target="#tab-dashboard" type="button" role="tab">
                            <i class="fas fa-list me-2"></i>Dashboard
                        </button>
                    </li>
                    <?php endif; ?>
                    <?php if (tienePermiso('crear_app') || tienePermiso('editar_app') || tienePermiso('borrar_app') || esAdmin()): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo (!tienePermiso('ver_mapa') && !tienePermiso('ver_dashboard')) ? 'active' : ''; ?>" id="tab-usuarios-btn" data-bs-toggle="tab" 
                                data-bs-target="#tab-usuarios" type="button" role="tab">
                            <i class="fas fa-users me-2"></i>Usuarios
                        </button>
                    </li>
                    <?php endif; ?>
                    <?php if (tienePermiso('ver_consultas')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-consultas-btn" data-bs-toggle="tab"
                                data-bs-target="#tab-consultas" type="button" role="tab">
                            <i class="fas fa-magnifying-glass-chart me-2"></i>Consultas
                        </button>
                    </li>
                    <?php endif; ?>
                    <?php if (tienePermiso('ver_analitica')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-analitica-btn" data-bs-toggle="tab"
                                data-bs-target="#tab-analitica" type="button" role="tab">
                            <i class="fas fa-chart-line me-2"></i>Analítica
                        </button>
                    </li>
                    <?php endif; ?>
                </ul>
                </div>
                
                <div class="d-flex align-items-center">
                    <!-- Botón de Ayuda -->
                    <div class="me-3 border-end pe-3">
                        <button type="button" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center p-0" style="width: 35px; height: 35px;" data-bs-toggle="modal" data-bs-target="#modalAyuda" title="Ayuda y Tour Guiado">
                            <i class="fas fa-question"></i>
                        </button>
                    </div>

                    <!-- Dropdown de Usuario -->
                    <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2 border-0 shadow-sm" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="text-start">
                            <div class="fw-bold lh-1" style="font-size: 0.9rem;"><?php echo htmlspecialchars($usuario['email'] ?? ($_SESSION['usuario_email'] ?? '')); ?></div>
                            <small class="text-muted" style="font-size: 0.75rem;"><?php echo ucfirst(htmlspecialchars($usuario['rol'])); ?></small>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userDropdown">
                        <li class="px-3 py-2">
                            <div class="form-check form-switch m-0 d-flex align-items-center justify-content-between gap-3">
                                <label class="form-check-label" for="themeToggle" style="cursor: pointer;">
                                    <i class="fas fa-moon fa-fw me-2 text-muted"></i>Fondo oscuro
                                </label>
                                <input class="form-check-input" type="checkbox" role="switch" id="themeToggle">
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2" href="#" data-bs-toggle="modal" data-bs-target="#modalCambiarPassword"><i class="fas fa-key fa-fw me-2 text-muted"></i> Cambiar Contraseña</a></li>
                        <?php if (esAdmin()): ?>
                        <li><a class="dropdown-item py-2" href="operadores.php"><i class="fas fa-user-shield fa-fw me-2 text-primary"></i> Gestión de Operadores</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="auth/logout.php"><i class="fas fa-sign-out-alt fa-fw me-2"></i> Cerrar Sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container-fluid py-4 px-4">
        <div class="tab-content" id="mainTabsContent">
            
            <!-- TAB 1: VISTA MAPA -->
            <?php if (tienePermiso('ver_mapa')): ?>
            <div class="tab-pane fade show active" id="tab-mapa" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom">
                                <h5 class="mb-0">
                                    <i class="fas fa-map-marked-alt text-primary"></i>
                                    Mapa de Aparcabicis
                                </h5>
                            </div>
                            <div class="card-body p-0">
                                <div id="map-container">
                                    <div id="map"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- TAB 2: DASHBOARD -->
            <?php if (tienePermiso('ver_dashboard')): ?>
            <div class="tab-pane fade <?php echo !tienePermiso('ver_mapa') ? 'show active' : ''; ?>" id="tab-dashboard" role="tabpanel" data-bs-theme="light">
                <div class="row">
                    <!-- Columna izquierda: Lista de aparcabicis -->
                    <div class="col-lg-4 col-md-5 mb-4">
                        <div class="card shadow-sm" style="border: 3px solid #800000 !important;">
                            <div class="card-header border-0" style="background: linear-gradient(135deg, #9b1c1c 0%, #6b0f1a 100%);">
                                <h5 class="mb-0 text-white">
                                    <i class="fas fa-building me-2"></i>Aparcabicis Disponibles
                                </h5>
                            </div>
                            <div class="card-body p-0" id="lista-aparcabicis">
                                <!-- Aquí se cargará la lista de aparcabicis con AJAX -->
                                <div class="text-center py-4">
                                    <div class="spinner-border" style="color:#800000;" role="status">
                                        <span class="visually-hidden">Cargando...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Columna derecha: Panel de puertas -->
                    <div class="col-lg-8 col-md-7 mb-4">
                         <!-- Header del panel -->
                        <div id="panel-header" class="card shadow-sm mb-3 d-none" style="border: 3px solid #800000 !important;">
                            <div class="card-header border-0 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: linear-gradient(135deg, #9b1c1c 0%, #6b0f1a 100%);">
                                <div>
                                    <h2 id="selected-apbi-name" class="h5 mb-1 text-white fw-bold">Nombre Aparcabicis</h2>
                                    <p id="selected-apbi-address" class="mb-0 small" style="color:rgba(255,255,255,0.80);"><i class="fa-solid fa-location-dot me-1"></i>Dirección</p>
                                </div>
                                <div class="d-flex gap-3 small text-white">
                                    <div class="d-flex align-items-center"><span class="badge bg-success rounded-circle p-1 me-1" style="width:10px;height:10px;"></span> <span id="count-free" class="fw-bold me-1">0</span> Libres</div>
                                    <div class="d-flex align-items-center"><span class="badge bg-warning rounded-circle p-1 me-1" style="width:10px;height:10px;"></span> <span id="count-reserved" class="fw-bold me-1">0</span> Reservadas</div>
                                    <div class="d-flex align-items-center"><span class="badge bg-danger rounded-circle p-1 me-1" style="width:10px;height:10px;"></span> <span id="count-occupied" class="fw-bold me-1">0</span> Ocupadas</div>
                                </div>
                            </div>
                        </div>

                        <div id="panel-puertas">
                            <!-- Mensaje inicial -->
                            <div id="empty-state" class="card border-0 shadow-sm">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-hand-pointer fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Selecciona un aparcabicis</h5>
                                    <p class="text-muted mb-0">Elige un aparcabicis de la lista para ver el estado de sus puertas</p>
                                </div>
                            </div>
                            
                            <!-- Grid de Plazas -->
                            <div id="plazas-grid" class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 d-none">
                                <!-- Las tarjetas se inyectarán aquí por JS -->
                            </div>
                        </div> <!-- End panel-puertas -->
                    </div> <!-- End Columna derecha -->
                </div> <!-- End row -->
            </div> <!-- End tab-dashboard -->
            <?php endif; ?>

            <!-- TAB 3: GESTIÓN DE USUARIOS -->
            <?php if (tienePermiso('crear_app') || tienePermiso('editar_app') || tienePermiso('borrar_app') || esAdmin()): ?>
            <div class="tab-pane fade <?php echo (!tienePermiso('ver_mapa') && !tienePermiso('ver_dashboard')) ? 'show active' : ''; ?>" id="tab-usuarios" role="tabpanel">
                
                <!-- Sección 1: Estadísticas Superiores -->
                <div class="row g-4 mb-4 stats-card-container">
                    <div class="col-12 col-sm-6 col-md-4 col-xl">
                        <div class="stats-card d-flex flex-column justify-content-between h-100" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'" onclick="document.getElementById('filtroMenor').value='todos'; document.getElementById('filtroMenor').dispatchEvent(new Event('change'));">
                            <div>
                                <div class="stats-text mb-1">Total Usuarios</div>
                                <div class="stats-number" id="stat-total">0</div>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-primary-subtle text-primary rounded-pill">
                                    <i class="fas fa-users me-1"></i> Registrados
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl">
                        <div class="stats-card d-flex flex-column justify-content-between h-100" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'" onclick="document.getElementById('filtroMenor').value='menores'; document.getElementById('filtroMenor').dispatchEvent(new Event('change'));">
                            <div>
                                <div class="stats-text mb-1">Menores de edad</div>
                                <div class="stats-number text-warning" id="stat-menores">0</div>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">
                                    <i class="fas fa-child me-1"></i> &lt; 18 años
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl">
                        <div class="stats-card d-flex flex-column justify-content-between h-100" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'" onclick="document.getElementById('filtroMenor').value='mayores'; document.getElementById('filtroMenor').dispatchEvent(new Event('change'));">
                            <div>
                                <div class="stats-text mb-1">Mayores de edad</div>
                                <div class="stats-number text-success" id="stat-mayores">0</div>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-success-subtle text-success rounded-pill">
                                    <i class="fas fa-user-check me-1"></i> &ge; 18 años
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl">
                        <div class="stats-card d-flex flex-column justify-content-between h-100" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'" onclick="document.getElementById('filtroMenor').value='inactivos'; document.getElementById('filtroMenor').dispatchEvent(new Event('change'));">
                            <div>
                                <div class="stats-text mb-1">+1 año sin actividad</div>
                                <div class="stats-number text-danger" id="stat-inactivos">0</div>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-danger-subtle text-danger rounded-pill">
                                    <i class="fas fa-clock me-1"></i> Prolongada
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl">
                        <div class="stats-card d-flex flex-column justify-content-between h-100" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'" onclick="document.getElementById('filtroMenor').value='suspendidos'; document.getElementById('filtroMenor').dispatchEvent(new Event('change'));">
                            <div>
                                <div class="stats-text mb-1">Usuarios Inactivos</div>
                                <div class="stats-number text-secondary" id="stat-suspendidos">0</div>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill">
                                    <i class="fas fa-user-slash me-1"></i> Suspendidos
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sección 2: Barra de Herramientas -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-4">
                                <div class="input-group search-container">
                                    <span class="input-group-text bg-white">
                                        <i class="fas fa-search"></i>
                                    </span>
                                    <input type="text" class="form-control" id="searchUsuario" placeholder="Buscar por nombre, DNI, email...">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" id="filtroMenor">
                                    <option value="todos">Todos los usuarios</option>
                                    <option value="menores">Solo Menores (&lt; 18)</option>
                                    <option value="mayores">Solo Mayores (&ge; 18)</option>
                                    <option value="inactivos">Inactividad prolongada (&gt; 1 año)</option>
                                    <option value="suspendidos">Inactivos / Suspendidos</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <div class="d-flex gap-2 justify-content-md-end toolbar-buttons">
                                    <button class="btn btn-outline-secondary" id="btnLimpiarFiltros" title="Limpiar filtros">
                                        <i class="fas fa-filter-circle-xmark"></i>
                                    </button>
                                    <button class="btn btn-primary" id="btnNuevoUsuario">
                                        <i class="fas fa-user-plus me-2"></i> Nuevo Usuario
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sección 3: Tabla de Usuarios -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-0">
                        <div class="table-responsive table-responsive-tablet">
                            <table class="table table-usuarios mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Usuario</th>
                                        <th>Email</th>
                                        <th class="col-documento">DNI</th>
                                        <th>Teléfono</th>
                                        <th class="col-edad">Edad</th>
                                        <th>Tutor Legal</th>
                                        <th class="col-documento">Doc. Autorización</th>
                                        <th class="text-end pe-4">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyUsuarios">
                                    <!-- Contenido dinámico renderizado por JS -->
                                    <tr>
                                        <td colspan="9">
                                            <div class="loading-container">
                                                <div class="spinner-border spinner-usuarios" role="status">
                                                    <span class="visually-hidden">Loading...</span>
                                                </div>
                                                <div class="loading-texto">Cargando...</div>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light border-0 py-3">
                        <small class="text-muted" id="stat-mostrando">Cargando directorio...</small>
                    </div>
                </div>
            </div> <!-- End tab-usuarios -->
            <?php endif; ?>

            <?php if (tienePermiso('ver_consultas')): ?>
            <!-- TAB 4: CONSULTAS -->
            <div class="tab-pane fade" id="tab-consultas" role="tabpanel">

                <!-- Sub-navegación interna -->
                <ul class="nav nav-pills mb-4" id="consultas-pills" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="sub-tab-log-btn" data-bs-toggle="pill"
                                data-bs-target="#sub-tab-log" type="button" role="tab">
                            <i class="fas fa-history me-1"></i>Log de Estado
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="sub-tab-plazas-btn" data-bs-toggle="pill"
                                data-bs-target="#sub-tab-plazas" type="button" role="tab">
                            <i class="fas fa-clock me-1"></i>Plazas Ocupación Prolongada
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="sub-tab-act-plaza" data-bs-toggle="pill"
                                data-bs-target="#sub-tab-actividad-plaza" type="button" role="tab">
                            <i class="fas fa-door-open me-1"></i>Actividad por Plaza
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="sub-tab-act-usr-btn" data-bs-toggle="pill"
                                data-bs-target="#sub-tab-actividad-usuario" type="button" role="tab">
                            <i class="fas fa-user-clock me-1"></i>Actividad por Usuario
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="consultas-pills-content">

                    <!-- ═══════════════════════════════════════════════════ -->
                    <!-- SUB 1: Log de Estado                               -->
                    <!-- ═══════════════════════════════════════════════════ -->
                    <div class="tab-pane fade show active" id="sub-tab-log" role="tabpanel">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-history text-primary me-2"></i>Historial Log de Estado de Usuarios</h5>
                                <!-- Toolbar -->
                                <div class="d-flex gap-2 align-items-center">
                                    <!-- Toggle vista -->
                                    <div class="btn-group btn-group-sm view-toggle" role="group">
                                        <button type="button" class="btn active" id="btn-table-log" title="Vista tabla">
                                            <i class="fas fa-table"></i>
                                        </button>
                                        <button type="button" class="btn" id="btn-cards-log" title="Vista tarjetas">
                                            <i class="fas fa-grip-horizontal"></i>
                                        </button>
                                    </div>
                                    <!-- Export -->
                                    <div class="export-bar">
                                        <button class="btn-export-excel" id="btn-excel-log">
                                            <i class="fas fa-file-excel me-1"></i>Excel
                                        </button>
                                        <button class="btn-export-pdf" id="btn-pdf-log">
                                            <i class="fas fa-file-pdf me-1"></i>PDF
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <!-- Filter Bar -->
                            <div class="filter-bar" id="filter-bar-log">
                                <div class="filter-group">
                                    <label class="filter-label">Usuario</label>
                                    <select id="log-usuario-s2" name="usuario_correo" style="width:100%"></select>
                                </div>
                                <div class="filter-group" style="min-width:130px;flex:0 0 130px">
                                    <label class="filter-label">Desde</label>
                                    <input type="date" class="form-control form-control-sm" id="log-fecha-inicio" name="fecha_inicio">
                                </div>
                                <div class="filter-group" style="min-width:130px;flex:0 0 130px">
                                    <label class="filter-label">Hasta</label>
                                    <input type="date" class="form-control form-control-sm" id="log-fecha-fin" name="fecha_fin">
                                </div>
                                <div class="filter-group" style="min-width:170px;flex:0 0 170px">
                                    <label class="filter-label">Tipo Evento</label>
                                    <select id="log-tipo-evento" name="tipo_evento" style="width:100%">
                                        <option value="">Todos</option>
                                        <option value="INACTIVACION">Inactivación</option>
                                        <option value="ACTIVACION">Activación</option>
                                    </select>
                                </div>
                                <div class="filter-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-reset-log" title="Limpiar filtros">
                                        <i class="fas fa-filter-circle-xmark me-1"></i>Reset
                                    </button>
                                </div>
                            </div>
                            <!-- Tabla + Cards -->
                            <div class="card-body p-3">
                                <div class="dt-table-wrap">
                                    <div class="table-responsive">
                                        <table id="dt-log-estado" class="table table-consultas table-hover align-middle w-100"></table>
                                    </div>
                                </div>
                                <div id="cards-log" style="display:none"></div>
                            </div>
                        </div>
                    </div>

                    <!-- ═══════════════════════════════════════════════════ -->
                    <!-- SUB 2: Plazas Ocupación Prolongada                 -->
                    <!-- ═══════════════════════════════════════════════════ -->
                    <div class="tab-pane fade" id="sub-tab-plazas" role="tabpanel">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-clock text-warning me-2"></i>Plazas con Ocupación Prolongada</h5>
                                <div class="d-flex gap-2 align-items-center">
                                    <div class="btn-group btn-group-sm view-toggle" role="group">
                                        <button type="button" class="btn active" id="btn-table-plazas"><i class="fas fa-table"></i></button>
                                        <button type="button" class="btn" id="btn-cards-plazas"><i class="fas fa-grip-horizontal"></i></button>
                                    </div>
                                    <div class="export-bar">
                                        <button class="btn-export-excel" id="btn-excel-plazas"><i class="fas fa-file-excel me-1"></i>Excel</button>
                                        <button class="btn-export-pdf" id="btn-pdf-plazas"><i class="fas fa-file-pdf me-1"></i>PDF</button>
                                    </div>
                                </div>
                            </div>
                            <!-- Filter Bar -->
                            <div class="filter-bar" id="filter-bar-plazas">
                                <div class="filter-group" style="min-width:120px;flex:0 0 140px">
                                    <label class="filter-label">Horas ocupadas ≥</label>
                                    <input type="number" class="form-control form-control-sm" id="po-horas" name="horas_limite"
                                           min="1" max="8760" value="24" placeholder="24">
                                    <span class="form-text" style="font-size:.7rem">Def: 24h = 1 día</span>
                                </div>
                                <div class="filter-group">
                                    <label class="filter-label">BiciParking</label>
                                    <select id="po-apbi-s2" name="apbi_id" style="width:100%">
                                        <option value="">Todos</option>
                                        <?php if (!empty($apbis)): foreach ($apbis as $apbi): ?>
                                        <option value="<?= htmlspecialchars($apbi['apbi_id']) ?>"><?= htmlspecialchars($apbi['apbi_description']) ?></option>
                                        <?php endforeach; endif; ?>
                                    </select>
                                </div>
                                <div class="filter-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-reset-plazas">
                                        <i class="fas fa-filter-circle-xmark me-1"></i>Reset
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                <!-- Stats dinámicas -->
                                <div id="stats-plazas" class="mb-3"></div>
                                <div class="dt-table-wrap">
                                    <div class="table-responsive">
                                        <table id="dt-plazas" class="table table-consultas table-hover align-middle w-100"></table>
                                    </div>
                                </div>
                                <div id="cards-plazas" style="display:none"></div>
                            </div>
                        </div>
                    </div>

                    <!-- ═══════════════════════════════════════════════════ -->
                    <!-- SUB 3: Actividad por Plaza                         -->
                    <!-- ═══════════════════════════════════════════════════ -->
                    <div class="tab-pane fade" id="sub-tab-actividad-plaza" role="tabpanel">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-door-open text-success me-2"></i>Informe de Actividad por Plaza</h5>
                                <div class="d-flex gap-2 align-items-center">
                                    <div class="btn-group btn-group-sm view-toggle" role="group">
                                        <button type="button" class="btn active" id="btn-table-plaza"><i class="fas fa-table"></i></button>
                                        <button type="button" class="btn" id="btn-cards-plaza"><i class="fas fa-grip-horizontal"></i></button>
                                    </div>
                                    <div class="export-bar">
                                        <button class="btn-export-excel" id="btn-excel-plaza"><i class="fas fa-file-excel me-1"></i>Excel</button>
                                        <button class="btn-export-pdf" id="btn-pdf-plaza"><i class="fas fa-file-pdf me-1"></i>PDF</button>
                                    </div>
                                </div>
                            </div>
                            <!-- Filter Bar -->
                            <div class="filter-bar" id="filter-bar-plaza">
                                <div class="filter-group">
                                    <label class="filter-label">BiciParking</label>
                                    <select id="ap-apbi-s2" name="apbi_id" style="width:100%">
                                        <option value="">Todos</option>
                                        <?php if (!empty($apbis)): foreach ($apbis as $apbi): ?>
                                        <option value="<?= htmlspecialchars($apbi['apbi_id']) ?>"><?= htmlspecialchars($apbi['apbi_description']) ?></option>
                                        <?php endforeach; endif; ?>
                                    </select>
                                </div>
                                <div class="filter-group">
                                    <label class="filter-label">Plaza</label>
                                    <select id="ap-pla-s2" name="pla_id" style="width:100%"></select>
                                </div>
                                <div class="filter-group" style="min-width:130px;flex:0 0 130px">
                                    <label class="filter-label">Desde <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control form-control-sm" id="ap-fecha-inicio" name="fecha_inicio">
                                </div>
                                <div class="filter-group" style="min-width:130px;flex:0 0 130px">
                                    <label class="filter-label">Hasta <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control form-control-sm" id="ap-fecha-fin" name="fecha_fin">
                                </div>
                                <div class="filter-group">
                                    <label class="filter-label">Acción</label>
                                    <select id="ap-accion-s2" name="accion" style="width:100%"></select>
                                </div>
                                <div class="filter-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-reset-plaza">
                                        <i class="fas fa-filter-circle-xmark me-1"></i>Reset
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                <div class="dt-table-wrap">
                                    <div class="table-responsive">
                                        <table id="dt-act-plaza" class="table table-consultas table-hover align-middle w-100"></table>
                                    </div>
                                </div>
                                <div id="cards-plaza" style="display:none"></div>
                                <!-- Gráfico global -->
                                <div class="card border-0 bg-light p-3 mt-3">
                                    <h6 class="text-muted mb-2"><i class="fas fa-chart-bar me-1"></i>Actividad por Fecha (global)</h6>
                                    <canvas id="chart-act-plaza" height="100"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ═══════════════════════════════════════════════════ -->
                    <!-- SUB 4: Actividad por Usuario                       -->
                    <!-- ═══════════════════════════════════════════════════ -->
                    <div class="tab-pane fade" id="sub-tab-actividad-usuario" role="tabpanel">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-user-clock text-info me-2"></i>Informe de Actividad por Usuario</h5>
                                <div class="d-flex gap-2 align-items-center">
                                    <div class="btn-group btn-group-sm view-toggle" role="group">
                                        <button type="button" class="btn active" id="btn-table-usuario"><i class="fas fa-table"></i></button>
                                        <button type="button" class="btn" id="btn-cards-usuario"><i class="fas fa-grip-horizontal"></i></button>
                                    </div>
                                    <div class="export-bar">
                                        <button class="btn-export-excel" id="btn-excel-usuario"><i class="fas fa-file-excel me-1"></i>Excel</button>
                                        <button class="btn-export-pdf" id="btn-pdf-usuario"><i class="fas fa-file-pdf me-1"></i>PDF</button>
                                    </div>
                                </div>
                            </div>
                            <!-- Filter Bar -->
                            <div class="filter-bar" id="filter-bar-usuario">
                                <div class="filter-group">
                                    <label class="filter-label">Usuario App</label>
                                    <select id="au-usuario-s2" name="usuario" style="width:100%"></select>
                                </div>
                                <div class="filter-group" style="min-width:130px;flex:0 0 130px">
                                    <label class="filter-label">Desde</label>
                                    <input type="date" class="form-control form-control-sm" id="au-fecha-inicio" name="fecha_inicio">
                                </div>
                                <div class="filter-group" style="min-width:130px;flex:0 0 130px">
                                    <label class="filter-label">Hasta</label>
                                    <input type="date" class="form-control form-control-sm" id="au-fecha-fin" name="fecha_fin">
                                </div>
                                <div class="filter-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-reset-usuario">
                                        <i class="fas fa-filter-circle-xmark me-1"></i>Reset
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                <!-- Info del usuario -->
                                <div id="info-usuario-banner" style="display:none"></div>
                                <div class="dt-table-wrap">
                                    <div class="table-responsive">
                                        <table id="dt-act-usuario" class="table table-consultas table-hover align-middle w-100"></table>
                                    </div>
                                </div>
                                <div id="cards-usuario" style="display:none"></div>
                                <!-- Gráfico global -->
                                <div class="card border-0 bg-light p-3 mt-3">
                                    <h6 class="text-muted mb-2"><i class="fas fa-chart-bar me-1"></i>Acciones por Fecha (global)</h6>
                                    <canvas id="chart-act-usuario" height="100"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                </div><!-- End consultas-pills-content -->
            </div><!-- End tab-consultas -->
            <?php endif; ?>

            <?php if (tienePermiso('ver_analitica')): ?>
            <!-- TAB 5: ANALÍTICA AVANZADA -->
            <div class="tab-pane fade" id="tab-analitica" role="tabpanel">

                <!-- Sub-navegación interna -->
                <ul class="nav nav-pills mb-4" id="analitica-pills" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="sub-analitica-resumen-btn"
                                data-bs-toggle="pill" data-bs-target="#sub-analitica-resumen"
                                type="button" role="tab">
                            <i class="fas fa-gauge-high me-1"></i>Resumen
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="sub-analitica-rendimiento-btn"
                                data-bs-toggle="pill" data-bs-target="#sub-analitica-rendimiento"
                                type="button" role="tab">
                            <i class="fas fa-chart-line me-1"></i>Rendimiento
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="sub-analitica-comportamiento-btn"
                                data-bs-toggle="pill" data-bs-target="#sub-analitica-comportamiento"
                                type="button" role="tab">
                            <i class="fas fa-brain me-1"></i>Comportamiento
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="sub-analitica-detalle-btn"
                                data-bs-toggle="pill" data-bs-target="#sub-analitica-detalle"
                                type="button" role="tab">
                            <i class="fas fa-magnifying-glass-plus me-1"></i>Detalle
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="analitica-pills-content">

                    <div class="tab-pane fade show active" id="sub-analitica-resumen" role="tabpanel">
                        <?php include __DIR__ . '/modules/analytics/views/resumen.php'; ?>
                    </div>

                    <div class="tab-pane fade" id="sub-analitica-rendimiento" role="tabpanel">
                        <?php include __DIR__ . '/modules/analytics/views/rendimiento.php'; ?>
                    </div>

                    <div class="tab-pane fade" id="sub-analitica-comportamiento" role="tabpanel">
                        <?php include __DIR__ . '/modules/analytics/views/comportamiento.php'; ?>
                    </div>

                    <div class="tab-pane fade" id="sub-analitica-detalle" role="tabpanel">
                        <?php include __DIR__ . '/modules/analytics/views/detalle.php'; ?>
                    </div>

                </div><!-- End analitica-pills-content -->
            </div><!-- End tab-analitica -->
            <?php endif; ?>

        </div> <!-- End mainTabsContent -->
    </main>

    <!-- Modal Usuario -->
    <div class="modal fade modal-usuarios" id="modalUsuario" tabindex="-1" aria-labelledby="modalUsuarioTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalUsuarioTitle">Nuevo Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="formUsuario" novalidate enctype="multipart/form-data">
                        <input type="hidden" id="idUsuario" name="id">
                        
                        <!-- Datos Personales -->
                        <h6 class="mb-3 text-muted text-uppercase small fw-bold">Datos Personales</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-12">
                                <label for="nombre" class="form-label campo-obligatorio">Nombre Completo</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                                <div class="invalid-feedback">El nombre completo es obligatorio</div>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label height-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                                <div class="invalid-feedback">Email inválido</div>
                            </div>
                            <div class="col-md-6">
                                <label for="dni" class="form-label campo-obligatorio">DNI / NIE</label>
                                <input type="text" class="form-control" id="dni" name="dni" required>
                                <div class="invalid-feedback" id="dniFeedback">DNI obligatorio o ya registrado</div>
                            </div>
                            <div class="col-md-6">
                                <label for="telefono" class="form-label height-label">Teléfono</label>
                                <input type="tel" class="form-control" id="telefono" name="telefono">
                            </div>
                            <div class="col-md-6">
                                <label for="fechaNacimiento" class="form-label campo-obligatorio">Fecha de Nacimiento</label>
                                <input type="date" class="form-control" id="fechaNacimiento" name="fecha_nacimiento" required>
                                <div class="mt-2 small fw-bold" id="textoEdadCalculada"></div>
                                <div class="invalid-feedback">Fecha obligatoria</div>
                            </div>
                        </div>

                        <!-- Sección Menores -->
                        <div id="seccionMenores" class="seccion-menores" style="display: none;">
                            <div class="alert-menores">
                                <i class="fas fa-exclamation-triangle fa-lg"></i>
                                <div>
                                    <strong>Usuario Menor de Edad detectado</strong>
                                    <div class="small">Es obligatorio registrar un tutor legal y adjuntar la autorización firmada en PDF.</div>
                                </div>
                            </div>
                            
                            <h6 class="mb-3 text-muted text-uppercase small fw-bold">Datos del Tutor Legal</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="nombreTutor" class="form-label">Nombre Completo del Tutor</label>
                                    <input type="text" class="form-control" id="nombreTutor" name="nombre_tutor">
                                    <div class="invalid-feedback">El nombre del tutor es obligatorio para menores</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="telefonoTutor" class="form-label height-label">Teléfono del Tutor</label>
                                    <input type="tel" class="form-control" id="telefonoTutor" name="telefono_tutor">
                                </div>
                                <div class="col-12 mt-3">
                                    <label for="documentoAdjunto" class="form-label height-label">Autorización Firmada (PDF)</label>
                                    <input type="file" class="form-control" id="documentoAdjunto" name="documento_autorizacion" accept="application/pdf">
                                    <div class="form-text">Tamaño máximo 5MB. Solo formato PDF.</div>
                                    <div class="invalid-feedback">La autorización es obligatoria al registrar un menor</div>
                                    
                                    <div id="documentoActualBox" class="mt-2" style="display: none;">
                                        <!-- Documento existente cargado -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary px-4" id="btnGuardarUsuario">Crear Usuario</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCambiarPassword" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Cambiar Contraseña</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <form id="formCambiarPassword" autocomplete="off">
                        <input type="hidden" name="csrf_token" id="csrf_token_pwd" value="<?php echo generarTokenCSRF(); ?>">

                        <div class="mb-3">
                            <label for="password_actual" class="form-label">Contraseña actual</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password_actual" name="password_actual" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePwdActual" aria-label="Mostrar u ocultar contraseña actual">
                                    <i class="fas fa-eye" id="iconPwdActual"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password_nueva" class="form-label">Nueva contraseña</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password_nueva" name="password_nueva" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePwdNueva" aria-label="Mostrar u ocultar nueva contraseña">
                                    <i class="fas fa-eye" id="iconPwdNueva"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmar" class="form-label">Confirmar nueva contraseña</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password_confirmar" name="password_confirmar" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePwdConfirmar" aria-label="Mostrar u ocultar confirmación">
                                    <i class="fas fa-eye" id="iconPwdConfirmar"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" id="btnCambiarPassword">Guardar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Confirmar Eliminar -->
    <div class="modal fade" id="modalConfirmarEliminar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-body p-4 text-center">
                    <div class="mb-3">
                        <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                            <i class="fas fa-trash-alt fa-2x"></i>
                        </div>
                    </div>
                    <h5 class="mb-2 fw-bold">¿Eliminar usuario?</h5>
                    <p class="text-muted mb-4">
                        Estás a punto de eliminar al usuario <strong id="nombreUsuarioEliminar" class="text-dark"></strong>.<br>
                        Esta acción no se puede deshacer.
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-danger px-4" id="btnConfirmarEliminar">Sí, Eliminar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalSuspenderUsuario" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Suspender usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Correo</label>
                        <input type="text" class="form-control" id="suspenderUsuarioEmail" readonly>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Inactivo hasta</label>
                        <input type="datetime-local" class="form-control" id="suspenderUsuarioHasta" required>
                        <small class="text-muted">El usuario quedará bloqueado hasta la fecha/hora indicada.</small>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-warning" id="btnConfirmarSuspenderUsuario">Suspender</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Modal Export Actividad por Plaza (rango de fechas sin límite) ── -->
    <?php if (tienePermiso('ver_consultas')): ?>
    <div class="modal fade" id="modalExportPlaza" tabindex="-1" aria-labelledby="modalExportPlazaTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalExportPlazaTitle">
                        <i class="fas fa-download me-2 text-success"></i>Exportar Actividad por Plaza
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body px-4 pb-2">
                    <p class="text-muted small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        La tabla muestra máximo 90 días. El export puede abarcar <strong>hasta 1 año</strong>.
                    </p>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Desde <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="exp-plaza-desde">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Hasta <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="exp-plaza-hasta">
                        </div>
                    </div>
                    <div id="exp-plaza-aviso" class="alert alert-warning py-2 small mt-3 d-none">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <span id="exp-plaza-aviso-txt"></span>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="exp-plaza-btn-excel">
                        <i class="fas fa-file-excel me-1"></i>Excel
                    </button>
                    <button type="button" class="btn btn-danger" id="exp-plaza-btn-pdf">
                        <i class="fas fa-file-pdf me-1"></i>PDF
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Modal Export Log de Estado ── -->
    <div class="modal fade" id="modalExportLog" tabindex="-1" aria-labelledby="modalExportLogTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalExportLogTitle">
                        <i class="fas fa-download me-2 text-primary"></i>Exportar Log de Estado
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body px-4 pb-2">
                    <p class="text-muted small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        La tabla muestra máximo 90 días. El export puede abarcar <strong>hasta 1 año</strong>.
                    </p>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Desde <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="exp-log-desde">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Hasta <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="exp-log-hasta">
                        </div>
                    </div>
                    <div id="exp-log-aviso" class="alert alert-warning py-2 small mt-3 d-none">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <span id="exp-log-aviso-txt"></span>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="exp-log-btn-excel">
                        <i class="fas fa-file-excel me-1"></i>Excel
                    </button>
                    <button type="button" class="btn btn-danger" id="exp-log-btn-pdf">
                        <i class="fas fa-file-pdf me-1"></i>PDF
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Modal Export Actividad por Usuario ── -->
    <div class="modal fade" id="modalExportUsuario" tabindex="-1" aria-labelledby="modalExportUsuarioTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalExportUsuarioTitle">
                        <i class="fas fa-download me-2 text-info"></i>Exportar Actividad por Usuario
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body px-4 pb-2">
                    <p class="text-muted small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        La tabla muestra máximo 90 días. El export puede abarcar <strong>hasta 1 año</strong>.
                    </p>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Desde <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="exp-usr-desde">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Hasta <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="exp-usr-hasta">
                        </div>
                    </div>
                    <div id="exp-usr-aviso" class="alert alert-warning py-2 small mt-3 d-none">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <span id="exp-usr-aviso-txt"></span>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="exp-usr-btn-excel">
                        <i class="fas fa-file-excel me-1"></i>Excel
                    </button>
                    <button type="button" class="btn btn-danger" id="exp-usr-btn-pdf">
                        <i class="fas fa-file-pdf me-1"></i>PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Modal Ayuda y Documentación ── -->
    <div class="modal fade" id="modalAyuda" tabindex="-1" aria-labelledby="modalAyudaTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content modal-ayuda-content shadow">
                <div class="modal-header modal-ayuda-header border-0 pb-3">
                    <h5 class="modal-title fw-bold" id="modalAyudaTitle">
                        <i class="fas fa-book-open me-2"></i>Centro de Ayuda
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4 bg-white" style="max-height: 70vh; overflow-y: auto;">
                    
                    <div class="d-flex align-items-center justify-content-between mb-4 bg-light p-3 rounded border">
                        <div>
                            <h6 class="mb-1 fw-bold text-dark"><i class="fas fa-route me-2 text-primary"></i>Tour Rápido</h6>
                            <p class="mb-0 small text-muted">Aprende a navegar por los módulos de BiciEspai paso a paso.</p>
                        </div>
                        <button class="btn btn-primary btn-sm px-3 shadow-sm" id="btnIniciarTour">
                            <i class="fas fa-play me-1"></i> Iniciar
                        </button>
                    </div>

                    <h6 class="ayuda-section-title"><i class="fas fa-map me-2"></i>Vista Mapa</h6>
                    <p class="small text-muted mb-3">Muestra un mapa interactivo con todos los aparcabicis. Los colores de los marcadores indican su estado. Haz clic en un marcador para ver información básica y saltar al Dashboard.</p>

                    <h6 class="ayuda-section-title"><i class="fas fa-list me-2"></i>Dashboard</h6>
                    <p class="small text-muted mb-3">Selecciona un aparcabicis en la lista lateral para ver el estado en tiempo real de todas sus puertas. Los indicadores de colores muestran qué plazas están <span class="badge bg-success">Libres</span>, <span class="badge bg-warning text-dark">Reservadas</span> u <span class="badge bg-danger">Ocupadas</span>. Si tienes permisos, podrás forzar aperturas o cierres desde la tarjeta de cada puerta.</p>

                    <h6 class="ayuda-section-title"><i class="fas fa-users me-2"></i>Gestión de Usuarios</h6>
                    <p class="small text-muted mb-3">Directorio principal de los usuarios de la aplicación móvil. Puedes buscar por cualquier campo, filtrar por rango de edad o inactividad usando los atajos superiores. Permite registrar usuarios, suspender cuentas temporalmente o eliminar registros.</p>

                    <h6 class="ayuda-section-title"><i class="fas fa-magnifying-glass-chart me-2"></i>Consultas y Reportes</h6>
                    <ul class="small text-muted mb-3">
                        <li><strong>Log de Estado:</strong> Historial de inactivaciones/activaciones automáticas.</li>
                        <li><strong>Ocupación Prolongada:</strong> Detecta bicicletas aparcadas por más de 24 horas (ajustable).</li>
                        <li><strong>Actividad por Plaza:</strong> Historial detallado de todas las aperturas y reservas de una puerta específica.</li>
                        <li><strong>Actividad por Usuario:</strong> Trazabilidad completa de las acciones que realiza un usuario.</li>
                    </ul>

                    <?php if (tienePermiso('ver_analitica')): ?>
                    <h6 class="ayuda-section-title"><i class="fas fa-chart-line me-2"></i>Analítica Avanzada</h6>
                    <p class="small text-muted mb-3">Accede a gráficos e indicadores de rendimiento (KPIs). Puedes analizar la evolución de ocupación general, ver métricas separadas por cada ciudad y exportar los resultados para informes de dirección.</p>
                    <?php endif; ?>

                    <h6 class="ayuda-section-title"><i class="fas fa-shield-halved me-2"></i>Seguridad y Sesión</h6>
                    <p class="small text-muted mb-0">El sistema cerrará tu sesión automáticamente tras 5 minutos de inactividad por seguridad. Puedes cambiar tu contraseña en cualquier momento desde el menú de usuario arriba a la derecha.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Permisos inyectados para JS -->
    <script>
        window.userPermissions = {
            crear_app: <?php echo tienePermiso('crear_app') ? 'true' : 'false'; ?>,
            editar_app: <?php echo tienePermiso('editar_app') ? 'true' : 'false'; ?>,
            borrar_app: <?php echo tienePermiso('borrar_app') ? 'true' : 'false'; ?>,
            ver_dashboard: <?php echo tienePermiso('ver_dashboard') ? 'true' : 'false'; ?>,
            ver_mapa: <?php echo tienePermiso('ver_mapa') ? 'true' : 'false'; ?>,
            suspender: <?php echo tienePermiso('suspender') ? 'true' : 'false'; ?>,
            ver_consultas: <?php echo tienePermiso('ver_consultas') ? 'true' : 'false'; ?>,
            ver_analitica: <?php echo tienePermiso('ver_analitica') ? 'true' : 'false'; ?>,
            is_admin: <?php echo esAdmin() ? 'true' : 'false'; ?>
        };
        window.csrfToken = "<?php echo generarTokenCSRF(); ?>";
    </script>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" 
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" 
            crossorigin=""></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- SweetAlert2 (Para mapas o lo existente) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- jQuery (requerido por DataTables y Select2) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>

    <!-- Custom JS -->
    <script src="https://cdn.jsdelivr.net/npm/shepherd.js@11.0.1/dist/js/shepherd.min.js"></script>
    <script src="js/ayuda.js?v=<?= filemtime('js/ayuda.js') ?>"></script>
    <script src="js/mapa.js?v=<?= filemtime('js/mapa.js') ?>"></script>
    <script src="js/dashboard.js?v=<?= filemtime('js/dashboard.js') ?>"></script>
    <!-- Módulo de Usuarios -->
    <script src="js/usuarios.js?v=<?= filemtime('js/usuarios.js') ?>"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <?php if (tienePermiso('ver_consultas')): ?>
    <!-- DataTables + Buttons + ColVis -->
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.colVis.min.js"></script>
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- Módulo de Consultas -->
    <script src="js/consultas.js?v=<?= filemtime('js/consultas.js') ?>"></script>
    <?php endif; ?>
    
    <script>
        /**
         * Script principal de integración
         */
        let mapaAparcabicis;
        let aparcabiciSeleccionadoId = null;

        // Inicializar cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            console.log('🚀 Inicializando aplicación...');

            function togglePassword(inputSelector, iconSelector) {
                const input = document.querySelector(inputSelector);
                const icon = document.querySelector(iconSelector);
                if (!input || !icon) return;
                const isPassword = input.getAttribute('type') === 'password';
                input.setAttribute('type', isPassword ? 'text' : 'password');
                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);
            }

            document.getElementById('togglePwdActual')?.addEventListener('click', function() {
                togglePassword('#password_actual', '#iconPwdActual');
            });

            document.getElementById('togglePwdNueva')?.addEventListener('click', function() {
                togglePassword('#password_nueva', '#iconPwdNueva');
            });

            document.getElementById('togglePwdConfirmar')?.addEventListener('click', function() {
                togglePassword('#password_confirmar', '#iconPwdConfirmar');
            });

            try {
                const currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
                $('#themeToggle').prop('checked', currentTheme === 'dark');
            } catch (e) {}

            $('#themeToggle').on('change', function() {
                const theme = this.checked ? 'dark' : 'light';
                document.documentElement.setAttribute('data-bs-theme', theme);
                try {
                    localStorage.setItem('dashboard_theme', theme);
                } catch (e) {}
            });

            $('#formCambiarPassword').on('submit', function(e) {
                e.preventDefault();

                const btn = $('#btnCambiarPassword');
                btn.prop('disabled', true);

                $.ajax({
                    url: 'ajax/auth/cambiar_password.php',
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        password_actual: $('#password_actual').val(),
                        password_nueva: $('#password_nueva').val(),
                        password_confirmar: $('#password_confirmar').val(),
                        csrf_token: $('#csrf_token_pwd').val()
                    },
                    success: function(resp) {
                        if (resp && resp.success) {
                            toastr.success(resp.mensaje || 'Contraseña actualizada');
                            $('#formCambiarPassword')[0].reset();
                            const modalEl = document.getElementById('modalCambiarPassword');
                            const modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        } else {
                            toastr.error((resp && resp.mensaje) ? resp.mensaje : 'No se pudo actualizar la contraseña');
                        }
                    },
                    error: function() {
                        toastr.error('Error de conexión. Inténtalo de nuevo');
                    },
                    complete: function() {
                        btn.prop('disabled', false);
                    }
                });
            });
            
            // Inicializar el mapa
            inicializarMapa();
            
            // Inicializar el dashboard (cargar lista de aparcabicis)
            if (typeof loadAparcabicis === 'function') {
                loadAparcabicis();
            }
            
            // Configurar eventos de los tabs
            configurarTabs();
            
            // Actualización automática cada 30 segundos (solo en vista activa)
            setInterval(actualizarVistaActiva, 30000);
        });

        /**
         * Inicializa el mapa de Leaflet
         */
        function inicializarMapa() {
            try {
                if (typeof MapaAparcabicis === 'function') {
                    mapaAparcabicis = new MapaAparcabicis();
                    mapaAparcabicis.init('map', 39.5696, 2.6502, 13);
                    
                    // Configurar callback cuando se selecciona un aparcabicis
                    mapaAparcabicis.onSelect(function(aparcabici) {
                        console.log('📍 Seleccionado desde mapa:', aparcabici.nombre);
                        
                        // Cambiar a tab de dashboard
                        const tabDashboard = new bootstrap.Tab(document.getElementById('tab-dashboard-btn'));
                        tabDashboard.show();
                        
                        // Seleccionar aparcabicis en el dashboard
                        setTimeout(() => {
                            if (typeof seleccionarAparcabici === 'function') {
                                seleccionarAparcabici(aparcabici.id);
                            }
                        }, 300);
                    });
                    
                    console.log('✓ Mapa inicializado');
                }
            } catch (error) {
                console.error('✗ Error al inicializar mapa:', error);
            }
        }

        /**
         * Configura eventos de los tabs
         */
        function configurarTabs() {
            const tabMapaBtn = document.getElementById('tab-mapa-btn');
            const tabDashboardBtn = document.getElementById('tab-dashboard-btn');
            const tabUsuariosBtn = document.getElementById('tab-usuarios-btn');
            
            if (tabMapaBtn) {
                tabMapaBtn.addEventListener('shown.bs.tab', function() {
                    console.log('→ Vista: Mapa');
                    if (mapaAparcabicis) {
                        mapaAparcabicis.invalidateSize();
                    }
                });
            }
            
            if (tabDashboardBtn) {
                tabDashboardBtn.addEventListener('shown.bs.tab', function() {
                    console.log('→ Vista: Dashboard');
                });
            }

            if (tabUsuariosBtn) {
                tabUsuariosBtn.addEventListener('shown.bs.tab', function() {
                    console.log('→ Vista: Usuarios');
                    if (typeof gestionUsuarios !== 'undefined') {
                        // Opcional: refrescar lista
                        // gestionUsuarios.cargarUsuarios(); 
                    }
                });
            }
        }

        /**
         * Actualiza la vista activa
         */
        function actualizarVistaActiva() {
            const tabActivoBtn = document.querySelector('#mainTabs .nav-link.active');
            if(!tabActivoBtn) return;
            const tabActivo = tabActivoBtn.id;
            
            if (tabActivo === 'tab-mapa-btn' && mapaAparcabicis) {
                console.log('↻ Actualizando mapa...');
                mapaAparcabicis.actualizar();
            } else if (tabActivo === 'tab-dashboard-btn') {
                console.log('↻ Actualizando dashboard...');
                if (typeof actualizarDashboard === 'function') {
                    actualizarDashboard();
                }
            }
        }

        window.seleccionarAparcabiciDesdeMapa = function(aparcabiciId) {
            // Cambiar a vista mapa
            const tabMapa = new bootstrap.Tab(document.getElementById('tab-mapa-btn'));
            tabMapa.show();
            
            // Centrar en el aparcabicis
            setTimeout(() => {
                if (mapaAparcabicis) {
                    mapaAparcabicis.centrarEnAparcabici(aparcabiciId);
                }
            }, 300);
        };
    </script>
    <div class="app-copyright-footer">&copy; 2026 R3RECYMED S.L.</div>
</body>
</html>
