<?php
/**
 * ===============================================
 * NUEVO CONTROL PEDIÁTRICO / NOTA DE EVOLUCIÓN
 * ===============================================
 */
require_once 'includes/header.php';
require_once 'includes/sidebar.php'; 
require_once '../core/db_connection.php';
require_once '../core/funciones.php'; 

$nombre_paciente_titulo = 'Paciente no encontrado';
$documento_paciente = '';
$edad_str = '';

if (isset($_GET['documento'])) {
    $documento_paciente = htmlspecialchars(trim($_GET['documento']));
    $conexion = conectarDB();
    $stmt = $conexion->prepare("SELECT nombre, apellido, fecha_nacimiento FROM pacientes WHERE numero_documento = ?");
    $stmt->bind_param("s", $documento_paciente);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $p = $res->fetch_assoc();
        $nombre_paciente_titulo = mb_convert_case(($p['nombre'] ?? '') . ' ' . ($p['apellido'] ?? ''), MB_CASE_TITLE, 'UTF-8');
        
        // Cálculo rápido de edad para mostrar en el título
        if (!empty($p['fecha_nacimiento'])) {
            $nac = new DateTime($p['fecha_nacimiento']);
            $hoy = new DateTime();
            $diff = $hoy->diff($nac);
            $edad_str = ' (' . ($diff->y > 0 ? $diff->y . 'a ' : '') . $diff->m . 'm)';
        }
    }
    $stmt->close(); $conexion->close();
}

$id_cita_url = isset($_GET['id_cita']) ? (int)$_GET['id_cita'] : 0;
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-8">
                    <h1 class="m-0 text-dark">
                        <i class="fas fa-baby mr-2 text-warning"></i> 
                        Nota de Control Pediátrico
                    </h1>
                    <h5>Paciente: <?php echo htmlspecialchars($nombre_paciente_titulo) . $edad_str; ?></h5>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="../controllers/historia_controller.php" method="POST" id="form_control_medico">
                
                <input type="hidden" name="numero_documento" value="<?php echo htmlspecialchars($documento_paciente); ?>">
                <input type="hidden" name="id_cita_a_completar" value="<?php echo $id_cita_url; ?>">
                <input type="hidden" name="form_type" value="control"> 
                
                <input type="hidden" name="tipo_documento" value=""><input type="hidden" name="nombre" value=""><input type="hidden" name="apellido" value=""><input type="hidden" name="fecha_nacimiento" value=""><input type="hidden" name="sexo" value=""><input type="hidden" name="direccion" value=""><input type="hidden" name="telefono_whatsapp" value=""><input type="hidden" name="motivo_consulta" value="NOTA DE CONTROL / EVOLUCION"><input type="hidden" name="antecedentes_personales" value=""><input type="hidden" name="antecedentes_familiares" value=""><input type="hidden" name="examen_fisico" value="">

                <div class="card card-success">
                    <div class="card-header"><h3 class="card-title">Evolución y Plan a Seguir</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="enfermedad_actual">Evolución / Nota de Control</label>
                            <textarea class="form-control" rows="4" id="enfermedad_actual" name="enfermedad_actual" placeholder="Describa la evolución del paciente..."></textarea>
                        </div>
                        <div class="form-group">
                            <label for="hallazgos_examen_fisico">Hallazgos del Examen Físico (Opcional)</label>
                            <textarea class="form-control" rows="3" id="hallazgos_examen_fisico" name="hallazgos_examen_fisico"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="diagnostico_principal">Diagnóstico (Actualizado)</label>
                            <textarea class="form-control" rows="3" id="diagnostico_principal" name="diagnostico_principal"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="solicitud_examenes">Solicitud de Exámenes / Vacunas</label>
                            <textarea class="form-control" rows="3" id="solicitud_examenes" name="solicitud_examenes"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="tratamiento">Conducta y Tratamiento (Actualizado)</label>
                            <textarea class="form-control" rows="3" id="tratamiento" name="tratamiento"></textarea>
                        </div>
                    </div>
                </div>

                <div class="card card-danger">
                    <div class="card-header"><h3 class="card-title">Receta Médica</h3></div>
                    <div class="card-body" id="receta-medica-container">
                        <div class="row medicamento-row">
                             <div class="col-md-5"><div class="form-group mb-0"><label>Medicamento</label><input type="text" class="form-control" name="medicamento_nombre[]"></div></div>
                             <div class="col-md-4"><div class="form-group mb-0"><label>Dosis</label><input type="text" class="form-control" name="medicamento_dosis[]"></div></div>
                             <div class="col-md-3"><div class="form-group mb-0"><label>Cantidad</label><input type="text" class="form-control" name="medicamento_cantidad[]"></div></div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn btn-success" id="btn-agregar-medicamento"><i class="fas fa-plus"></i> Agregar Medicamento</button>
                    </div>
                </div>
                
                <div class="pb-5">
                    <button type="submit" class="btn btn-warning btn-lg btn-block">Guardar Nota de Control</button>
                </div>

            </form> 
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>
<script src="../assets/js/historia_clinica.js"></script>