<?php
require_once __DIR__ . '/auth/middleware.php';
$usuario = requerirAutenticacion();
if (!esAdmin()) {
    header("Location: index.php");
    exit();
}
$puedeSuspender = tienePermiso('suspender');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Operadores - Dashboard Aparcabicis</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    
    <style>
        .table-operadores th { background: linear-gradient(135deg, #9b1c1c 0%, #6b0f1a 100%); font-weight: 600; color: #fff; }
        .table-operadores td { vertical-align: middle; }
        .permiso-badge { font-size: 0.75rem; margin-right: 4px; margin-bottom: 4px; display: inline-block; padding: 4px 8px; border-radius: 4px; }
        .permiso-si { background-color: #d1fae5; color: #065f46; border: 1px solid #10b981; }
        .permiso-no { background-color: #fee2e2; color: #991b1b; border: 1px solid #f87171; }
        .permiso-admin { background-color: #fce8e8; color: #800000; border: 1px solid #c0392b; font-weight: bold; }
        .table-operadores tbody tr { border-bottom: 3px solid #800000; }
        .table-operadores tbody tr:last-child { border-bottom: none; }
        /* btn-primary → granate */
        .btn-primary { background-color: #800000 !important; border-color: #800000 !important; color: #fff !important; }
        .btn-primary:hover { background-color: #6b0f1a !important; border-color: #6b0f1a !important; }
        .btn-primary:focus, .btn-primary:active { background-color: #5a0010 !important; border-color: #5a0010 !important; box-shadow: 0 0 0 0.25rem rgba(128,0,0,0.35) !important; }
        /* btn-outline-primary → granate outline */
        .btn-outline-primary { color: #800000 !important; border-color: #800000 !important; }
        .btn-outline-primary:hover { background-color: #800000 !important; color: #fff !important; }
        /* text-primary → granate */
        .text-primary { color: #800000 !important; }
        /* badge Admin → granate */
        .badge.bg-primary { background-color: #800000 !important; }
        /* Copyright footer */
        .app-copyright-footer { position: fixed; bottom: 10px; right: 14px; font-size: 0.72rem; color: #198754; pointer-events: none; z-index: 9999; font-weight: 500; }
    </style>
</head>
<body class="bg-light">
    
    <!-- Header -->
    <header class="bg-white shadow-sm border-bottom sticky-top mb-4">
        <div class="container-fluid py-3 px-4">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-4">
                    <h1 class="h4 mb-0 text-primary">
                        <i class="fas fa-user-shield me-2"></i>Gestión de Operadores
                    </h1>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Volver al Dashboard</a>
                </div>
            </div>
        </div>
    </header>

    <main class="container py-2">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-0 d-flex justify-content-between align-items-center py-3" style="background: linear-gradient(135deg, #9b1c1c 0%, #6b0f1a 100%);">
                <h5 class="mb-0 text-white"><i class="fas fa-users-cog me-2"></i>Directorio de Operadores</h5>
                <button class="btn btn-primary" onclick="abrirModalNuevo()">
                    <i class="fas fa-plus me-2"></i> Nuevo Operador
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-operadores mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Nombre</th>
                                <th>Email (Usuario)</th>
                                <th>Rol</th>
                                <th>Permisos Asignados</th>
                                <th class="text-end pe-4">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyOperadores">
                            <tr><td colspan="6" class="text-center py-4 text-muted">Cargando operadores...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Operador -->
    <div class="modal fade" id="modalOperador" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0" style="background: linear-gradient(135deg, #9b1c1c 0%, #6b0f1a 100%);">
                    <h5 class="modal-title fw-bold text-white" id="modalOperadorTitle">Nuevo Operador</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="formOperador" novalidate>
                        <input type="hidden" id="idUsuario" name="idUsuario">
                        
                        <div class="row g-3 mb-4">
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Nombre Completo</label>
                                <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" required>
                                <div class="invalid-feedback">Requerido</div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Email (Usuario de Acceso)</label>
                                <input type="email" class="form-control" id="usuario" name="usuario" required>
                                <div class="invalid-feedback">Email requerido y válido</div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Contraseña</label>
                                <input type="text" class="form-control" id="password" name="password" minlength="6">
                                <small class="text-muted" id="passwordHelp">Obligatoria para nuevos operadores.</small>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Rol</label>
                                <select class="form-select" id="rol" name="rol">
                                    <option value="operador">Operador (Permisos Personalizados)</option>
                                    <option value="admin">Administrador (Acceso Total)</option>
                                </select>
                            </div>
                        </div>

                        <div id="seccionPermisos">
                            <h6 class="mb-3 text-muted text-uppercase small fw-bold">Permisos Específicos</h6>
                            <div class="alert alert-light border">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="permiso_ver_dashboard" name="permiso_ver_dashboard" value="1">
                                    <label class="form-check-label" for="permiso_ver_dashboard">Acceso Pestaña: Dashboard</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="permiso_ver_mapa" name="permiso_ver_mapa" value="1">
                                    <label class="form-check-label" for="permiso_ver_mapa">Acceso Pestaña: Mapa</label>
                                </div>
                                <hr>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="permiso_crear_app" name="permiso_crear_app" value="1">
                                    <label class="form-check-label" for="permiso_crear_app">Crear Usuarios App (Alta Titulares)</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="permiso_editar_app" name="permiso_editar_app" value="1">
                                    <label class="form-check-label" for="permiso_editar_app">Editar Usuarios App (Modificar Titulares)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="permiso_borrar_app" name="permiso_borrar_app" value="1">
                                    <label class="form-check-label" for="permiso_borrar_app">Borrar Usuarios App (Eliminar Titulares)</label>
                                </div>
                                <hr>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="permiso_suspender" name="permiso_suspender" value="1">
                                    <label class="form-check-label" for="permiso_suspender">Suspender Usuarios Bici (Bloquear acceso temporal)</label>
                                </div>
                                <hr>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="permiso_ver_consultas" name="permiso_ver_consultas" value="1">
                                    <label class="form-check-label" for="permiso_ver_consultas">Ver Pestaña: Consultas (Informes y análisis)</label>
                                </div>
                                <hr>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="permiso_ver_analitica" name="permiso_ver_analitica" value="1">
                                    <label class="form-check-label" for="permiso_ver_analitica">Ver Pestaña: Analítica Avanzada (Gráficos y métricas)</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" id="btnGuardar">Guardar Operador</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="modal fade" id="modalEliminar" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-body p-4 text-center">
                    <div class="mb-3"><i class="fas fa-exclamation-triangle fa-3x text-danger"></i></div>
                    <h5>¿Eliminar Operador?</h5>
                    <p class="text-muted">Se eliminará el acceso de <strong id="nombreEliminar"></strong> al sistema.</p>
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-danger" id="btnConfirmarEliminar">Eliminar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        let operadores = [];
        let idEliminar = null;
        const puedeSuspender = <?php echo $puedeSuspender ? 'true' : 'false'; ?>;

        document.addEventListener('DOMContentLoaded', () => {
            cargarOperadores();

            document.getElementById('formOperador').addEventListener('submit', guardarOperador);
            document.getElementById('btnConfirmarEliminar').addEventListener('click', eliminarOperador);
            
            document.getElementById('rol').addEventListener('change', function() {
                const isOp = this.value === 'operador';
                const div = document.getElementById('seccionPermisos');
                if (isOp) { div.style.display = 'block'; } 
                else { div.style.display = 'none'; }
            });
        });

        async function cargarOperadores() {
            try {
                const res = await fetch('api/operadores/get_operadores.php');
                const result = await res.json();
                if (result.success) {
                    operadores = result.data;
                    renderTable();
                } else {
                    toastr.error(result.message);
                }
            } catch (e) {
                console.error(e);
                toastr.error("Error cargando operadores");
            }
        }

        function renderTable() {
            const tbody = document.getElementById('tbodyOperadores');
            tbody.innerHTML = '';
            
            operadores.forEach((op, i) => {
                let badgeRol = op.rol === 'admin' ? '<span class="badge bg-primary">Admin</span>' : '<span class="badge bg-secondary">Operador</span>';
                
                let htmlPermisos = '';
                if (op.rol === 'admin') {
                    htmlPermisos = '<span class="permiso-badge permiso-admin">Acceso Total</span>';
                } else {
                    htmlPermisos += badgePermiso('Dashboard', op.permiso_ver_dashboard);
                    htmlPermisos += badgePermiso('Mapa', op.permiso_ver_mapa);
                    htmlPermisos += badgePermiso('Crear App', op.permiso_crear_app);
                    htmlPermisos += badgePermiso('Editar App', op.permiso_editar_app);
                    htmlPermisos += badgePermiso('Borrar App', op.permiso_borrar_app);
                    htmlPermisos += badgePermiso('Suspender Bici', op.permiso_suspender);
                    htmlPermisos += badgePermiso('Consultas', op.permiso_ver_consultas);
                    htmlPermisos += badgePermiso('Analítica', op.permiso_ver_analitica);
                }

                tbody.innerHTML += `
                    <tr>
                        <td>${i + 1}</td>
                        <td class="fw-bold">${escapeHtml(op.nombre_completo)}</td>
                        <td>${escapeHtml(op.usuario)}</td>
                        <td>${badgeRol}</td>
                        <td style="max-width:300px;">${htmlPermisos}</td>
                        <td class="text-end pe-4">
                            <button class="btn btn-sm btn-outline-primary shadow-sm" onclick="abrirModalEditar(${op.idUsuario})" title="Editar"><i class="fas fa-pencil-alt"></i></button>
                            <button class="btn btn-sm btn-outline-danger shadow-sm ms-1" onclick="confirmarEliminar(${op.idUsuario}, '${escapeHtml(op.nombre_completo)}')" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>
                `;
            });
        }

        function badgePermiso(nombre, val) {
            if (val == 1) return `<span class="permiso-badge permiso-si"><i class="fas fa-check"></i> ${nombre}</span>`;
            return `<span class="permiso-badge permiso-no"><i class="fas fa-times"></i> ${nombre}</span>`;
        }

        function abrirModalNuevo() {
            document.getElementById('formOperador').reset();
            document.getElementById('idUsuario').value = '';
            document.getElementById('modalOperadorTitle').innerText = 'Nuevo Operador';
            document.getElementById('password').setAttribute('required', 'required');
            document.getElementById('passwordHelp').innerText = 'Obligatoria para nuevos operadores.';
            document.getElementById('permiso_suspender').checked = false;
            document.getElementById('rol').dispatchEvent(new Event('change'));
            
            const m = new bootstrap.Modal(document.getElementById('modalOperador'));
            m.show();
        }

        function abrirModalEditar(id) {
            const op = operadores.find(o => o.idUsuario == id);
            if (!op) return;

            document.getElementById('formOperador').reset();
            document.getElementById('idUsuario').value = op.idUsuario;
            document.getElementById('usuario').value = op.usuario;
            document.getElementById('nombre_completo').value = op.nombre_completo;
            document.getElementById('rol').value = op.rol;
            
            document.getElementById('password').removeAttribute('required');
            document.getElementById('passwordHelp').innerText = 'Déjalo en blanco para mantener la contraseña actual.';
            
            document.getElementById('permiso_ver_dashboard').checked = op.permiso_ver_dashboard == 1;
            document.getElementById('permiso_ver_mapa').checked = op.permiso_ver_mapa == 1;
            document.getElementById('permiso_crear_app').checked = op.permiso_crear_app == 1;
            document.getElementById('permiso_editar_app').checked = op.permiso_editar_app == 1;
            document.getElementById('permiso_borrar_app').checked = op.permiso_borrar_app == 1;
            document.getElementById('permiso_suspender').checked = op.permiso_suspender == 1;
            document.getElementById('permiso_ver_consultas').checked = op.permiso_ver_consultas == 1;
            document.getElementById('permiso_ver_analitica').checked = op.permiso_ver_analitica == 1;

            document.getElementById('modalOperadorTitle').innerText = 'Editar Operador';
            document.getElementById('rol').dispatchEvent(new Event('change'));

            const m = new bootstrap.Modal(document.getElementById('modalOperador'));
            m.show();
        }

        async function guardarOperador(e) {
            e.preventDefault();
            const form = e.target;
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }
            
            const btn = document.getElementById('btnGuardar');
            btn.disabled = true;
            btn.innerHTML = 'Guardando...';

            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            try {
                const res = await fetch('api/operadores/save_operador.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                const result = await res.json();
                
                if (result.success) {
                    toastr.success(result.message);
                    bootstrap.Modal.getInstance(document.getElementById('modalOperador')).hide();
                    cargarOperadores();
                } else {
                    toastr.error(result.message);
                }
            } catch (e) {
                console.error(e);
                toastr.error('Error al contactar con el servidor');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Guardar Operador';
            }
        }

        function confirmarEliminar(id, nombre) {
            idEliminar = id;
            document.getElementById('nombreEliminar').innerText = nombre;
            const m = new bootstrap.Modal(document.getElementById('modalEliminar'));
            m.show();
        }

        async function eliminarOperador() {
            if (!idEliminar) return;
            const btn = document.getElementById('btnConfirmarEliminar');
            btn.disabled = true;
            btn.innerHTML = 'Eliminando...';

            try {
                const res = await fetch('api/operadores/eliminar_operador.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id: idEliminar})
                });
                const result = await res.json();
                
                if (result.success) {
                    toastr.success(result.message);
                    bootstrap.Modal.getInstance(document.getElementById('modalEliminar')).hide();
                    cargarOperadores();
                } else {
                    toastr.error(result.message);
                }
            } catch (e) {
                console.error(e);
                toastr.error('Error interno');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Eliminar';
            }
        }

        function escapeHtml(unsafe) {
            if (!unsafe) return '';
            return unsafe
                 .toString()
                 .replace(/&/g, "&amp;")
                 .replace(/</g, "&lt;")
                 .replace(/>/g, "&gt;")
                 .replace(/"/g, "&quot;")
                 .replace(/'/g, "&#039;");
        }
    </script>
    <div class="app-copyright-footer">&copy; 2026 R3RECYMED S.L.</div>
</body>
</html>
