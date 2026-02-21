<?php
require_once 'includes/header.php';
require_once 'includes/sidebar_secretaria.php';
?>

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Registrar Nuevo Paciente</h1>
                </div>
                <div class="col-sm-6">
                    <a href="pacientes_secretaria.php" class="btn btn-secondary btn-sm float-right"><i class="fas fa-list"></i> Ver listado</a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Datos básicos del paciente</h3>
                </div>
                <form id="form-nuevo-paciente-sec" method="POST" class="card-body">
                    <input type="hidden" name="action" value="create">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tipo_documento">Tipo de Identificación</label>
                                <select class="form-control" id="tipo_documento" name="tipo_documento" required>
                                    <option value="RC">Registro Civil (RC)</option>
                                    <option value="TI">Tarjeta de Identidad (TI)</option>
                                    <option value="CN">Certificado Nacido Vivo (CN)</option>
                                    <option value="CC">Cédula de Ciudadanía (CC)</option>
                                    <option value="PA">Pasaporte (PA)</option>
                                    <option value="CE">Cédula de Extranjería (CE)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="numero_documento">N° de Documento</label>
                                <input type="text" id="numero_documento" name="numero_documento" class="form-control" required placeholder="Número de documento">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nombre">Nombres</label>
                                <input type="text" id="nombre" name="nombre" class="form-control texto-mayusculas" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="apellido">Apellidos</label>
                                <input type="text" id="apellido" name="apellido" class="form-control texto-mayusculas" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                                <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sexo">Sexo</label>
                                <select class="form-control" id="sexo" name="sexo" required>
                                    <option value="MASCULINO">Masculino</option>
                                    <option value="FEMENINO">Femenino</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tipo_nacimiento">Tipo de Nacimiento</label>
                                <select class="form-control" id="tipo_nacimiento" name="tipo_nacimiento">
                                    <option value="DESCONOCIDO">No especificado</option>
                                    <option value="PARTO NORMAL">Parto Vaginal (Normal)</option>
                                    <option value="CESAREA">Cesárea</option>
                                    <option value="INSTRUMENTADO">Instrumentado</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nombre_padre_madre">Nombre Responsable</label>
                                <input type="text" class="form-control texto-mayusculas" id="nombre_padre_madre" name="nombre_padre_madre" placeholder="Padre, madre o acudiente">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="telefono_whatsapp">Teléfono (WhatsApp)</label>
                                <input type="tel" class="form-control" id="telefono_whatsapp" name="telefono_whatsapp" placeholder="Ej: 300 123 4567">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="direccion">Dirección de Residencia</label>
                                <input type="text" class="form-control" id="direccion" name="direccion" placeholder="Dirección">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="form-group mb-0">
                        <button type="submit" class="btn btn-primary" id="btn-guardar-paciente">
                            <i class="fas fa-save"></i> Guardar Paciente
                        </button>
                        <a href="pacientes_secretaria.php" class="btn btn-default">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>
<link rel="stylesheet" href="../assets/adminlte/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
<script src="../assets/adminlte/plugins/sweetalert2/sweetalert2.all.min.js"></script>
<script>
document.getElementById('form-nuevo-paciente-sec').addEventListener('submit', function(e) {
    e.preventDefault();
    var btn = document.getElementById('btn-guardar-paciente');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';

    Swal.fire({
        title: 'Guardando...',
        allowOutsideClick: false,
        didOpen: function() { Swal.showLoading(); }
    });

    var formData = new FormData(this);
    fetch('../controllers/paciente_controller.php', {
        method: 'POST',
        body: formData
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Paciente registrado',
                text: data.message,
                confirmButtonText: 'Ver listado',
                showCancelButton: true,
                cancelButtonText: 'Registrar otro'
            }).then(function(res) {
                if (res.isDismissed && res.dismiss === Swal.DismissReason.cancel) {
                    document.getElementById('form-nuevo-paciente-sec').reset();
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-save"></i> Guardar Paciente';
                } else {
                    window.location.href = 'pacientes_secretaria.php';
                }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'No se pudo guardar.'
            });
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Guardar Paciente';
        }
    })
    .catch(function(err) {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No se pudo conectar con el servidor.'
        });
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Guardar Paciente';
    });
});
</script>
