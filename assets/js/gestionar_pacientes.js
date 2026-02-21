$(document).ready(function() {
    
    // 1. Inicializar DataTable
    var table = $('#tabla-gestionar-pacientes').DataTable({
        "ajax": {
            "url": "../controllers/paciente_controller.php?action=get_all",
            "type": "GET",
            "dataSrc": function(json) {
                // Validación de seguridad por si el servidor devuelve error
                if (json.status === 'error') {
                    console.error("Error del servidor:", json.message);
                    return [];
                }
                return json.data;
            }
        },
        // DEFINICIÓN DE LAS 5 COLUMNAS
        "columns": [
            { "data": "tipo_documento" },      // Columna 1
            { "data": "numero_documento" },    // Columna 2
            { "data": "nombre_completo" },     // Columna 3
            { "data": "telefono_whatsapp" },   // Columna 4
            { 
                "data": "numero_documento",    // Columna 5 (Botones)
                "render": function(data, type, row) {
                    return `
                        <button class="btn btn-warning btn-sm btn-editar-paciente" data-documento="${data}" title="Editar Información">
                            <i class="fas fa-edit"></i>
                        </button>
                    `;
                },
                "orderable": false 
            }
        ],
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.25/i18n/Spanish.json"
        },
        "responsive": true, 
        "autoWidth": false
    });

    // 2. Función genérica para abrir el Modal (Crear o Editar)
    function abrirModalPaciente(modo, datos = null) {
        const formHtml = $('#formulario-paciente-template').html();
        let titulo = modo === 'create' ? 'Registrar Nuevo Paciente' : 'Editar Paciente';
        let botonTexto = modo === 'create' ? 'Guardar Paciente' : 'Actualizar Datos';

        Swal.fire({
            title: titulo,
            html: formHtml,
            width: '800px',
            confirmButtonText: botonTexto,
            showCancelButton: true,
            cancelButtonText: 'Cancelar',
            focusConfirm: false,
            didOpen: () => {
                const popup = Swal.getPopup();
                
                // Llenamos campos si es edición
                if (modo === 'update' && datos) {
                    $(popup).find('#numero_documento_original').val(datos.numero_documento);
                    $(popup).find('#numero_documento').val(datos.numero_documento); // Readonly por defecto en HTML
                    $(popup).find('#tipo_documento').val(datos.tipo_documento);
                    $(popup).find('#nombre').val(datos.nombre);
                    $(popup).find('#apellido').val(datos.apellido);
                    $(popup).find('#fecha_nacimiento').val(datos.fecha_nacimiento);
                    $(popup).find('#sexo').val(datos.sexo);
                    $(popup).find('#telefono_whatsapp').val(datos.telefono_whatsapp);
                    $(popup).find('#direccion').val(datos.direccion);
                    $(popup).find('#tipo_nacimiento').val(datos.tipo_nacimiento || 'DESCONOCIDO');
                    $(popup).find('#nombre_padre_madre').val(datos.nombre_padre_madre || '');
                } else {
                    // Si es nuevo, permitimos escribir el documento
                    $(popup).find('#numero_documento').removeAttr('readonly');
                }
            },
            preConfirm: () => {
                const form = Swal.getPopup().querySelector('#form-editar-paciente');
                if (!form.checkValidity()) {
                    Swal.showValidationMessage('Por favor, completa todos los campos obligatorios.');
                    return false;
                }
                return new FormData(form);
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = result.value;
                formData.append('action', modo);

                Swal.fire({ title: 'Guardando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

                fetch('../controllers/paciente_controller.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire('¡Éxito!', data.message, 'success');
                        table.ajax.reload(); // Recargar tabla
                    } else {
                        Swal.fire('Error', data.message || 'Error desconocido', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error Técnico', 'Hubo un problema al procesar la solicitud.', 'error');
                });
            }
        });
    }

    // 3. Evento: Botón Nuevo Paciente
    $('#btn-nuevo-paciente').on('click', function() {
        abrirModalPaciente('create');
    });

    // 4. Evento: Botón Editar
    $('#tabla-gestionar-pacientes tbody').on('click', '.btn-editar-paciente', function() {
        var documento = $(this).data('documento');
        
        Swal.fire({ 
            title: 'Cargando datos...', 
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading() 
        });

        $.ajax({
            url: '../controllers/paciente_controller.php',
            type: 'GET',
            data: { action: 'get_one', documento: documento },
            dataType: 'json',
            success: function(response) {
                Swal.close();
                if (response.status === 'success') {
                    abrirModalPaciente('update', response.paciente);
                } else {
                    Swal.fire('Error', response.message || 'No se pudo cargar el paciente.', 'error');
                }
            },
            error: function(xhr, status, error) {
                Swal.close();
                console.error("Error AJAX:", xhr.responseText);
                Swal.fire('Error de Conexión', 'No se pudo conectar con el servidor.', 'error');
            }
        });
    });
});