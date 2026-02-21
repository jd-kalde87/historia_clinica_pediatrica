<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'includes/header.php';
require_once 'includes/sidebar_secretaria.php';
require_once '../core/db_connection.php';
require_once '../core/funciones.php';
require_once '../core/config.php';

// --- LÓGICA PARA CARGAR PACIENTES Y MÉDICOS ---
$conexion = conectarDB();
$sql_pacientes = "SELECT numero_documento, nombre, apellido FROM pacientes ORDER BY apellido ASC";
$resultado_pacientes = $conexion->query($sql_pacientes);
$pacientes = [];
if ($resultado_pacientes) {
    while($fila = $resultado_pacientes->fetch_assoc()) { $pacientes[] = $fila; }
}
$sql_medicos = "SELECT id_medico, nombre_medico, apellido_medico FROM usuarios WHERE rol = 'Medico' ORDER BY apellido_medico ASC";
$resultado_medicos = $conexion->query($sql_medicos);
$medicos = [];
if ($resultado_medicos) {
    while($fila = $resultado_medicos->fetch_assoc()) { $medicos[] = $fila; }
}
$conexion->close();
?>

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2"><div class="col-sm-6"><h1 class="m-0">Agenda de Citas Pediátricas</h1></div></div>
        </div>
    </div>
    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary">
                <div class="card-body p-0">
                    <div id="calendar"></div>
                </div>
            </div>
        </div>
    </section>

<div class="modal fade" id="modal-cita" tabindex="-1" role="dialog" aria-labelledby="modalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="modal-title"></h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="modal-body-content">
            </div>
            <div class="modal-footer justify-content-between" id="modal-footer-content">
            </div>
        </div>
    </div>
</div>

<div id="form-container-template" style="display: none;">
    <form id="form-cita" action="../controllers/cita_controller.php" method="POST">
        <input type="hidden" name="action" id="form_action" value="guardar">
        <input type="hidden" name="tipo_registro" id="tipo_registro" value="existente">
        <input type="hidden" id="id_cita" name="id_cita">

        <div id="seccion-paciente-existente">
            <div class="form-group">
                <label for="paciente_documento">Seleccione el Paciente</label>
                <select class="form-control" id="paciente_documento" name="paciente_documento" required style="width: 100%;">
                    <option value="">-- Elija un paciente --</option>
                    <?php foreach($pacientes as $paciente): ?>
                        <option value="<?php echo htmlspecialchars($paciente['numero_documento']); ?>">
                            <?php echo htmlspecialchars($paciente['apellido'] . ', ' . $paciente['nombre']) . ' (Doc: ' . $paciente['numero_documento'] . ')'; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <a href="#" id="btn-mostrar-form-nuevo" class="btn btn-success btn-sm"><i class="fas fa-user-plus mr-1"></i> Paciente nuevo</a>
        </div>

        <div id="seccion-paciente-nuevo" style="display: none;">
            <h5 class="text-info"><i class="fas fa-child"></i> Datos del Nuevo Paciente Pediátrico</h5>
            <div class="row">
                <div class="col-md-6"><div class="form-group"><label>Tipo Documento</label><select class="form-control" name="nuevo_tipo_documento"><option value="RC">Registro Civil</option><option value="TI">Tarjeta Identidad</option><option value="CN">Nacido Vivo</option></select></div></div>
                <div class="col-md-6"><div class="form-group"><label>Nº de Documento</label><input type="text" class="form-control" name="nuevo_numero_documento"></div></div>
            </div>
            <div class="row">
                <div class="col-md-6"><div class="form-group"><label>Nombres</label><input type="text" class="form-control texto-mayusculas" name="nuevo_nombre"></div></div>
                <div class="col-md-6"><div class="form-group"><label>Apellidos</label><input type="text" class="form-control texto-mayusculas" name="nuevo_apellido"></div></div>
            </div>
            <div class="row">
                <div class="col-md-6"><div class="form-group"><label>Fecha de Nacimiento</label><input type="date" class="form-control" name="nuevo_fecha_nacimiento"></div></div>
                <div class="col-md-6"><div class="form-group"><label>Sexo</label><select class="form-control" name="nuevo_sexo"><option value="MASCULINO">Masculino</option><option value="FEMENINO">Femenino</option></select></div></div>
            </div>
             <div class="row">
                <div class="col-md-6"><div class="form-group"><label>Nombre Responsable (Padre/Madre)</label><input type="text" class="form-control texto-mayusculas" name="nuevo_nombre_padre_madre"></div></div>
                <div class="col-md-6"><div class="form-group"><label>Teléfono (WhatsApp)</label><input type="text" class="form-control" name="nuevo_telefono_whatsapp"></div></div>
            </div>
             <a href="#" id="btn-mostrar-form-existente" class="btn btn-default btn-sm">Cancelar registro</a>
        </div>
        
        <hr>

        <div class="form-group">
            <label for="id_medico">Asignar al Médico</label>
            <select class="form-control" id="id_medico" name="id_medico" required>
                <option value="">-- Elija un médico --</option>
                <?php foreach($medicos as $medico): ?>
                    <option value="<?php echo $medico['id_medico']; ?>">
                        <?php echo 'Dr(a). ' . htmlspecialchars($medico['nombre_medico'] . ' ' . $medico['apellido_medico']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="tipo_consulta">Tipo de consulta</label>
            <select class="form-control" id="tipo_consulta" name="tipo_consulta" required>
                <option value="Nueva">Consulta nueva</option>
                <option value="Control">Consulta de control</option>
            </select>
            <small class="form-text text-muted">Nueva: primera vez o motivo nuevo. Control: seguimiento / evolución.</small>
        </div>
        <div class="row">
            <div class="col-md-6"><div class="form-group"><label for="fecha_cita">Fecha</label><input type="date" class="form-control" id="fecha_cita" name="fecha_cita" required></div></div>
            <div class="col-md-6"><div class="form-group"><label for="hora_cita">Hora</label><input type="time" class="form-control" id="hora_cita" name="hora_cita" min="06:00" max="22:00" required title="Horario de atención: 6:00 AM - 10:00 PM"></div></div>
        </div>
        <div class="form-group">
            <label for="notas_secretaria">Notas (Motivo de la cita, etc.)</label>
            <textarea class="form-control" id="notas_secretaria" name="notas_secretaria" rows="3"></textarea>
        </div>
    </form>
</div>

<div id="texto-a-copiar" style="display:none;"></div>

<?php require_once 'includes/footer.php'; ?>

<link href="../assets/adminlte/plugins/select2/css/select2.min.css" rel="stylesheet" />
<link href="../assets/adminlte/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css" rel="stylesheet">
<script src="../assets/adminlte/plugins/select2/js/select2.full.min.js"></script>

<script src="../assets/js/agenda-citas.js"></script>