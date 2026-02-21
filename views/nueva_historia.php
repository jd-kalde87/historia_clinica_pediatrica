<?php 
// --- INCLUDES INICIALES ---
require_once 'includes/header.php'; 
require_once 'includes/sidebar.php'; 
require_once '../core/db_connection.php';
require_once '../core/funciones.php'; 

// --- 1. LÓGICA DE EDICIÓN ---
$es_edicion = false;
$datos_editar = null;
$meds_editar = [];
$examen_fisico_db = [];

// Variables por defecto
$documento_url = isset($_GET['documento']) ? htmlspecialchars(trim($_GET['documento'])) : '';
$nombre_paciente_titulo = '';
$id_cita_url = isset($_GET['id_cita']) ? (int)$_GET['id_cita'] : 0;

if (isset($_GET['id_historia_editar'])) {
    $id_edit = (int)$_GET['id_historia_editar'];
    $conexion = conectarDB();
    
    // A. Obtener datos generales
    $sql = "SELECT h.*, p.*, p.numero_documento as doc_paciente 
            FROM historias_clinicas h 
            JOIN pacientes p ON h.paciente_documento = p.numero_documento 
            WHERE h.id_historia = $id_edit";
    $res = $conexion->query($sql);
    
    if ($res && $res->num_rows > 0) {
        $datos_editar = $res->fetch_assoc();
        $es_edicion = true;
        $documento_url = $datos_editar['doc_paciente'];
        
        // Decodificar JSON del examen físico
        if (!empty($datos_editar['examen_fisico_json'])) {
            $temp = json_decode($datos_editar['examen_fisico_json'], true);
            foreach ($temp as $item) {
                $examen_fisico_db[$item['sistema']] = $item;
            }
        }
    }

    // B. Obtener medicamentos
    $sql_meds = "SELECT mr.* FROM medicamentos_recetados mr 
                 JOIN recetas_medicas rm ON mr.id_receta = rm.id_receta 
                 WHERE rm.id_historia = $id_edit";
    $res_m = $conexion->query($sql_meds);
    while($m = $res_m->fetch_assoc()) {
        $meds_editar[] = $m;
    }
    $conexion->close();
}

