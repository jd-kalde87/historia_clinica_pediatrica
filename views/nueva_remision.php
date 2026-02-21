<?php 
require_once 'includes/header.php'; 
require_once 'includes/sidebar.php'; 
?>

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 text-dark"><i class="fas fa-file-medical-alt text-primary mr-2"></i> Generar Remisión / Concepto</h1>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Datos del Documento</h3>
                </div>
                <form id="form_remision">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Nombre del Paciente (Libre)</label>
                                    <input type="text" class="form-control" name="nombre_paciente" placeholder="Nombre completo del paciente..." required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Documento (Opcional)</label>
                                    <input type="text" class="form-control" name="documento_paciente" placeholder="CC, TI, etc...">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Contenido / Concepto / Recomendaciones</label>
                            <textarea class="form-control" name="contenido" rows="10" placeholder="Escriba aquí el concepto médico, la remisión o las recomendaciones..." required></textarea>
                        </div>
                    </div>
                    <div class="card-footer text-right">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-print mr-2"></i> Guardar e Imprimir
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>

<link rel="stylesheet" href="../assets/adminlte/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
<script src="../assets/adminlte/plugins/sweetalert2/sweetalert2.min.js"></script>

<script>
document.getElementById('form_remision').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);

    Swal.fire({
        title: 'Generando...',
        didOpen: () => Swal.showLoading()
    });

    fetch('../controllers/remision_controller.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Generado',
                text: 'El documento se ha creado correctamente.',
                showCancelButton: true,
                confirmButtonText: 'Abrir PDF',
                cancelButtonText: 'Cerrar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Abrir el PDF en nueva pestaña
                    window.open('../reports/generar_remision_pdf.php?id=' + data.id_remision, '_blank');
                    // Opcional: limpiar formulario
                    document.getElementById('form_remision').reset();
                }
            });
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(error => {
        console.error(error);
        Swal.fire('Error', 'Error de conexión', 'error');
    });
});
</script>