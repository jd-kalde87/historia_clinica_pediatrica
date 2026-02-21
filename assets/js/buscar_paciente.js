document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('form-buscar-paciente');
    const inputBusqueda = document.getElementById('numero_documento_busqueda');
    const resultadoContainer = document.getElementById('resultado-busqueda');

    // 1. FUNCIÓN CENTRALIZADA DE BÚSQUEDA
    function realizarBusqueda(documento) {
        if (!documento) return;

        resultadoContainer.innerHTML = '<div class="text-center mt-5"><div class="spinner-border text-primary" role="status"><span class="sr-only">Buscando...</span></div><p class="mt-2">Buscando paciente e historial...</p></div>';

        // Usamos la acción 'buscar_historial' del controlador
        const url = `../controllers/paciente_controller.php?action=buscar_historial&documento=${documento}`;

        fetch(url)
            .then(response => {
                if (!response.ok) throw new Error('Error en la red');
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    mostrarResultados(data.paciente, data.consultas);
                } else {
                    mostrarNoEncontrado(documento);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                resultadoContainer.innerHTML = `<div class="alert alert-danger">Error de conexión al buscar el paciente.</div>`;
            });
    }

    // 2. DETECCIÓN AUTOMÁTICA DE URL
    const urlParams = new URLSearchParams(window.location.search);
    const docURL = urlParams.get('documento');
    
    if (docURL) {
        inputBusqueda.value = docURL;
        realizarBusqueda(docURL);
    }

    // 3. EVENTO DEL FORMULARIO
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const documento = inputBusqueda.value.trim();
        if (documento !== '') {
            const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?documento=' + documento;
            window.history.pushState({path: newUrl}, '', newUrl);
            realizarBusqueda(documento);
        }
    });

    // 4. RENDERIZADO DE RESULTADOS (Modificado para estilo estándar y sin botón adulto)
    function mostrarResultados(paciente, consultas) {
        
        let filasHistorial = '';
        if (consultas.length > 0) {
            filasHistorial = consultas.map(c => {
                // Badges para diferenciar Control vs Consulta
                let badgeTipo = '<span class="badge badge-info">Consulta</span>';
                if(c.motivo_consulta && c.motivo_consulta.toUpperCase().includes('CONTROL')) {
                    badgeTipo = '<span class="badge badge-warning">Control</span>';
                }

                return `
                    <tr>
                        <td class="align-middle">${new Date(c.fecha_consulta).toLocaleDateString()}</td>
                        <td class="align-middle">${c.codigo_historia}</td>
                        <td class="align-middle">${badgeTipo}</td>
                        <td class="align-middle">${c.diagnostico_principal ? c.diagnostico_principal.substring(0, 50) + '...' : 'Sin diagnóstico'}</td>
                        <td class="text-center align-middle">
                            <div class="btn-group">
                                <a href="ver_historia.php?id=${c.id_historia}" class="btn btn-primary btn-sm" title="Ver Detalles"><i class="fas fa-eye"></i></a>
                                <a href="../reports/generar_historia_pdf.php?id=${c.id_historia}" target="_blank" class="btn btn-danger btn-sm" title="Descargar PDF"><i class="fas fa-file-pdf"></i></a>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        } else {
            filasHistorial = `<tr><td colspan="5" class="text-center text-muted py-3">Este paciente no tiene historial clínico registrado aún.</td></tr>`;
        }

        // --- CAMBIOS DE ESTILO AQUÍ ---
        // 1. Quitamos bg-navy del header para usar el estilo estándar (blanco o gris claro con borde azul arriba)
        // 2. Agregamos table-bordered y table-striped a la tabla.
        // 3. Eliminamos el botón de adulto.

        const html = `
            <div class="row">
                <div class="col-md-4">
                    <div class="card card-primary card-outline">
                        <div class="card-body box-profile">
                            <h3 class="profile-username text-center">${paciente.nombre} ${paciente.apellido}</h3>
                            <p class="text-muted text-center">${paciente.tipo_documento} - ${paciente.numero_documento}</p>

                            <ul class="list-group list-group-unbordered mb-3">
                                <li class="list-group-item">
                                    <b>Fecha Nacimiento</b> <a class="float-right">${paciente.fecha_nacimiento}</a>
                                </li>
                                <li class="list-group-item">
                                    <b>Teléfono</b> <a class="float-right">${paciente.telefono_whatsapp || 'No registrado'}</a>
                                </li>
                                 <li class="list-group-item">
                                    <b>Sexo</b> <a class="float-right">${paciente.sexo}</a>
                                </li>
                            </ul>

                            <div class="text-center">
                                <a href="nueva_historia.php?documento=${paciente.numero_documento}" class="btn btn-info btn-block mb-2">
                                    <i class="fas fa-baby mr-2"></i> Nueva Consulta Pediátrica
                                </a>
                                <a href="nuevo_control.php?documento=${paciente.numero_documento}" class="btn btn-warning btn-block">
                                    <i class="fas fa-notes-medical mr-2"></i> Nuevo Control
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-history mr-1"></i> Historial de Atenciones</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Código</th>
                                            <th>Tipo</th>
                                            <th>Diagnóstico</th>
                                            <th class="text-center" style="width: 100px;">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${filasHistorial}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        resultadoContainer.innerHTML = html;
    }

    // 5. RENDERIZADO CUANDO NO SE ENCUENTRA
    function mostrarNoEncontrado(documento) {
        const html = `
            <div class="card card-warning card-outline">
                <div class="card-body text-center">
                    <h3><i class="fas fa-exclamation-triangle text-warning"></i> Paciente no encontrado</h3>
                    <p class="lead">El documento <strong>${documento}</strong> no está registrado en el sistema.</p>
                    <div class="mt-4">
                        <a href="nueva_historia.php?documento=${documento}" class="btn btn-primary btn-lg mr-2">
                             <i class="fas fa-baby mr-2"></i> Registrar y Crear Historia Pediátrica
                        </a>
                    </div>
                </div>
            </div>
        `;
        resultadoContainer.innerHTML = html;
    }
});