// Búsqueda de nombre si es creación nueva
if (!$es_edicion && !empty($documento_url)) {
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
?>

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-8">
                    <h1 class="m-0 text-dark">
                        <i class="fas fa-baby mr-2 text-info"></i> 
                        <?php echo $es_edicion ? 'Editar Consulta Pediátrica' : 'Nueva Consulta Pediátrica' . $nombre_paciente_titulo; ?>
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
                
                <?php if ($es_edicion): ?>
                    <input type="hidden" name="id_historia_editar" value="<?php echo $datos_editar['id_historia']; ?>">
                <?php endif; ?>
                
                <div class="card card-primary">
                    <div class="card-header"><h3 class="card-title">Información del Menor</h3></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Tipo Documento</label>
                                    <select class="form-control" id="tipo_documento" name="tipo_documento" required>
                                        <option value="RC">Registro Civil</option>
                                        <option value="TI">Tarjeta de Identidad</option>
                                        <option value="CN">Certificado Nacido Vivo</option>
                                        <option value="CE">Cédula de Extranjería</option>
                                        <option value="PA">Pasaporte</option>
                                    </select>
                                    <?php if($es_edicion): ?>
                                        <script>document.getElementById('tipo_documento').value = "<?php echo $datos_editar['tipo_documento']; ?>";</script>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Número Documento</label>
                                    <input type="text" class="form-control" id="numero_documento" name="numero_documento" required value="<?php echo $es_edicion ? $datos_editar['numero_documento'] : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group"><label>Nombres</label><input type="text" class="form-control" id="nombre" name="nombre" required value="<?php echo $es_edicion ? $datos_editar['nombre'] : ''; ?>"></div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group"><label>Apellidos</label><input type="text" class="form-control" id="apellido" name="apellido" required value="<?php echo $es_edicion ? $datos_editar['apellido'] : ''; ?>"></div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group"><label>Fecha Nacimiento</label><input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento" required value="<?php echo $es_edicion ? $datos_editar['fecha_nacimiento'] : ''; ?>"></div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group"><label>Edad</label><input type="text" class="form-control font-weight-bold" id="edad_detallada" readonly placeholder="--"></div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Sexo</label>
                                    <select class="form-control" id="sexo" name="sexo" required>
                                        <option value="MASCULINO">Masculino</option>
                                        <option value="FEMENINO">Femenino</option>
                                    </select>
                                    <?php if($es_edicion): ?><script>document.getElementById('sexo').value = "<?php echo $datos_editar['sexo']; ?>";</script><?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Tipo Nacimiento</label>
                                    <select class="form-control" id="tipo_nacimiento" name="tipo_nacimiento">
                                        <option value="DESCONOCIDO">No especificado</option>
                                        <option value="PARTO NORMAL">Parto Normal</option>
                                        <option value="CESAREA">Cesárea</option>
                                        <option value="INSTRUMENTADO">Instrumentado</option>
                                    </select>
                                    <?php if($es_edicion): ?><script>document.getElementById('tipo_nacimiento').value = "<?php echo $datos_editar['tipo_nacimiento']; ?>";</script><?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Padre/Madre/Responsable</label>
                                    <input type="text" class="form-control" id="nombre_padre_madre" name="nombre_padre_madre" value="<?php echo $es_edicion ? $datos_editar['nombre_padre_madre'] : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Acompañante Hoy</label>
                                    <input type="text" class="form-control" id="nombre_acompanante" name="nombre_acompanante" value="<?php echo $es_edicion ? $datos_editar['nombre_acompanante'] : ''; ?>">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Dirección</label>
                                    <input type="text" class="form-control" id="direccion" name="direccion" value="<?php echo $es_edicion ? $datos_editar['direccion'] : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Teléfono (WhatsApp)</label>
                                    <input type="text" class="form-control" id="telefono_whatsapp" name="telefono_whatsapp" value="<?php echo $es_edicion ? $datos_editar['telefono_whatsapp'] : ''; ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-info">
                    <div class="card-header"><h3 class="card-title">Anamnesis</h3></div>
                    <div class="card-body">
                        <div class="form-group"><label>Motivo de Consulta</label><textarea class="form-control" rows="2" name="motivo_consulta"><?php echo $es_edicion ? $datos_editar['motivo_consulta'] : ''; ?></textarea></div>
                        <div class="form-group"><label>Enfermedad Actual</label><textarea class="form-control" rows="3" name="enfermedad_actual"><?php echo $es_edicion ? $datos_editar['enfermedad_actual'] : ''; ?></textarea></div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label>Antecedentes Personales</label><textarea class="form-control" rows="3" name="antecedentes_personales"><?php echo $es_edicion ? $datos_editar['antecedentes_personales'] : ''; ?></textarea></div></div>
                            <div class="col-md-6"><div class="form-group"><label>Antecedentes Familiares</label><textarea class="form-control" rows="3" name="antecedentes_familiares"><?php echo $es_edicion ? $datos_editar['antecedentes_familiares'] : ''; ?></textarea></div></div>
                        </div>
                    </div>
                </div>

                <div class="card card-purple">
                    <div class="card-header"><h3 class="card-title">Signos Vitales y Antropometría</h3></div>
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
                            <div class="col-md-4"><label>FC (lat/min)</label><input type="number" class="form-control" name="frecuencia_cardiaca" value="<?php echo $es_edicion ? $datos_editar['frecuencia_cardiaca'] : ''; ?>"></div>
                            <div class="col-md-4"><label>FR (resp/min)</label><input type="number" class="form-control" name="frecuencia_respiratoria" value="<?php echo $es_edicion ? $datos_editar['frecuencia_respiratoria'] : ''; ?>"></div>
                            <div class="col-md-4"><label>Temp (°C)</label><input type="number" step="0.1" class="form-control" name="temperatura_c" value="<?php echo $es_edicion ? $datos_editar['temperatura_c'] : ''; ?>"></div>
                        </div>
                    </div>
                </div>

                <?php include 'includes/form_examen_fisico_pediatria.php'; ?>
                <?php if($es_edicion && !empty($examen_fisico_db)): ?>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const datosExamen = <?php echo json_encode($examen_fisico_db); ?>;
                            for (const [sistema, data] of Object.entries(datosExamen)) {
                                const radio = document.querySelector(`input[name="examen_estado[${sistema}]"][value="${data.estado}"]`);
                                if (radio) radio.checked = true;
                                const inputHallazgo = document.querySelector(`input[name="examen_hallazgo[${sistema}]"]`);
                                if (inputHallazgo) inputHallazgo.value = data.hallazgo;
                            }
                        });
                    </script>
                <?php endif; ?>

                <div class="card card-success">
                    <div class="card-header"><h3 class="card-title">Diagnóstico y Plan</h3></div>
                    <div class="card-body">
                        <div class="form-group"><label>Diagnóstico Principal</label><textarea class="form-control" rows="2" name="diagnostico_principal"><?php echo $es_edicion ? $datos_editar['diagnostico_principal'] : ''; ?></textarea></div>
                        <div class="form-group"><label>Conducta / Tratamiento</label><textarea class="form-control" rows="3" name="tratamiento"><?php echo $es_edicion ? $datos_editar['tratamiento'] : ''; ?></textarea></div>
                        <div class="form-group"><label>Órdenes / Vacunas</label><textarea class="form-control" rows="2" name="solicitud_examenes"><?php echo $es_edicion ? $datos_editar['solicitud_examenes'] : ''; ?></textarea></div>
                    </div>
                </div>

                <div class="card card-danger">
                    <div class="card-header"><h3 class="card-title">Receta Médica</h3></div>
                    <div class="card-body" id="receta-medica-container">
                        <?php if($es_edicion && !empty($meds_editar)): ?>
                            <?php foreach($meds_editar as $med): ?>
                                <div class="row medicamento-row mb-2">
                                     <div class="col-md-5"><div class="form-group mb-0"><label>Medicamento</label><input type="text" class="form-control" name="medicamento_nombre[]" value="<?php echo htmlspecialchars($med['nombre_medicamento']); ?>"></div></div>
                                     <div class="col-md-4"><div class="form-group mb-0"><label>Dosis</label><input type="text" class="form-control" name="medicamento_dosis[]" value="<?php echo htmlspecialchars($med['horario_dosis']); ?>"></div></div>
                                     <div class="col-md-3"><div class="form-group mb-0"><label>Cantidad</label><input type="text" class="form-control" name="medicamento_cantidad[]" value="<?php echo htmlspecialchars($med['cantidad']); ?>"></div></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="row medicamento-row">
                                 <div class="col-md-5"><div class="form-group mb-0"><label>Medicamento</label><input type="text" class="form-control" name="medicamento_nombre[]"></div></div>
                                 <div class="col-md-4"><div class="form-group mb-0"><label>Dosis</label><input type="text" class="form-control" name="medicamento_dosis[]"></div></div>
                                 <div class="col-md-3"><div class="form-group mb-0"><label>Cantidad</label><input type="text" class="form-control" name="medicamento_cantidad[]"></div></div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer"><button type="button" class="btn btn-success" id="btn-agregar-medicamento">Agregar Medicamento</button></div>
                </div>
                
                <div class="pb-5">
                    <button type="submit" class="btn btn-info btn-lg btn-block">
                        <i class="fas fa-save mr-2"></i> <?php echo $es_edicion ? 'Actualizar Consulta' : 'Guardar Consulta'; ?>
                    </button>
                </div>

            </form> 
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>

<script src="../assets/js/historia_pediatrica.js"></script>

<link rel="stylesheet" href="../assets/adminlte/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
<script src="../assets/adminlte/plugins/sweetalert2/sweetalert2.min.js"></script>
<script>
// Manejo del formulario vía AJAX
document.getElementById('form_historia_pediatrica').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    // Alerta de carga
    Swal.fire({ 
        title: 'Guardando...', 
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading() 
    });
    
    fetch('../controllers/historia_controller.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if(data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Guardado',
                text: data.message
            }).then(() => {
                // Redirigir a ver la historia recién creada
                window.location.href = 'ver_historia.php?id=' + data.id_historia;
            });
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire('Error', 'Error de conexión', 'error');
    });
});
</script>