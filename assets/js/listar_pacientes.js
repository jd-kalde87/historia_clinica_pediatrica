$(document).ready(function() {
    // Inicializar DataTables
    $('#tabla-listar-pacientes').DataTable({
        "responsive": true,
        "lengthChange": true,
        "autoWidth": false,
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.25/i18n/Spanish.json" // Idioma español
        },
        "ajax": {
            "url": "../controllers/paciente_controller.php?action=get_all", // La ruta al controlador
            "type": "GET",
            "dataSrc": function(json) {
                // Validación para evitar el error 'length' si el servidor devuelve error
                if (json.status === 'error') {
                    console.error("Error del servidor:", json.message);
                    return []; // Retorna arreglo vacío para que no rompa la tabla
                }
                return json.data; // Retorna la lista de pacientes
            }
        },
        "columns": [
            { "data": "numero_documento" },
            { 
                "data": null,
                "render": function (data, type, row) {
                    return row.nombre; // Asegura mostrar el nombre formateado
                }
            },
            { 
                "data": null,
                "render": function (data, type, row) {
                    return row.apellido; 
                }
            },
            { "data": "sexo" },
            { "data": "fecha_nacimiento" },
            {
                // Columna de acciones (Opcional, pero recomendada)
                "data": null,
                "render": function (data, type, row) {
                    return `
                        <div class="btn-group">
                            <a href="buscar_paciente.php?documento=${row.numero_documento}" class="btn btn-sm btn-info" title="Ver Historial">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="nueva_historia.php?documento=${row.numero_documento}" class="btn btn-sm btn-primary" title="Nueva Historia">
                                <i class="fas fa-plus"></i>
                            </a>
                        </div>
                    `;
                }
            }
        ]
    });
});