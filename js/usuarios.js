class GestionUsuarios {
    constructor() {
        this.usuarios = [];
        this.usuarioEditando = null;
        this.usuarioSuspenderId = null;
        this.filtros = {
            busqueda: '',
            filtro_menor: 'todos'
        };
    }
    
    init() {
        this.configurarEventos();
        const hasUserPerms = window.userPermissions && (window.userPermissions.crear_app || window.userPermissions.editar_app || window.userPermissions.borrar_app || window.userPermissions.suspender || window.userPermissions.is_admin);
        if (hasUserPerms) {
            this.cargarUsuarios();
        }
        this.inputDniDebounced = this.debounce(this.validarDNI.bind(this), 500);
    }
    
    configurarEventos() {
        const inputBusqueda = document.getElementById('searchUsuario');
        if (inputBusqueda) {
            inputBusqueda.addEventListener('input', this.debounce((e) => {
                this.filtros.busqueda = e.target.value;
                this.filtrarUsuarios();
            }, 300));
        }

        const selectFiltroMenor = document.getElementById('filtroMenor');
        if (selectFiltroMenor) {
            selectFiltroMenor.addEventListener('change', (e) => {
                this.filtros.filtro_menor = e.target.value;
                this.filtrarUsuarios();
            });
        }

        const btnNuevo = document.getElementById('btnNuevoUsuario');
        if (btnNuevo) {
            if (window.userPermissions && !window.userPermissions.crear_app && !window.userPermissions.is_admin) {
                btnNuevo.style.display = 'none';
            }
            btnNuevo.addEventListener('click', () => this.abrirModalNuevo());
        }

        const btnLimpiar = document.getElementById('btnLimpiarFiltros');
        if (btnLimpiar) {
            btnLimpiar.addEventListener('click', () => {
                if(inputBusqueda) inputBusqueda.value = '';
                if(selectFiltroMenor) selectFiltroMenor.value = 'todos';
                this.filtros.busqueda = '';
                this.filtros.filtro_menor = 'todos';
                this.filtrarUsuarios();
            });
        }

        const formUsuario = document.getElementById('formUsuario');
        if (formUsuario) {
            formUsuario.addEventListener('submit', (e) => this.guardarUsuario(e));
        }

        const inputFechaNac = document.getElementById('fechaNacimiento');
        if (inputFechaNac) {
            inputFechaNac.addEventListener('change', (e) => this.mostrarEdadCalculada(e.target.value));
        }

        const inputArchivo = document.getElementById('documentoAdjunto');
        if (inputArchivo) {
            inputArchivo.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (file) {
                    if (file.type !== 'application/pdf') {
                        this.mostrarMensaje('El archivo debe ser PDF', 'error');
                        e.target.value = '';
                        return;
                    }
                    if (file.size > 5 * 1024 * 1024) {
                        this.mostrarMensaje('El archivo no debe superar los 5MB', 'error');
                        e.target.value = '';
                        return;
                    }
                }
            });
        }

        const modalUsuario = document.getElementById('modalUsuario');
        if (modalUsuario) {
            modalUsuario.addEventListener('hidden.bs.modal', () => this.limpiarFormulario());
        }

        const modalSuspender = document.getElementById('modalSuspenderUsuario');
        if (modalSuspender) {
            modalSuspender.addEventListener('hidden.bs.modal', () => {
                this.usuarioSuspenderId = null;
                const emailInput = document.getElementById('suspenderUsuarioEmail');
                const hastaInput = document.getElementById('suspenderUsuarioHasta');
                if (emailInput) emailInput.value = '';
                if (hastaInput) hastaInput.value = '';
            });
        }

        const btnConfirmarSusp = document.getElementById('btnConfirmarSuspenderUsuario');
        if (btnConfirmarSusp) {
            btnConfirmarSusp.addEventListener('click', () => this.suspenderUsuario());
        }

        const inputDni = document.getElementById('dni');
        if (inputDni) {
            inputDni.addEventListener('input', (e) => {
                const idExcluir = this.usuarioEditando ? this.usuarioEditando.ti_user : '';
                this.inputDniDebounced(e.target.value, idExcluir);
            });
        }
    }
    
    async cargarUsuarios() {
        const tbody = document.getElementById('tbodyUsuarios');
        const loadingStr = `
            <div class="loading-container">
                <div class="spinner-border spinner-usuarios" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <div class="loading-texto">Cargando...</div>
            </div>`;
        if (tbody) tbody.innerHTML = `<tr><td colspan="9" class="text-center">${loadingStr}</td></tr>`;

        try {
            const response = await fetch(`api/usuarios/get_usuarios.php`);
            let data = null;
            try {
                data = await response.json();
            } catch (_) {
                // ignore
            }

            if (!response.ok) {
                const msg = (data && (data.message || data.mensaje)) ? (data.message || data.mensaje) : `HTTP ${response.status}`;
                const err = new Error(msg);
                err.httpStatus = response.status;
                err.payload = data;
                throw err;
            }

            this.usuarios = data.data || [];
            this.filtrarUsuarios(); 
        } catch (error) {
            console.error('Error cargando usuarios:', error);
            if (error && error.payload) {
                console.error('Respuesta backend:', error.payload);
            }
            const msg = error && error.message ? error.message : 'Error al cargar los datos';
            this.mostrarMensaje(msg, 'error');
            if(tbody) tbody.innerHTML = `<tr><td colspan="9" class="text-center text-danger">Error al cargar usuarios</td></tr>`;
        }
    }
    
    renderizarTabla(usuariosRend = this.usuarios) {
        const tbody = document.getElementById('tbodyUsuarios');
        if (!tbody) return;

        tbody.innerHTML = '';
        
        if (usuariosRend.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="9">
                        <div class="estado-vacio">
                            <i class="bi bi-people estado-vacio-icono"></i>
                            <div class="estado-vacio-texto">No se encontraron usuarios</div>
                            <div class="estado-vacio-subtexto">Intenta ajustar tu búsqueda o filtros</div>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }

        usuariosRend.forEach((usuario, index) => {
            const tr = document.createElement('tr');
            tr.setAttribute('data-id', usuario.ti_user); // Using ti_user as ID since some legacy users might not have email
            
            const edad = this.calcularEdad(usuario.ti_birthdate);
            let badgeEdad = '—';
            
            if (edad !== null) {
                badgeEdad = edad < 18 
                    ? `<span class="badge-menor">Menor (${edad})</span>`
                    : `<span class="badge-mayor">Mayor (${edad})</span>`;
            }

            const btnDoc = usuario.ti_authorization_filename
                ? `<a href="api/usuarios/ver_documento.php?id=${encodeURIComponent(usuario.ti_user)}" target="_blank" class="btn btn-accion btn-ver-doc" title="Ver Documento"><i class="fas fa-file-pdf"></i></a>`
                : `—`;
                
            const tutor = usuario.ti_guardian_name ? usuario.ti_guardian_name : '—';
            
            // Name fallback to ti_user (often DNI or string pattern for legacy users)
            const nombreMostrar = usuario.ti_name || usuario.ti_user || '';

            const estaInactivo = String(usuario.ub_activo ?? '1') === '0';
            const badgeEstado = estaInactivo ? `<span class="badge bg-secondary">Inactivo</span>` : '';
            
            const badgeInactivoAno = this.esInactivoProlongado(usuario.last_activity) ? `<span class="badge bg-danger ms-1" title="Inactividad mayor a 1 año"><i class="fas fa-clock"></i> +1 año inactivo</span>` : '';

            tr.innerHTML = `
                <td data-label="#">${index + 1}</td>
                <td data-label="Usuario">${nombreMostrar} ${badgeEstado} ${badgeInactivoAno}</td>
                <td data-label="Email">${usuario.ti_email || '—'}</td>
                <td data-label="DNI" class="col-documento">${usuario.ti_dni || '—'}</td>
                <td data-label="Teléfono">${usuario.ti_phone || '—'}</td>
                <td data-label="Edad" class="col-edad">${badgeEdad}</td>
                <td data-label="Tutor">${tutor}</td>
                <td data-label="Documento" class="col-documento">${btnDoc}</td>
                <td data-label="Acciones" class="text-end pe-4">
                    ${estaInactivo
                        ? ((window.userPermissions && (window.userPermissions.suspender || window.userPermissions.is_admin))
                            ? `<button class="btn btn-accion btn-activar" onclick="gestionUsuarios.activarUsuario('${usuario.ti_user}')" title="Activar">
                                <i class="fas fa-check"></i>
                            </button>`
                            : '')
                        : ((window.userPermissions && (window.userPermissions.suspender || window.userPermissions.is_admin))
                            ? `<button class="btn btn-accion btn-suspender" onclick="gestionUsuarios.abrirModalSuspender('${usuario.ti_user}')" title="Suspender">
                                <i class="fas fa-ban"></i>
                            </button>`
                            : '')
                    }
                    ${!estaInactivo && (window.userPermissions && (window.userPermissions.editar_app || window.userPermissions.is_admin)) ? `<button class="btn btn-accion btn-editar" onclick="gestionUsuarios.abrirModalEditar('${usuario.ti_user}')" title="Editar">
                        <i class="fas fa-pencil-alt"></i>
                    </button>` : ''}
                    ${!estaInactivo && (window.userPermissions && (window.userPermissions.borrar_app || window.userPermissions.is_admin)) ? `<button class="btn btn-accion btn-eliminar" onclick="gestionUsuarios.confirmarEliminar('${usuario.ti_user}', '${nombreMostrar.replace(/'/g, "\\'")}')" title="Eliminar">
                        <i class="fas fa-trash-alt"></i>
                    </button>` : ''}
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    async activarUsuario(id) {
        if (!(window.userPermissions && (window.userPermissions.suspender || window.userPermissions.is_admin))) {
            this.mostrarMensaje('Sin permisos para activar', 'error');
            return;
        }

        const usuario = this.usuarios.find(u => u.ti_user === id || u.ti_email === id);
        if (!usuario) {
            this.mostrarMensaje('Usuario no encontrado', 'error');
            return;
        }

        const correo = usuario.ti_email || usuario.ti_user || '';
        if (!correo) {
            this.mostrarMensaje('Correo no disponible', 'error');
            return;
        }

        try {
            const res = await fetch('api/usuarios/activar_usuario_bici.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ csrf_token: window.csrfToken || '', correo })
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'No se pudo activar');
            }
            this.mostrarMensaje(data.message || 'Usuario activado', 'success');
            this.cargarUsuarios();
        } catch (e) {
            console.error(e);
            this.mostrarMensaje(e.message || 'Error al activar', 'error');
        }
    }

    abrirModalSuspender(id) {
        if (!(window.userPermissions && (window.userPermissions.suspender || window.userPermissions.is_admin))) {
            this.mostrarMensaje('Sin permisos para suspender', 'error');
            return;
        }

        const usuario = this.usuarios.find(u => u.ti_user === id || u.ti_email === id);
        if (!usuario) {
            this.mostrarMensaje('Usuario no encontrado', 'error');
            return;
        }

        const email = usuario.ti_email || usuario.ti_user || '';
        this.usuarioSuspenderId = email;

        const emailInput = document.getElementById('suspenderUsuarioEmail');
        const hastaInput = document.getElementById('suspenderUsuarioHasta');
        if (emailInput) emailInput.value = email;
        if (hastaInput) hastaInput.value = '';

        const modal = new bootstrap.Modal(document.getElementById('modalSuspenderUsuario'));
        modal.show();
    }

    async suspenderUsuario() {
        if (!this.usuarioSuspenderId) return;

        const hastaInput = document.getElementById('suspenderUsuarioHasta');
        const hasta = hastaInput ? hastaInput.value : '';

        if (!hasta) {
            this.mostrarMensaje('Debes indicar la fecha de vencimiento', 'error');
            return;
        }

        const btn = document.getElementById('btnConfirmarSuspenderUsuario');
        const txtOriginal = btn ? btn.innerText : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Suspendiendo...`;
        }

        try {
            const res = await fetch('api/usuarios/suspender_usuario_bici.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    csrf_token: window.csrfToken || '',
                    correo: this.usuarioSuspenderId,
                    inactivohasta: hasta
                })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'No se pudo suspender');
            }

            this.mostrarMensaje(data.message || 'Usuario suspendido', 'success');
            const modalEl = document.getElementById('modalSuspenderUsuario');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();

            this.cargarUsuarios();
        } catch (e) {
            console.error(e);
            this.mostrarMensaje(e.message || 'Error al suspender usuario', 'error');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerText = txtOriginal || 'Suspender';
            }
        }
    }
    
    calcularEdad(fechaNacimiento) {
        if (!fechaNacimiento || fechaNacimiento === '0000-00-00') return null;
        const hoy = new Date();
        const nacimiento = new Date(fechaNacimiento);
        // Si la fecha es inválida (ej. texto no parseable)
        if (isNaN(nacimiento)) return null;
        
        let edad = hoy.getFullYear() - nacimiento.getFullYear();
        const m = hoy.getMonth() - nacimiento.getMonth();
        if (m < 0 || (m === 0 && hoy.getDate() < nacimiento.getDate())) {
            edad--;
        }
        return edad;
    }
    
    esInactivoProlongado(fechaStr) {
        if (!fechaStr || fechaStr === '0000-00-00 00:00:00') return false;
        const pastDate = new Date(fechaStr);
        if (isNaN(pastDate)) return false;
        const oneYearAgo = new Date();
        oneYearAgo.setFullYear(oneYearAgo.getFullYear() - 1);
        return pastDate < oneYearAgo;
    }
    
    mostrarEdadCalculada(fecha) {
        if (!fecha) return;
        const edad = this.calcularEdad(fecha);
        const seccionMenores = document.getElementById('seccionMenores');
        const inputTutor = document.getElementById('nombreTutor');
        const inputDoc = document.getElementById('documentoAdjunto');
        const textEdad = document.getElementById('textoEdadCalculada');
        
        if (edad !== null && edad < 18) {
            if(seccionMenores) seccionMenores.style.display = 'block';
            if(inputTutor) {
                inputTutor.setAttribute('required', 'required');
                inputTutor.labels[0]?.classList.add('campo-obligatorio');
                inputTutor.classList.add('requerido-indicador');
            }
            if(inputDoc && !this.usuarioEditando) {
                inputDoc.setAttribute('required', 'required');
                inputDoc.labels[0]?.classList.add('campo-obligatorio');
                inputDoc.classList.add('requerido-indicador');
            }
            if(textEdad) {
                textEdad.innerHTML = `<i class="fas fa-exclamation-triangle text-warning"></i> Edad detectada: ${edad} años (Menor)`;
                textEdad.className = "mt-2 small fw-bold text-dark";
            }
        } else {
            if(seccionMenores) seccionMenores.style.display = 'none';
            if(inputTutor) {
                inputTutor.removeAttribute('required');
                inputTutor.labels[0]?.classList.remove('campo-obligatorio');
                inputTutor.classList.remove('requerido-indicador');
            }
            if(inputDoc) {
                inputDoc.removeAttribute('required');
                inputDoc.labels[0]?.classList.remove('campo-obligatorio');
                inputDoc.classList.remove('requerido-indicador');
            }
            if(textEdad) {
                textEdad.innerHTML = edad !== null ? `<i class="fas fa-info-circle text-info"></i> Edad detectada: ${edad} años` : '';
                textEdad.className = "mt-2 small text-muted";
            }
        }
    }
    
    abrirModalNuevo() {
        this.limpiarFormulario();
        const modalTitle = document.getElementById('modalUsuarioTitle');
        if(modalTitle) modalTitle.innerText = 'Nuevo Usuario';
        
        const btnGuardar = document.getElementById('btnGuardarUsuario');
        if(btnGuardar) btnGuardar.innerText = 'Crear Usuario';
        
        const modal = new bootstrap.Modal(document.getElementById('modalUsuario'));
        modal.show();
    }
    
    async abrirModalEditar(id) {
        try {
            const response = await fetch(`api/usuarios/get_usuario.php?id=${encodeURIComponent(id)}`);
            
            let data;
            try {
                data = await response.json();
            } catch (e) {
                // If it's not JSON, fallback to standard error
                if (!response.ok) throw new Error('Error de red o permisos al cargar datos del usuario');
            }
            
            if (!response.ok || (data && !data.success)) {
                throw new Error((data && data.message) ? data.message : 'Error al cargar datos del usuario');
            }
            
            const usuario = data.data; 
            this.usuarioEditando = usuario;
            
            document.getElementById('idUsuario').value = usuario.ti_user;
            document.getElementById('nombre').value = usuario.ti_name || usuario.ti_user || '';
            
            document.getElementById('email').value = usuario.ti_email || '';
            document.getElementById('dni').value = usuario.ti_dni || '';
            document.getElementById('telefono').value = usuario.ti_phone || '';
            
            const fNacimiento = (usuario.ti_birthdate && usuario.ti_birthdate !== '0000-00-00') ? usuario.ti_birthdate : '';
            document.getElementById('fechaNacimiento').value = fNacimiento;
            document.getElementById('nombreTutor').value = usuario.ti_guardian_name || '';
            
            const modalTitle = document.getElementById('modalUsuarioTitle');
            if(modalTitle) modalTitle.innerText = 'Editar Usuario';
            
            const btnGuardar = document.getElementById('btnGuardarUsuario');
            if(btnGuardar) btnGuardar.innerText = 'Actualizar Usuario';
            
            const documentoActualBox = document.getElementById('documentoActualBox');
            if (usuario.ti_authorization_filename) {
                if(documentoActualBox) {
                    documentoActualBox.style.display = 'block';
                    documentoActualBox.innerHTML = `
                        <div class="alert alert-info py-2">
                            <a href="api/usuarios/ver_documento.php?id=${encodeURIComponent(usuario.ti_user)}" target="_blank" class="alert-link text-decoration-none">
                                <i class="fas fa-file-pdf"></i> Ver documento subido (${usuario.ti_authorization_filename})
                            </a>
                        </div>`;
                }
            } else {
                if(documentoActualBox) documentoActualBox.style.display = 'none';
            }
            
            this.mostrarEdadCalculada(fNacimiento);
            
            const modal = new bootstrap.Modal(document.getElementById('modalUsuario'));
            modal.show();
        } catch (error) {
            console.error(error);
            this.mostrarMensaje(error.message || 'No se pudo cargar la información del usuario', 'error');
        }
    }
    
    async guardarUsuario(e) {
        e.preventDefault();
        
        const form = e.target;
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const inputFecha = document.getElementById('fechaNacimiento').value;
        const edad = this.calcularEdad(inputFecha);
        
        if (edad !== null && edad < 18) {
            const tutor = document.getElementById('nombreTutor').value;
            if (!tutor.trim()) {
                this.mostrarMensaje('El nombre del tutor es obligatorio para menores', 'error');
                return;
            }
            const doc = document.getElementById('documentoAdjunto').files[0];
            if (!this.usuarioEditando && !doc) {
                this.mostrarMensaje('El documento de autorización es obligatorio', 'error');
                return;
            }
        }

        const btnGuardar = document.getElementById('btnGuardarUsuario');
        const txtOriginal = btnGuardar.innerText;
        btnGuardar.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Guardando...`;
        btnGuardar.disabled = true;

        try {
            const formHTML = new FormData(form);            
            const apiFormData = new FormData();
            
            apiFormData.append('action', this.usuarioEditando ? 'update' : 'create');
            if (this.usuarioEditando) {
                apiFormData.append('original_email', this.usuarioEditando.ti_user); // Backend queries by original_email/ti_user interchangeably
            }
            
            const nameCombine = formHTML.get('nombre');
            
            apiFormData.append('ti_email', formHTML.get('email'));
            apiFormData.append('ti_name', nameCombine);
            apiFormData.append('ti_dni', formHTML.get('dni'));
            apiFormData.append('ti_phone', formHTML.get('telefono'));
            apiFormData.append('ti_birthdate', formHTML.get('fecha_nacimiento'));
            apiFormData.append('ti_guardian_name', formHTML.get('nombre_tutor'));
            
            const file = formHTML.get('documento_autorizacion');
            if (file && file.size > 0) {
                apiFormData.append('ti_authorization_pdf', file);
            }

            const response = await fetch('api/usuarios/save_usuario.php', {
                method: 'POST',
                body: apiFormData
            });

            const data = await response.json();
            
            if (data.success) {
                this.mostrarMensaje(data.message || 'Operación exitosa', 'success');
                const modalEl = document.getElementById('modalUsuario');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
                this.cargarUsuarios(); 
            } else {
                throw new Error(data.message || 'Error al guardar');
            }
        } catch (error) {
            console.error(error);
            this.mostrarMensaje(error.message || 'Ocurrió un error', 'error');
        } finally {
            btnGuardar.innerHTML = txtOriginal;
            btnGuardar.disabled = false;
        }
    }
    
    confirmarEliminar(id, nombre) {
        this.usuarioEliminarId = id;
        const spanNombre = document.getElementById('nombreUsuarioEliminar');
        if (spanNombre) spanNombre.innerText = nombre;
        
        const btnConfirmar = document.getElementById('btnConfirmarEliminar');
        if (btnConfirmar) {
            btnConfirmar.onclick = () => this.eliminarUsuario(id);
        }
        
        const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEliminar'));
        modal.show();
    }
    
    async eliminarUsuario(id) {
        try {
            const formData = new FormData();
            formData.append('id', id);

            const response = await fetch('api/usuarios/eliminar_usuario.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            
            if (data.success) {
                this.mostrarMensaje('Usuario eliminado', 'success');
                const modalEl = document.getElementById('modalConfirmarEliminar');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if(modal) modal.hide();
                this.cargarUsuarios();
            } else {
                throw new Error(data.message || 'Error al eliminar');
            }
        } catch (error) {
            console.error(error);
            this.mostrarMensaje(error.message, 'error');
        }
    }
    
    async validarDNI(dni, idExcluir) {
        if (!dni || dni.length < 5) return;
        
        try {
            const response = await fetch(`api/usuarios/validar_dni.php?dni=${encodeURIComponent(dni)}&id=${encodeURIComponent(idExcluir)}`);
            const data = await response.json();
            
            const input = document.getElementById('dni');
            const feedback = document.getElementById('dniFeedback');
            
            if (data.existe) {
                input.classList.add('is-invalid');
                input.classList.remove('is-valid');
                if (feedback) {
                    feedback.innerText = 'DNI ya registrado';
                    feedback.style.display = 'block';
                }
                const btnGuardar = document.getElementById('btnGuardarUsuario');
                if(btnGuardar) btnGuardar.disabled = true;
            } else {
                input.classList.remove('is-invalid');
                input.classList.add('is-valid');
                if (feedback) feedback.style.display = 'none';
                const btnGuardar = document.getElementById('btnGuardarUsuario');
                if(btnGuardar) btnGuardar.disabled = false;
            }
        } catch (error) {
            console.error('Error validando DNI:', error);
        }
    }
    
    actualizarEstadisticas(usuariosLista) {
        let totales = usuariosLista.length;
        let menores = 0;
        let mayores = 0;
        let inactivos = 0;
        let suspendidos = 0;
        
        usuariosLista.forEach(u => {
            const edad = this.calcularEdad(u.ti_birthdate);
            if (edad !== null) {
                if (edad < 18) menores++;
                else mayores++;
            }
            if (this.esInactivoProlongado(u.last_activity)) {
                inactivos++;
            }
            if (String(u.ub_activo ?? '1') === '0') {
                suspendidos++;
            }
        });

        const elTotales = document.getElementById('stat-total');
        if (elTotales) elTotales.innerText = totales;
        
        const elMenores = document.getElementById('stat-menores');
        if (elMenores) elMenores.innerText = menores;
        
        const elMayores = document.getElementById('stat-mayores');
        if (elMayores) elMayores.innerText = mayores;

        const elInactivos = document.getElementById('stat-inactivos');
        if (elInactivos) elInactivos.innerText = inactivos;
        
        const elSuspendidos = document.getElementById('stat-suspendidos');
        if (elSuspendidos) elSuspendidos.innerText = suspendidos;
        
        const elMostrando = document.getElementById('stat-mostrando');
        if (elMostrando) {
            elMostrando.innerText = this.usuarios.length !== totales 
                ? `Mostrando ${totales} de ${this.usuarios.length} usuarios` 
                : `Mostrando todo el directorio (${totales} usuarios)`;
        }
    }
    
    filtrarUsuarios() {
        let textBusqueda = (this.filtros.busqueda || '').trim().toLowerCase();
        let filtroMenor = this.filtros.filtro_menor || 'todos';
        
        let resultado = this.usuarios.filter(u => {
            let matchText = true;
            if (textBusqueda !== '') {
                const searchStr = `${u.ti_name || ''} ${u.ti_user || ''} ${u.ti_dni || ''} ${u.ti_email || ''} ${u.ti_phone || ''}`.toLowerCase();
                matchText = searchStr.includes(textBusqueda);
            }
            
            let matchFiltro = true;
            if (filtroMenor !== 'todos') {
                if (filtroMenor === 'menores') {
                    const edad = this.calcularEdad(u.ti_birthdate);
                    matchFiltro = (edad !== null && edad < 18);
                } else if (filtroMenor === 'mayores') {
                    const edad = this.calcularEdad(u.ti_birthdate);
                    matchFiltro = (edad !== null && edad >= 18);
                } else if (filtroMenor === 'inactivos') {
                    matchFiltro = this.esInactivoProlongado(u.last_activity);
                } else if (filtroMenor === 'suspendidos') {
                    matchFiltro = (String(u.ub_activo ?? '1') === '0');
                }
            }
            
            return matchText && matchFiltro;
        });

        this.renderizarTabla(resultado);
        this.actualizarEstadisticas(resultado);
    }
    
    limpiarFormulario() {
        const form = document.getElementById('formUsuario');
        if (form) {
            form.reset();
            form.classList.remove('was-validated');
            
            const inputs = form.querySelectorAll('.is-invalid, .is-valid');
            inputs.forEach(i => {
                i.classList.remove('is-invalid');
                i.classList.remove('is-valid');
            });
        }
        
        const idInput = document.getElementById('idUsuario');
        if(idInput) idInput.value = '';
        
        const seccionMenores = document.getElementById('seccionMenores');
        if (seccionMenores) seccionMenores.style.display = 'none';
        
        const docBox = document.getElementById('documentoActualBox');
        if (docBox) docBox.style.display = 'none';
        
        const textEdad = document.getElementById('textoEdadCalculada');
        if (textEdad) textEdad.innerHTML = '';
        
        const inputTutor = document.getElementById('nombreTutor');
        if (inputTutor) {
            inputTutor.removeAttribute('required');
            inputTutor.labels[0]?.classList.remove('campo-obligatorio');
            inputTutor.classList.remove('requerido-indicador');
        }
        
        const inputDoc = document.getElementById('documentoAdjunto');
        if (inputDoc) {
            inputDoc.removeAttribute('required');
            inputDoc.labels[0]?.classList.remove('campo-obligatorio');
            inputDoc.classList.remove('requerido-indicador');
        }

        const btnGuardar = document.getElementById('btnGuardarUsuario');
        if(btnGuardar) btnGuardar.disabled = false;
        
        this.usuarioEditando = null;
    }
    
    mostrarMensaje(texto, tipo) {
        if (typeof toastr !== 'undefined') {
            toastr[tipo](texto);
        } else {
            alert(texto);
        }
    }
    
    debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }
    
    formatearFecha(fecha) {
        if (!fecha) return '';
        const partes = fecha.split('-');
        if (partes.length !== 3) return fecha;
        return `${partes[2]}/${partes[1]}/${partes[0]}`;
    }
    
    validarEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    validarTelefono(tel) {
        const re = /^[0-9+\-\s]{6,}$/;
        return re.test(tel);
    }
}

let gestionUsuarios;
document.addEventListener('DOMContentLoaded', function() {
    gestionUsuarios = new GestionUsuarios();
    gestionUsuarios.init();
});
