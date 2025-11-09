<?php 
// --- INCLUDES INICIALES Y CONFIGURACIÓN ---
require_once 'includes/header.php'; 
require_once 'includes/sidebar.php'; 
require_once '../core/db_connection.php';

// Verificamos si se pasó un número de documento por la URL
$documento_url = '';
$nombre_paciente_titulo = '';

if (isset($_GET['documento'])) {
    $documento_url = htmlspecialchars(trim($_GET['documento']));
    // Buscar el nombre del paciente para mostrarlo en el título
    $conexion = conectarDB();
    $stmt = $conexion->prepare("SELECT nombre, apellido FROM pacientes WHERE numero_documento = ?");
    $stmt->bind_param("s", $documento_url);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $p = $res->fetch_assoc();
        $nombre_paciente_titulo = ' - ' . $p['nombre'] . ' ' . $p['apellido'];
    }
    $stmt->close();
    $conexion->close();
}

$id_cita_url = isset($_GET['id_cita']) ? (int)$_GET['id_cita'] : 0;
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-8">
                    <h1 class="m-0 text-dark">
                        <i class="fas fa-baby mr-2 text-info"></i> 
                        Nueva Consulta Pediátrica <?php echo htmlspecialchars($nombre_paciente_titulo); ?>
                    </h1>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="../controllers/historia_controller.php" method="POST" id="form_historia_pediatrica">
                
                <input type="hidden" id="documento_a_cargar" value="<?php echo $documento_url; ?>">
                <input type="hidden" name="id_cita_a_completar" value="<?php echo $id_cita_url; ?>">
                <input type="hidden" name="form_type" value="pediatrica_completa">
                
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Información del Menor y Responsable</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="tipo_documento">Documento de Identidad</label>
                                    <select class="form-control" id="tipo_documento" name="tipo_documento" required>
                                        <option value="RC">Registro Civil (RC)</option>
                                        <option value="TI">Tarjeta de Identidad (TI)</option>
                                        <option value="CN">Certificado Nacido Vivo (CN)</option>
                                        <option value="CE">Cédula de Extranjería (CE)</option>
                                        <option value="PA">Pasaporte (PA)</option>
                                    </select>
                                </div>
                            </div>
                             <div class="col-md-3">
                                <div class="form-group">
                                    <label for="numero_documento">Número de Documento</label>
                                    <input type="text" class="form-control" id="numero_documento" name="numero_documento" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="nombre">Nombres</label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="apellido">Apellidos</label>
                                    <input type="text" class="form-control" id="apellido" name="apellido" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                             <div class="col-md-3">
                                <div class="form-group">
                                    <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                                    <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="edad_detallada">Edad Actual</label>
                                    <input type="text" class="form-control font-weight-bold" id="edad_detallada" readonly placeholder="--">
                                </div>
                            </div>
                             <div class="col-md-3">
                                <div class="form-group">
                                    <label for="sexo">Sexo</label>
                                    <select class="form-control" id="sexo" name="sexo" required>
                                        <option value="">Seleccione...</option>
                                        <option value="MASCULINO">Masculino (Niño)</option>
                                        <option value="FEMENINO">Femenino (Niña)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="tipo_nacimiento">Tipo de Nacimiento</label>
                                    <select class="form-control" id="tipo_nacimiento" name="tipo_nacimiento">
                                        <option value="DESCONOCIDO">No especificado</option>
                                        <option value="PARTO NORMAL">Parto Vaginal (Normal)</option>
                                        <option value="CESAREA">Cesárea</option>
                                        <option value="INSTRUMENTADO">Instrumentado (Fórceps)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="nombre_padre_madre">Nombre del Padre/Madre/Responsable</label>
                                    <input type="text" class="form-control" id="nombre_padre_madre" name="nombre_padre_madre" placeholder="Nombre completo del acudiente">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="nombre_acompanante">¿Quién acompaña al menor hoy?</label>
                                    <input type="text" class="form-control" id="nombre_acompanante" name="nombre_acompanante" placeholder="Ej: Madre, Abuela, Tía...">
                                </div>
                            </div>
                        </div>
                         <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="direccion">Dirección de Residencia</label>
                                    <input type="text" class="form-control" id="direccion" name="direccion">
                                </div>
                            </div>
                             <div class="col-md-6">
                                <div class="form-group">
                                    <label for="telefono_whatsapp">Teléfono de Contacto (WhatsApp)</label>
                                    <input type="tel" class="form-control" id="telefono_whatsapp" name="telefono_whatsapp">
                                </div>
                            </div>
                        </div>
                    </div> </div> <?php include 'includes/form_anamnesis.php'; ?>

                <?php include 'includes/form_signos_vitales_pediatria.php'; ?>

                <?php include 'includes/form_examen_fisico_pediatria.php'; ?>

                <div class="card card-success">
                    <div class="card-header">
                        <h3 class="card-title">Diagnóstico y Plan</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="diagnostico_principal">Diagnóstico Principal</label>
                            <textarea class="form-control" rows="2" id="diagnostico_principal" name="diagnostico_principal"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="tratamiento">Conducta y Tratamiento</label>
                            <textarea class="form-control" rows="3" id="tratamiento" name="tratamiento"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="solicitud_examenes">Solicitud de Exámenes / Vacunas</label>
                            <textarea class="form-control" rows="2" id="solicitud_examenes" name="solicitud_examenes"></textarea>
                        </div>
                    </div>
                </div>

                <div class="card card-danger">
                    <div class="card-header">
                        <h3 class="card-title">Receta Médica</h3>
                    </div>
                    <div class="card-body" id="receta-medica-container">
                        <div class="row medicamento-row">
                             <div class="col-md-5">
                                <div class="form-group mb-0"><label>Medicamento</label><input type="text" class="form-control" name="medicamento_nombre[]" placeholder="Nombre y presentación"></div>
                            </div>
                             <div class="col-md-4">
                                <div class="form-group mb-0"><label>Dosis / Indicación</label><input type="text" class="form-control" name="medicamento_dosis[]" placeholder="Ej: 5ml cada 8 horas..."></div>
                            </div>
                             <div class="col-md-3">
                                <div class="form-group mb-0"><label>Cantidad</label><input type="text" class="form-control" name="medicamento_cantidad[]" placeholder="Ej: 1 Frasco"></div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn btn-success" id="btn-agregar-medicamento"><i class="fas fa-plus"></i> Agregar Medicamento</button>
                    </div>
                </div>
                
                <div class="pb-5">
                    <button type="submit" class="btn btn-info btn-lg btn-block">
                        <i class="fas fa-save mr-2"></i> Guardar Consulta Pediátrica
                    </button>
                </div>

            </form> 
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>

<script src="../assets/js/historia_pediatrica.js"></script>