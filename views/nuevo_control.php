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
require_once '../models/consulta_model.php';

// --- 1. LÓGICA DE EDICIÓN O NUEVO CONTROL ---
$datos_editar = null;
$meds_editar = [];
$es_edicion = false;
$documento_paciente = '';
$nombre_paciente_titulo = 'Paciente no encontrado';
$datos_paciente_fijos = []; // Para guardar edad, sexo, etc. para calculos

// A. MODO EDICIÓN (Si venimos de editar un control existente)
if (isset($_GET['id_historia_editar'])) {
    $id_edit = (int)$_GET['id_historia_editar'];
    $conexion = conectarDB();
    
    // Traer datos de la historia y del paciente
    $sql = "SELECT h.*, p.nombre, p.apellido, p.numero_documento, p.fecha_nacimiento, p.sexo 
            FROM historias_clinicas h 
            JOIN pacientes p ON h.paciente_documento = p.numero_documento 
            WHERE h.id_historia = $id_edit";
    $res = $conexion->query($sql);
    
    if ($res && $res->num_rows > 0) {
        $datos_editar = $res->fetch_assoc();
        $es_edicion = true;
        $documento_paciente = $datos_editar['numero_documento'];
        $nombre_paciente_titulo = mb_convert_case(($datos_editar['nombre'] ?? '') . ' ' . ($datos_editar['apellido'] ?? ''), MB_CASE_TITLE, 'UTF-8');
        
        $datos_paciente_fijos['fecha_nacimiento'] = $datos_editar['fecha_nacimiento'];
        $datos_paciente_fijos['sexo'] = $datos_editar['sexo'];
    }

    // Traer medicamentos
    $sql_meds = "SELECT mr.* FROM medicamentos_recetados mr 
                 JOIN recetas_medicas rm ON mr.id_receta = rm.id_receta 
                 WHERE rm.id_historia = $id_edit";
    $res_m = $conexion->query($sql_meds);
    while($m = $res_m->fetch_assoc()) {
        $meds_editar[] = $m;
    }
    
    $conexion->close();

// B. MODO NUEVO CONTROL
} elseif (isset($_GET['documento'])) {
    $documento_paciente = htmlspecialchars(trim($_GET['documento']));
    $conexion = conectarDB();
    
    $stmt = $conexion->prepare("SELECT nombre, apellido, fecha_nacimiento, sexo FROM pacientes WHERE numero_documento = ?");
    $stmt->bind_param("s", $documento_paciente);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        $paciente = $resultado->fetch_assoc();
        $nombre_paciente_titulo = mb_convert_case(($paciente['nombre'] ?? '') . ' ' . ($paciente['apellido'] ?? ''), MB_CASE_TITLE, 'UTF-8');
        
        $datos_paciente_fijos['fecha_nacimiento'] = $paciente['fecha_nacimiento'];
        $datos_paciente_fijos['sexo'] = $paciente['sexo'];
    }
    $stmt->close();
    $conexion->close();
}

$id_cita_url = isset($_GET['id_cita']) ? (int)$_GET['id_cita'] : 0;

