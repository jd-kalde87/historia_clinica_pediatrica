<?php
/**
 * ===============================================
 * VISTA DE HISTORIA CLÍNICA - VERSIÓN PEDIÁTRICA
 * ===============================================
 */
require_once 'includes/header.php';
require_once 'includes/sidebar.php'; 
require_once '../core/db_connection.php';
require_once '../core/funciones.php'; 
require_once '../models/consulta_model.php'; 

/**
 * ===============================================
 * HELPER PARA COLORES DE BADGES (PERCENTILES)
 * ===============================================
 */
function getBadgeClass($texto) {
    if (empty($texto) || $texto == 'N/A') return 'badge-light text-dark';
    $t = strtolower($texto);
    if (strpos($t, 'obesidad') !== false || strpos($t, 'desnutrición') !== false || strpos($t, 'riesgo') !== false || strpos($t, '< p3') !== false || strpos($t, '> p97') !== false) {
        return 'badge-danger';
    }
    if (strpos($t, 'sobrepeso') !== false || strpos($t, 'bajo peso') !== false || strpos($t, 'talla baja') !== false || strpos($t, 'alto') !== false) {
        return 'badge-warning';
    }
    if (strpos($t, 'normal') !== false || strpos($t, 'eutrófico') !== false) {
        return 'badge-success';
    }
    return 'badge-secondary';
}

/**
 * Genera el texto de clasificación para TFG (basado en el valor numérico)
 * @param float|null $tfg_valor
 * @return string
 */
function getClasificacionTFGTextoPeds($tfg_valor) {
    if ($tfg_valor === null || $tfg_valor == 0) { return 'N/A'; }
    if ($tfg_valor >= 90) return 'Estadio G1 (>= 90)';
    if ($tfg_valor >= 60) return 'Estadio G2 (60-89)';
    if ($tfg_valor >= 45) return 'Estadio G3a (45-59)';
    if ($tfg_valor >= 30) return 'Estadio G3b (30-44)';
    if ($tfg_valor >= 15) return 'Estadio G4 (15-29)';
    return 'Estadio G5 (< 15)';
}
// --- FIN DE FUNCIONES HELPER ---


// --- VALIDACIÓN DE ID ---
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    echo '<section class="content"><div class="container-fluid"><div class="alert alert-danger mt-3">ID no válido.</div></div></section>';
    require_once 'includes/footer.php'; exit();
}
$id_historia = (int)$_GET['id']; 

// --- OBTENCIÓN DE DATOS ---
$conexion = conectarDB();
$datos = obtenerDetallesConsulta($conexion, $id_historia); 
$conexion->close();

if (!$datos) {
    echo '<section class="content"><div class="container-fluid"><div class="alert alert-warning mt-3">Consulta no encontrada.</div></div></section>';
    require_once 'includes/footer.php'; exit();
}

$consulta = $datos['consulta'];
$medicamentos = $datos['medicamentos'];
$archivos = $datos['archivos'];

$es_control = (isset($consulta['motivo_consulta']) && $consulta['motivo_consulta'] === 'NOTA DE CONTROL / EVOLUCION');

// --- NUEVO: Lógica del Enlace de Edición ---
// Esto decide si el botón de editar lleva al formulario de control o al de historia completa
$link_editar = $es_control 
    ? 'nuevo_control.php?id_historia_editar=' . $id_historia 
    : 'nueva_historia.php?id_historia_editar=' . $id_historia;


// --- PREPARACIÓN DE DATOS PARA VISUALIZAR ---
$nombre_paciente = mb_convert_case(($consulta['nombre']??'') . ' ' . ($consulta['apellido']??''), MB_CASE_TITLE, 'UTF-8');
$nombre_medico = mb_convert_case(($consulta['nombre_medico']??'') . ' ' . ($consulta['apellido_medico']??''), MB_CASE_TITLE, 'UTF-8');

// Cálculo de edad preciso para pediatría
$edad_str = 'N/A';
if (!empty($consulta['fecha_nacimiento'])) {
    $nac = new DateTime($consulta['fecha_nacimiento']);
    $hoy = new DateTime();
    $diff = $hoy->diff($nac);
    $edad_str = ($diff->y > 0 ? $diff->y . 'a ' : '') . $diff->m . 'm ' . $diff->d . 'd';
}

$mensaje_whatsapp_sin_codificar = generarMensajeWhatsApp($consulta, $medicamentos, false);
$telefono_limpio_js = '';
if (!empty($consulta['telefono_whatsapp'])) {
    $telefono_limpio_js = preg_replace('/[^0-9]/', '', $consulta['telefono_whatsapp']);
    if (strlen($telefono_limpio_js) == 10) { $telefono_limpio_js = '57' . $telefono_limpio_js; } 
}

