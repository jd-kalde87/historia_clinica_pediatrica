<?php
session_start();
// Usamos __DIR__ para crear rutas absolutas y seguras
require_once __DIR__ . '/../core/fpdf/fpdf.php';
require_once __DIR__ . '/../core/db_connection.php';
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/funciones.php'; // Necesario para calcularEdad

/**
 * 1. VALIDACIÓN DEL ID DE HISTORIA
 */
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) { 
    die('ID de consulta no válido.'); 
}
$id_historia = (int)$_GET['id'];

/**
 * 2. CONEXIÓN Y CONSULTAS A LA BASE DE DATOS
 */
$conexion = conectarDB();

// --- CAMBIO: Se añade hc.talla_cm ---
$sql_info = "SELECT p.nombre, p.apellido, p.numero_documento, p.sexo, p.fecha_nacimiento, 
                    m.nombre_medico, m.apellido_medico, m.especialidad, m.registro_medico, m.cedula_medico, 
                    rm.fecha_emision, hc.motivo_consulta, hc.peso_kg, hc.talla_cm
             FROM historias_clinicas hc
             JOIN pacientes p ON hc.paciente_documento = p.numero_documento
             JOIN usuarios m ON hc.id_medico = m.id_medico
             JOIN recetas_medicas rm ON hc.id_historia = rm.id_historia
             WHERE hc.id_historia = ?";
$stmt_info = $conexion->prepare($sql_info);
$stmt_info->bind_param("i", $id_historia);
$stmt_info->execute();
$info = $stmt_info->get_result()->fetch_assoc();
$stmt_info->close();

if (!$info) {
    die('No se encontró información de la receta para esta consulta.');
}

$es_control = (isset($info['motivo_consulta']) && $info['motivo_consulta'] === 'NOTA DE CONTROL / EVOLUCION');

// Obtenemos la lista de medicamentos recetados para esta historia.
$sql_meds = "SELECT mr.nombre_medicamento, mr.horario_dosis, mr.cantidad 
             FROM medicamentos_recetados mr
             JOIN recetas_medicas rm ON mr.id_receta = rm.id_receta
             WHERE rm.id_historia = ?";
$stmt_meds = $conexion->prepare($sql_meds);
$stmt_meds->bind_param("i", $id_historia);
$stmt_meds->execute();
$medicamentos_result = $stmt_meds->get_result();
$stmt_meds->close();
$conexion->close();

// --- NUEVA FUNCIÓN PARA EDAD DETALLADA ---
function calcularEdadDetalladaPDF($fechaNacimiento) {
    if (empty($fechaNacimiento)) return 'N/A';
    $nac = new DateTime($fechaNacimiento);
    $ahora = new DateTime();
    $diff = $ahora->diff($nac);
    
    if ($diff->y > 0) {
        return $diff->y . utf8_decode(' años') . ($diff->m > 0 ? ' ' . $diff->m . 'm' : '');
    } else {
        return $diff->m . ' meses ' . $diff->d . 'd';
    }
}

class PDF extends FPDF {
    private $medicoInfo;
    private $esControl;
    function setMedicoInfo($info) { $this->medicoInfo = $info; }
    function setTipoConsulta($es_control) { $this->esControl = $es_control; }

    // Cabecera del documento
    function Header() {
        $this->SetTextColor(COLOR_DARK[0], COLOR_DARK[1], COLOR_DARK[2]);
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 7, utf8_decode(NOMBRE_CENTRO_MEDICO), 0, 1, 'C');
        $this->Ln(5);
        $this->SetFillColor(COLOR_PRIMARY[0], COLOR_PRIMARY[1], COLOR_PRIMARY[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 12);
        $titulo = $this->esControl ? 'RECETA DE CONTROL PEDIATRICO' : 'RECETARIO PEDIATRICO';
        $this->Cell(0, 8, utf8_decode($titulo), 0, 1, 'C', true);
        $this->Ln(5);
    }

    // Pie de página del documento
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 6, utf8_decode(DIRECCION_CENTRO_MEDICO . ' | ' . CONTACTO_CENTRO_MEDICO), 'T', 1, 'C');
    }
}

