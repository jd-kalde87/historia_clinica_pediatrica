$(document).ready(function() {
    
    var table = $('#tabla-gestionar-pacientes').DataTable({
        "ajax": {
            "url": "../controllers/paciente_controller.php?action=get_all",
            "dataSrc": "data"
        },
        "columns": [
            { "data": "numero_documento" },
            { "data": "nombre_completo" },
            { "data": "telefono_whatsapp" },
            { 
                "data": "numero_documento",
                "render": function(data, type, row) {
                    return `
                        <button class="btn btn-warning btn-sm btn-editar-paciente" data-documento="${data}" title="Editar Datos del Paciente">
                            <i class="fas fa-user-edit"></i> Editar
                        </button>
                    `;
                },
                "orderable": false 
            }
        ],
        "language": { "url": "../assets/adminlte/plugins/datatables/i18n/Spanish.json" },
        "responsive": true, "autoWidth": false
    });

    function mostrarModalEdicion(datosPaciente) {
        const formHtml = $('#formulario-paciente-template').html();

        Swal.fire({
            title: 'Editar Paciente',
            html: formHtml,
            confirmButtonText: 'Guardar Cambios',
            showCancelButton: true,
            cancelButtonText: 'Cancelar',
            didOpen: () => {
                const popup = Swal.getPopup();
                // Llenamos los campos básicos
                $(popup).find('#numero_documento_original').val(datosPaciente.numero_documento);
                $(popup).find('#numero_documento').val(datosPaciente.numero_documento);
                $(popup).find('#tipo_documento').val(datosPaciente.tipo_documento);
                $(popup).find('#nombre').val(datosPaciente.nombre);
                $(popup).find('#apellido').val(datosPaciente.apellido);
                $(popup).find('#fecha_nacimiento').val(datosPaciente.fecha_nacimiento);
                $(popup).find('#sexo').val(datosPaciente.sexo);
                $(popup).find('#telefono_whatsapp').val(datosPaciente.telefono_whatsapp);
                $(popup).find('#direccion').val(datosPaciente.direccion);
                
                // CAMBIO PEDIATRÍA: Llenamos los nuevos campos
                $(popup).find('#tipo_nacimiento').val(datosPaciente.tipo_nacimiento || 'DESCONOCIDO');
                $(popup).find('#nombre_padre_madre').val(datosPaciente.nombre_padre_madre || '');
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
                // Agregamos la acción 'update' al FormData
                formData.append('action', 'update');

                fetch('../controllers/paciente_controller.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') { // Usamos 'status' para ser consistentes con el controlador
                        Swal.fire('¡Actualizado!', data.message, 'success');
                        table.ajax.reload();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
                });
            }
        });
    }

    $('#tabla-gestionar-pacientes tbody').on('click', '.btn-editar-paciente', function() {
        var documento = $(this).data('documento');
        // Usamos 'get_one' que es la acción que ya tenemos programada y funciona
        $.get(`../controllers/paciente_controller.php?action=get_one&documento=${documento}`, function(response) {
            if (response.status === 'success') {
                mostrarModalEdicion(response.paciente);
            } else {
                Swal.fire('Error', 'No se pudieron cargar los datos del paciente.', 'error');
            }
        }, 'json'); // Forzamos que la respuesta se interprete como JSON
    });
});