$examen_fisico_data = !empty($consulta['examen_fisico_json']) ? json_decode($consulta['examen_fisico_json'], true) : null;
?>

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-5">
                    <h1 class="m-0 text-dark">
                        <?php echo $es_control ? '<i class="fas fa-clipboard-check text-warning mr-2"></i> Control' : '<i class="fas fa-baby text-info mr-2"></i> Consulta Pediátrica'; ?>
                        <small>(<?php echo htmlspecialchars($consulta['codigo_historia']); ?>)</small>
                    </h1>
                </div>
                
                <div class="col-sm-7">
                    <div class="d-flex justify-content-end flex-wrap">
                        
                        <a href="buscar_paciente.php?documento=<?php echo htmlspecialchars($consulta['numero_documento']); ?>" class="btn btn-secondary mr-2 mb-2 shadow-sm" title="Volver al historial">
                            <i class="fas fa-arrow-left"></i> Volver
                        </a>

                        <div class="btn-group mr-2 mb-2 shadow-sm">
                            <a href="<?php echo $link_editar; ?>" class="btn btn-outline-info" title="Editar Historia">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button type="button" class="btn btn-outline-danger" id="btn-eliminar-historia" data-id="<?php echo $id_historia; ?>" title="Eliminar Historia">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>

                        <a href="nuevo_control.php?documento=<?php echo htmlspecialchars($consulta['numero_documento']); ?><?php echo !$es_control ? '&id_historia_principal=' . $id_historia : ''; ?>" class="btn btn-warning mr-2 mb-2 shadow-sm" title="Nuevo Control">
                            <i class="fas fa-plus"></i> Control
                        </a>
                        
                        <div class="btn-group mb-2 shadow-sm">
                            <a href="../reports/generar_historia_pdf.php?id=<?php echo $id_historia; ?>" target="_blank" class="btn btn-primary" title="Imprimir"><i class="fas fa-print"></i> PDF</a>
                            <?php if (!empty($medicamentos)): ?>
                                <a href="../reports/generar_receta_pdf.php?id=<?php echo $id_historia; ?>" target="_blank" class="btn btn-success"><i class="fas fa-prescription-bottle-alt"></i> Receta</a>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
                </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            
            <div class="card card-primary card-outline">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <strong><i class="fas fa-user mr-1"></i> Paciente:</strong> <?php echo htmlspecialchars($nombre_paciente); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($consulta['tipo_documento'] . ' ' . $consulta['numero_documento']); ?></small>
                        </div>
                        <div class="col-md-4">
                            <strong><i class="fas fa-birthday-cake mr-1"></i> Edad:</strong> <?php echo $edad_str; ?><br>
                            <small class="text-muted">Nacimiento: <?php echo date("d/m/Y", strtotime($consulta['fecha_nacimiento'])); ?></small>
                            <?php if(!empty($consulta['tipo_nacimiento']) && $consulta['tipo_nacimiento'] !== 'DESCONOCIDO'): ?>
                                <br><small class="text-muted">Tipo: <?php echo htmlspecialchars(ucfirst(strtolower($consulta['tipo_nacimiento']))); ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <strong><i class="fas fa-user-shield mr-1"></i> Responsable:</strong><br>
                             <?php echo htmlspecialchars($consulta['nombre_padre_madre'] ?? 'No registrado'); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-info">
                <div class="card-header"><h3 class="card-title">Detalles de la Atención</h3></div>
                <div class="card-body">
                    <p><strong>Fecha y Hora:</strong> <?php echo date("d/m/Y h:i A", strtotime($consulta['fecha_consulta'])); ?><br>
                    <strong>Atendido por:</strong> Dr(a). <?php echo htmlspecialchars($nombre_medico); ?>
                    <?php if(!empty($consulta['nombre_acompanante'])): ?>
                        <br><strong>Acompañante:</strong> <?php echo htmlspecialchars($consulta['nombre_acompanante']); ?>
                    <?php endif; ?>
                    </p><hr>

                    <?php if ($es_control): ?>
                        <p><strong>Evolución / Nota de Control:</strong><br><?php echo nl2br(htmlspecialchars($consulta['enfermedad_actual'] ?? '')); ?></p>
                    <?php else: ?>
                        <div class="row">
                            <div class="col-md-6"><strong>Motivo de Consulta:</strong><br><?php echo nl2br(htmlspecialchars($consulta['motivo_consulta'] ?? '')); ?></div>
                            <div class="col-md-6"><strong>Enfermedad Actual:</strong><br><?php echo nl2br(htmlspecialchars($consulta['enfermedad_actual'] ?? '')); ?></div>
                        </div>
                        <hr>
                        <p><strong>Antecedentes Personales:</strong><br><?php echo nl2br(htmlspecialchars($consulta['antecedentes_personales'] ?? 'Negativos')); ?></p>
                        <p><strong>Antecedentes Familiares:</strong><br><?php echo nl2br(htmlspecialchars($consulta['antecedentes_familiares'] ?? 'Negativos')); ?></p>
                    <?php endif; ?>
                </div>
            </div>

           <?php if (!$es_control): ?>
           <div class="card card-purple">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-ruler-combined mr-2"></i> Signos Vitales y Crecimiento</h3></div>
                <div class="card-body">
                    <div class="row text-center mb-4">
                        <div class="col-md-3 border-right">
                            <h5 class="text-muted">Peso</h5>
                            <h3><?php echo htmlspecialchars($consulta['peso_kg'] ?? '--'); ?> <small>kg</small></h3>
                            <span class="badge <?php echo getBadgeClass($consulta['percentil_peso']); ?>"><?php echo htmlspecialchars($consulta['percentil_peso'] ?? ''); ?></span>
                        </div>
                        <div class="col-md-3 border-right">
                            <h5 class="text-muted">Talla</h5>
                            <h3><?php echo htmlspecialchars($consulta['talla_cm'] ?? '--'); ?> <small>cm</small></h3>
                            <span class="badge <?php echo getBadgeClass($consulta['percentil_talla']); ?>"><?php echo htmlspecialchars($consulta['percentil_talla'] ?? ''); ?></span>
                        </div>
                        <div class="col-md-3 border-right">
                            <h5 class="text-muted">Perímetro Cefálico</h5>
                            <h3><?php echo htmlspecialchars($consulta['perimetro_cefalico_cm'] ?? '--'); ?> <small>cm</small></h3>
                             <span class="badge <?php echo getBadgeClass($consulta['percentil_cefalico']); ?>"><?php echo htmlspecialchars($consulta['percentil_cefalico'] ?? ''); ?></span>
                        </div>
                        <div class="col-md-3">
                            <h5 class="text-muted">IMC</h5>
                            <h3><?php echo htmlspecialchars($consulta['imc'] ?? '--'); ?></h3>
                            <span class="badge <?php echo getBadgeClass($consulta['percentil_imc']); ?>"><?php echo htmlspecialchars($consulta['percentil_imc'] ?? ''); ?></span>
                        </div>
                    </div>
                    <div class="row justify-content-center">
                        <div class="col-md-2 text-center"><strong>F. Cardíaca</strong><br><?php echo htmlspecialchars($consulta['frecuencia_cardiaca'] ?? '--'); ?> /min</div>
                        <div class="col-md-2 text-center"><strong>F. Respiratoria</strong><br><?php echo htmlspecialchars($consulta['frecuencia_respiratoria'] ?? '--'); ?> /min</div>
                        <div class="col-md-2 text-center"><strong>Temperatura</strong><br><?php echo htmlspecialchars($consulta['temperatura_c'] ?? '--'); ?> °C</div>
                    </div>
                </div>
            </div>

            <?php if ($examen_fisico_data): ?>
            <div class="card card-warning">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-stethoscope mr-2"></i> Examen Físico</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped">
                        <thead><tr><th style="width: 30%">Sistema</th><th style="width: 20%">Estado</th><th>Hallazgos</th></tr></thead>
                        <tbody>
                            <?php foreach ($examen_fisico_data as $item): ?>
                                <?php $esAnormal = (($item['estado'] ?? 'Normal') === 'Anormal' || !empty($item['hallazgo'])); ?>
                                <tr class="<?php echo $esAnormal ? 'table-warning' : ''; ?>">
                                    <td><?php echo htmlspecialchars(traducirCodigoSistema($item['sistema'])); ?></td>
                                    <td class="<?php echo $esAnormal ? 'text-danger font-weight-bold' : 'text-success'; ?>">
                                        <?php echo htmlspecialchars($item['estado']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($item['hallazgo'] ?? '-'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                 <?php if(!empty($consulta['examen_fisico'])): ?>
                <div class="card-footer">
                    <strong>Observaciones Generales:</strong><br>
                    <?php echo nl2br(htmlspecialchars($consulta['examen_fisico'])); ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

           <?php endif; // --- FIN CONDICIÓN !$es_control --- ?>

            <div class="card card-success">
                <div class="card-header"><h3 class="card-title">Diagnóstico y Plan</h3></div>
                <div class="card-body">
                    <p><strong>Diagnóstico Principal:</strong><br><?php echo nl2br(htmlspecialchars($consulta['diagnostico_principal'] ?? '')); ?></p>
                    <hr>
                    <p><strong>Tratamiento / Conducta:</strong><br><?php echo nl2br(htmlspecialchars($consulta['tratamiento'] ?? '')); ?></p>
                    <?php if(!empty($consulta['solicitud_examenes'])): ?>
                    <hr>
                    <p><strong>Órdenes / Vacunas:</strong><br><?php echo nl2br(htmlspecialchars($consulta['solicitud_examenes'])); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($medicamentos)): ?>
            <div class="card card-danger">
                <div class="card-header"><h3 class="card-title">Receta Médica</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm"> 
                        <thead><tr><th>Medicamento</th><th>Dosis/Indicación</th><th>Cant.</th></tr></thead>
                        <tbody>
                            <?php foreach ($medicamentos as $m): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($m['nombre_medicamento']); ?></td>
                                <td><?php echo htmlspecialchars($m['horario_dosis']); ?></td>
                                <td><?php echo htmlspecialchars($m['cantidad']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <div class="card card-secondary">
                <div class="card-header"><h3 class="card-title">Archivos Adjuntos</h3></div>
                <div class="card-body">
                    <form action="../controllers/archivo_controller.php" method="post" enctype="multipart/form-data" class="mb-3">
                        <input type="hidden" name="id_historia" value="<?php echo $id_historia; ?>">
                        <input type="hidden" name="documento_paciente" value="<?php echo htmlspecialchars($consulta['numero_documento']); ?>">
                        <div class="input-group">
                            <div class="custom-file">
                                <input type="file" class="custom-file-input" id="archivo" name="archivo" required>
                                <label class="custom-file-label" for="archivo">Seleccionar archivo...</label>
                            </div>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="submit">Subir</button>
                            </div>
                        </div>
                    </form>
                    <?php if (!empty($archivos)): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($archivos as $a): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center p-2">
                                    <span><i class="fas fa-paperclip mr-2"></i> <?php echo htmlspecialchars($a['nombre_archivo']); ?></span>
                                    <a href="<?php echo (defined('BASE_URL') ? BASE_URL : '../') . htmlspecialchars($a['ruta_archivo']); ?>" target="_blank" class="btn btn-xs btn-info"><i class="fas fa-eye"></i> Ver</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: echo '<small class="text-muted">Sin archivos adjuntos.</small>'; endif; ?>
                </div>
            </div>

        </div>
    </section> 
</div> 

<div id="texto-whatsapp-oculto" style="display:none;"><?php echo htmlspecialchars($mensaje_whatsapp_sin_codificar); ?></div>

<?php require_once 'includes/footer.php'; ?>

<script src="../assets/adminlte/plugins/sweetalert2/sweetalert2.all.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // Script para mostrar el nombre del archivo seleccionado
    const inputFile = document.querySelector('.custom-file-input');
    if(inputFile){
        inputFile.addEventListener('change', function(e){
            var fileName = document.getElementById("archivo").files[0].name;
            var nextSibling = e.target.nextElementSibling;
            nextSibling.innerText = fileName;
        });
    }

    // --- NUEVO: SCRIPT PARA ELIMINAR HISTORIA PEDIÁTRICA ---
    $('#btn-eliminar-historia').on('click', function() {
        const idHistoria = $(this).data('id');
        Swal.fire({
            title: '¿Estás seguro?',
            text: "Se eliminará toda la información de esta consulta pediátrica (incluyendo recetas y archivos). ¡No se puede deshacer!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Petición AJAX al controlador
                $.post('../controllers/historia_controller.php', { 
                    accion: 'eliminar_historia', 
                    id_historia: idHistoria 
                }, function(response) {
                    if(response.success) {
                        Swal.fire('Eliminado', 'La consulta ha sido eliminada correctamente.', 'success')
                        .then(() => { 
                            // Redirigir al historial del paciente
                            window.location.href = 'buscar_paciente.php?documento=<?php echo htmlspecialchars($consulta['numero_documento']); ?>'; 
                        });
                    } else {
                        Swal.fire('Error', response.message || 'No se pudo eliminar la consulta.', 'error');
                    }
                }, 'json')
                .fail(function() {
                    Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
                });
            }
        });
    });

    // (Aquí iría el script de WhatsApp si lo tienes)
});
</script>