// --- 2. HISTORIA CLÍNICA DE REFERENCIA (principal de la que se deriva el control) ---
$id_historia_principal = isset($_GET['id_historia_principal']) ? (int)$_GET['id_historia_principal'] : 0;
$historia_principal_datos = null;
if (!empty($documento_paciente)) {
    $conexion = conectarDB();
    if ($id_historia_principal <= 0) {
        // Si no se pasó id, usar la última historia "principal" (no control) del paciente
        $stmt_ref = $conexion->prepare("SELECT id_historia FROM historias_clinicas 
            WHERE paciente_documento = ? AND (motivo_consulta IS NULL OR motivo_consulta != 'NOTA DE CONTROL / EVOLUCION') 
            ORDER BY fecha_consulta DESC LIMIT 1");
        $stmt_ref->bind_param("s", $documento_paciente);
        $stmt_ref->execute();
        $res_ref = $stmt_ref->get_result();
        if ($res_ref && $res_ref->num_rows > 0) {
            $id_historia_principal = (int)$res_ref->fetch_assoc()['id_historia'];
        }
        $stmt_ref->close();
    }
    if ($id_historia_principal > 0) {
        $historia_principal_datos = obtenerDetallesConsulta($conexion, $id_historia_principal);
    }
    $conexion->close();
}

?>

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-8">
                    <h1 class="m-0" id="titulo-formulario">
                        <?php echo $es_edicion ? '<i class="fas fa-edit text-info"></i> Editar Control' : '<i class="fas fa-plus-circle text-warning"></i> Nuevo Control Pediátrico'; ?>
                    </h1>
                    <h5 class="text-muted">Paciente: <strong><?php echo htmlspecialchars($nombre_paciente_titulo); ?></strong></h5>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8">
            <form action="../controllers/historia_controller.php" method="POST" id="form_control_medico">
                
                <input type="hidden" name="numero_documento" value="<?php echo htmlspecialchars($documento_paciente); ?>">
                <input type="hidden" name="id_cita_a_completar" value="<?php echo $id_cita_url; ?>">
                <input type="hidden" name="form_type" value="control"> <?php if ($es_edicion): ?>
                    <input type="hidden" name="id_historia_editar" value="<?php echo $datos_editar['id_historia']; ?>">
                <?php endif; ?>

                <input type="hidden" id="fecha_nacimiento" name="fecha_nacimiento" value="<?php echo $datos_paciente_fijos['fecha_nacimiento'] ?? ''; ?>">
                <input type="hidden" id="sexo" name="sexo" value="<?php echo $datos_paciente_fijos['sexo'] ?? ''; ?>">
                
                <input type="hidden" name="tipo_documento" value="">
                <input type="hidden" name="nombre" value="">
                <input type="hidden" name="apellido" value="">
                <input type="hidden" name="motivo_consulta" value="NOTA DE CONTROL / EVOLUCION">
                <input type="hidden" name="antecedentes_personales" value="">
                <input type="hidden" name="antecedentes_familiares" value="">
                <input type="hidden" name="examen_fisico" value="">

                <div class="card card-purple">
                    <div class="card-header"><h3 class="card-title">Signos Vitales del Control</h3></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <label>Peso (kg)</label>
                                <input type="number" step="0.01" class="form-control" id="peso_kg" name="peso_kg" value="<?php echo $es_edicion ? $datos_editar['peso_kg'] : ''; ?>">
                                <input type="hidden" id="percentil_peso" name="percentil_peso" value="<?php echo $es_edicion ? $datos_editar['percentil_peso'] : ''; ?>">
                                <span id="alerta_peso_edad" class="badge mt-1 badge-light"></span>
                            </div>
                            <div class="col-md-3">
                                <label>Talla (cm)</label>
                                <input type="number" step="0.1" class="form-control" id="talla_cm" name="talla_cm" value="<?php echo $es_edicion ? $datos_editar['talla_cm'] : ''; ?>">
                                <input type="hidden" id="percentil_talla" name="percentil_talla" value="<?php echo $es_edicion ? $datos_editar['percentil_talla'] : ''; ?>">
                                <span id="alerta_talla_edad" class="badge mt-1 badge-light"></span>
                            </div>
                            <div class="col-md-3">
                                <label>P. Cefálico (cm)</label>
                                <input type="number" step="0.1" class="form-control" id="perimetro_cefalico_cm" name="perimetro_cefalico_cm" value="<?php echo $es_edicion ? $datos_editar['perimetro_cefalico_cm'] : ''; ?>">
                                <input type="hidden" id="percentil_cefalico" name="percentil_cefalico" value="<?php echo $es_edicion ? $datos_editar['percentil_cefalico'] : ''; ?>">
                                <span id="alerta_cefalico_edad" class="badge mt-1 badge-light"></span>
                            </div>
                            <div class="col-md-3">
                                <label>IMC</label>
                                <input type="text" class="form-control" id="imc" name="imc" readonly value="<?php echo $es_edicion ? $datos_editar['imc'] : ''; ?>">
                                <input type="hidden" id="percentil_imc" name="percentil_imc" value="<?php echo $es_edicion ? $datos_editar['percentil_imc'] : ''; ?>">
                                <span id="alerta_imc_edad" class="badge mt-1 badge-light"></span>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-4">
                                <label>FC (lat/min)</label>
                                <input type="number" class="form-control" name="frecuencia_cardiaca" value="<?php echo $es_edicion ? $datos_editar['frecuencia_cardiaca'] : ''; ?>">
                            </div>
                            <div class="col-md-4">
                                <label>FR (resp/min)</label>
                                <input type="number" class="form-control" name="frecuencia_respiratoria" value="<?php echo $es_edicion ? $datos_editar['frecuencia_respiratoria'] : ''; ?>">
                            </div>
                            <div class="col-md-4">
                                <label>Temp (°C)</label>
                                <input type="number" step="0.1" class="form-control" name="temperatura_c" value="<?php echo $es_edicion ? $datos_editar['temperatura_c'] : ''; ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-success">
                    <div class="card-header">
                        <h3 class="card-title">Evolución Médica</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Nota de Evolución / Subjetivo</label>
                            <textarea class="form-control" rows="4" name="enfermedad_actual" placeholder="Describa la evolución del paciente..."><?php echo $es_edicion ? htmlspecialchars($datos_editar['enfermedad_actual']) : ''; ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Hallazgos Físicos Relevantes (Opcional)</label>
                            <textarea class="form-control" rows="3" name="hallazgos_examen_fisico" placeholder="Solo hallazgos positivos..."><?php echo $es_edicion ? htmlspecialchars($datos_editar['hallazgos_examen_fisico']) : ''; ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Diagnóstico (Confirmado o Actualizado)</label>
                            <textarea class="form-control" rows="2" name="diagnostico_principal"><?php echo $es_edicion ? htmlspecialchars($datos_editar['diagnostico_principal']) : ''; ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Nuevas Órdenes / Exámenes / Vacunas</label>
                            <textarea class="form-control" rows="2" name="solicitud_examenes"><?php echo $es_edicion ? htmlspecialchars($datos_editar['solicitud_examenes']) : ''; ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Plan de Manejo / Tratamiento</label>
                            <textarea class="form-control" rows="3" name="tratamiento"><?php echo $es_edicion ? htmlspecialchars($datos_editar['tratamiento']) : ''; ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="card card-danger">
                    <div class="card-header">
                        <h3 class="card-title">Receta Médica</h3>
                    </div>
                    <div class="card-body" id="receta-medica-container">
                        <?php if($es_edicion && !empty($meds_editar)): ?>
                            <?php foreach($meds_editar as $med): ?>
                                <div class="row medicamento-row mb-2 align-items-end">
                                     <div class="col-md-5"><div class="form-group mb-0"><label>Medicamento</label><input type="text" class="form-control" name="medicamento_nombre[]" value="<?php echo htmlspecialchars($med['nombre_medicamento']); ?>"></div></div>
                                     <div class="col-md-4"><div class="form-group mb-0"><label>Dosis</label><input type="text" class="form-control" name="medicamento_dosis[]" value="<?php echo htmlspecialchars($med['horario_dosis']); ?>"></div></div>
                                     <div class="col-md-3"><div class="form-group mb-0"><label>Cantidad</label><input type="text" class="form-control" name="medicamento_cantidad[]" value="<?php echo htmlspecialchars($med['cantidad']); ?>"></div></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="row medicamento-row mb-2 align-items-end">
                                 <div class="col-md-5"><div class="form-group mb-0"><label>Medicamento</label><input type="text" class="form-control" name="medicamento_nombre[]"></div></div>
                                 <div class="col-md-4"><div class="form-group mb-0"><label>Dosis</label><input type="text" class="form-control" name="medicamento_dosis[]"></div></div>
                                 <div class="col-md-3"><div class="form-group mb-0"><label>Cantidad</label><input type="text" class="form-control" name="medicamento_cantidad[]"></div></div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn btn-success" id="btn-agregar-medicamento">Agregar Otro Medicamento</button>
                    </div>
                </div>
                
                <div class="pb-5"> 
                    <button type="submit" class="btn btn-warning btn-lg btn-block">
                        <i class="fas fa-save mr-2"></i> <?php echo $es_edicion ? 'Guardar Cambios' : 'Guardar Control'; ?>
                    </button>
                </div>

            </form>
                </div>

                <div class="col-lg-4">
                    <div class="sticky-top" style="top: 1rem;">
                        <?php if ($historia_principal_datos): 
                            $ref = $historia_principal_datos['consulta'];
                            $ref_meds = $historia_principal_datos['medicamentos'];
                            $es_ref_control = (isset($ref['motivo_consulta']) && $ref['motivo_consulta'] === 'NOTA DE CONTROL / EVOLUCION');
                        ?>
                        <div class="card card-outline card-info">
                            <div class="card-header py-2">
                                <h3 class="card-title mb-0"><i class="fas fa-file-medical-alt mr-1"></i> Historia de referencia</h3>
                                <div class="card-tools">
                                    <a href="ver_historia.php?id=<?php echo $id_historia_principal; ?>" class="btn btn-tool btn-sm" title="Ver completa"><i class="fas fa-external-link-alt"></i></a>
                                </div>
                            </div>
                            <div class="card-body p-3 historia-referencia-body">
                                <p class="mb-1"><strong><?php echo htmlspecialchars($ref['codigo_historia'] ?? ''); ?></strong><br>
                                <span class="text-muted"><?php echo date("d/m/Y H:i", strtotime($ref['fecha_consulta'])); ?></span></p>
                                <?php if ($es_ref_control): ?>
                                    <p class="mb-1"><strong>Evolución:</strong><br><?php echo nl2br(htmlspecialchars(mb_substr($ref['enfermedad_actual'] ?? '', 0, 200))); ?><?php echo mb_strlen($ref['enfermedad_actual'] ?? '') > 200 ? '…' : ''; ?></p>
                                <?php else: ?>
                                    <p class="mb-1"><strong>Motivo:</strong><br><?php echo nl2br(htmlspecialchars(mb_substr($ref['motivo_consulta'] ?? '', 0, 150))); ?><?php echo mb_strlen($ref['motivo_consulta'] ?? '') > 150 ? '…' : ''; ?></p>
                                    <p class="mb-1"><strong>Enfermedad actual:</strong><br><?php echo nl2br(htmlspecialchars(mb_substr($ref['enfermedad_actual'] ?? '', 0, 200))); ?><?php echo mb_strlen($ref['enfermedad_actual'] ?? '') > 200 ? '…' : ''; ?></p>
                                <?php endif; ?>
                                <div class="row text-center mt-2 mb-1">
                                    <div class="col-3">Peso<br><strong><?php echo htmlspecialchars($ref['peso_kg'] ?? '--'); ?></strong> kg</div>
                                    <div class="col-3">Talla<br><strong><?php echo htmlspecialchars($ref['talla_cm'] ?? '--'); ?></strong> cm</div>
                                    <div class="col-3">IMC<br><strong><?php echo htmlspecialchars($ref['imc'] ?? '--'); ?></strong></div>
                                    <div class="col-3">Temp<br><strong><?php echo htmlspecialchars($ref['temperatura_c'] ?? '--'); ?></strong> °C</div>
                                </div>
                                <p class="mb-1 mt-1"><strong>Diagnóstico:</strong><br><?php echo nl2br(htmlspecialchars(mb_substr($ref['diagnostico_principal'] ?? '', 0, 250))); ?><?php echo mb_strlen($ref['diagnostico_principal'] ?? '') > 250 ? '…' : ''; ?></p>
                                <p class="mb-1"><strong>Tratamiento:</strong><br><?php echo nl2br(htmlspecialchars(mb_substr($ref['tratamiento'] ?? '', 0, 250))); ?><?php echo mb_strlen($ref['tratamiento'] ?? '') > 250 ? '…' : ''; ?></p>
                                <?php if (!empty($ref_meds)): ?>
                                    <p class="mb-0"><strong>Receta:</strong><br>
                                    <?php foreach (array_slice($ref_meds, 0, 5) as $m): ?>
                                        <span class="badge badge-light text-dark"><?php echo htmlspecialchars($m['nombre_medicamento']); ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($ref_meds) > 5): ?><span class="text-muted">+<?php echo count($ref_meds) - 5; ?> más</span><?php endif; ?>
                                    </p>
                                <?php endif; ?>
                                <a href="ver_historia.php?id=<?php echo $id_historia_principal; ?>" class="btn btn-sm btn-info btn-block mt-2">Ver historia completa</a>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="card card-outline card-secondary">
                            <div class="card-body py-3 text-center text-muted historia-referencia-body">
                                <i class="fas fa-info-circle fa-2x mb-2"></i>
                                <p class="mb-0">No hay historia clínica principal de referencia para este paciente.</p>
                                <p class="mb-0">Si abres «Nuevo Control» desde una consulta, aquí se mostrará esa historia.</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>

<link rel="stylesheet" href="../assets/adminlte/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
<script src="../assets/adminlte/plugins/sweetalert2/sweetalert2.min.js"></script>

<script src="../assets/js/historia_pediatrica.js"></script>

<script>
document.getElementById('form_control_medico').addEventListener('submit', function(e) {
    e.preventDefault(); // Detiene el envío normal
    
    // Preparar datos
    const formData = new FormData(this);
    
    // Mostrar alerta de carga
    Swal.fire({
        title: 'Guardando Control...',
        text: 'Procesando la información...',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    // Enviar por AJAX
    fetch('../controllers/historia_controller.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '¡Guardado!',
                text: data.message,
                confirmButtonText: 'Ver Detalles'
            }).then((result) => {
                // Redirigir a ver la historia recién creada/editada
                window.location.href = 'ver_historia.php?id=' + data.id_historia;
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No se pudo conectar con el servidor.'
        });
    });
});
</script>