/**
 * 4. CREACIÓN Y CONFIGURACIÓN DEL DOCUMENTO PDF
 */
// --- CAMBIO: Formato Vertical (Portrait) y tamaño Carta (Letter) ---
$pdf = new PDF('P', 'mm', 'Letter');
// -----------------------------------------------------------------

$pdf->setMedicoInfo($info);
$pdf->setTipoConsulta($es_control);
$pdf->AddPage();
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 20);
$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(COLOR_DARK[0], COLOR_DARK[1], COLOR_DARK[2]);

// --- DATOS DEL PACIENTE (Ajustados para Vertical) ---
// Ancho total disponible = 215.9mm - 20mm (márgenes) = 195.9mm
$ancho_total = $pdf->GetPageWidth() - 20;

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(25, 6, 'Paciente:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell($ancho_total - 60, 6, utf8_decode(mb_convert_case($info['nombre'].' '.$info['apellido'], MB_CASE_TITLE, 'UTF-8')), 0, 0);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(15, 6, 'Fecha:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, date("d/m/Y", strtotime($info['fecha_emision'])), 0, 1);

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(25, 6, 'Documento:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell($ancho_total - 60, 6, $info['numero_documento'], 0, 0);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(15, 6, 'Edad:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, calcularEdadDetalladaPDF($info['fecha_nacimiento']), 0, 1);

// --- CAMBIO: Fila para Peso y Talla ---
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(25, 6, 'Peso:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell($ancho_total - 60, 6, (!empty($info['peso_kg']) ? $info['peso_kg'] . ' kg' : 'N/A'), 0, 0);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(15, 6, 'Talla:', 0, 0); // <-- NUEVO
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, (!empty($info['talla_cm']) ? $info['talla_cm'] . ' cm' : 'N/A'), 0, 1); // <-- NUEVO
$pdf->Ln(5); 

/**
 * 6. TABLA DE MEDICAMENTOS (Ajustada para Vertical)
 */
$pdf->SetFillColor(230,230,230); 
$pdf->SetFont('Arial', 'B', 10);
$ancho_med = $ancho_total * 0.35; // 35%
$ancho_dosis = $ancho_total * 0.50; // 50%
$ancho_cant = $ancho_total * 0.15; // 15%

$pdf->Cell($ancho_med, 7, 'Medicamento', 1, 0, 'C', true); 
$pdf->Cell($ancho_dosis, 7, utf8_decode('Dosis / Indicación'), 1, 0, 'C', true);
$pdf->Cell($ancho_cant, 7, 'Cantidad', 1, 1, 'C', true); 

$pdf->SetFont('Arial', '', 9); 
if ($medicamentos_result->num_rows > 0) {
    while($med = $medicamentos_result->fetch_assoc()) {
        $pdf->Cell($ancho_med, 6, utf8_decode($med['nombre_medicamento']), 1, 0);
        $pdf->Cell($ancho_dosis, 6, utf8_decode($med['horario_dosis']), 1, 0);
        $pdf->Cell($ancho_cant, 6, utf8_decode($med['cantidad']), 1, 1);
    }
} else {
    $pdf->Cell($ancho_total, 6, 'No se recetaron medicamentos.', 1, 1, 'C');
}
$pdf->Ln(5);

// --- FIRMA ---
// (Ajustado con tu espacio preferido de 15mm)
$pdf->Ln(15);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 10, '_________________________', 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(0, 5, utf8_decode('Dr. ' . $info['nombre_medico'] . ' ' . $info['apellido_medico']), 0, 1, 'C');
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(0, 4, utf8_decode($info['especialidad'] ?? ''), 0, 1, 'C');
$pdf->Cell(0, 4, utf8_decode('RM: ' . ($info['registro_medico'] ?? 'N/A')), 0, 1, 'C');


/**
 * 7. GENERACIÓN DEL ARCHIVO PDF
 */
$pdf->Output('I', 'Receta_'.$info['numero_documento'].'.pdf');
?>