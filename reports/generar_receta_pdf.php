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

$medicamentos = [];
while ($med = $medicamentos_result->fetch_assoc()) {
    $medicamentos[] = $med;
}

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

    function Header() {
        $this->SetTextColor(COLOR_DARK[0], COLOR_DARK[1], COLOR_DARK[2]);
        // --- AJUSTE PROFESIONAL: Fuente más pequeña ---
        $this->SetFont('Arial', 'B', 12); // Antes 14
        $this->Cell(0, 6, utf8_decode(NOMBRE_CENTRO_MEDICO), 0, 1, 'C'); // Antes 7
        
        // --- AJUSTE PROFESIONAL: Menos espacio entre título y subtítulo ---
        $this->Ln(2); // Antes 5
        
        $this->SetFillColor(COLOR_PRIMARY[0], COLOR_PRIMARY[1], COLOR_PRIMARY[2]);
        $this->SetTextColor(255, 255, 255);
        // --- AJUSTE PROFESIONAL: Fuente más pequeña ---
        $this->SetFont('Arial', 'B', 11); // Antes 12
        $titulo = $this->esControl ? 'RECETA DE CONTROL PEDIATRICO' : 'RECETARIO PEDIATRICO';
        $this->Cell(0, 7, utf8_decode($titulo), 0, 1, 'C', true); // Antes 8
        
        // --- AJUSTE PROFESIONAL: Menos espacio entre subtítulo y datos del paciente ---
        $this->Ln(3); // Antes 5
    }

    function Footer() {
        $this->SetY(-12); // --- AJUSTE PROFESIONAL: Subir un poco el footer
        $this->SetFont('Arial', 'I', 7); // Antes 8
        $this->Cell(0, 5, utf8_decode(DIRECCION_CENTRO_MEDICO . ' | ' . CONTACTO_CENTRO_MEDICO), 'T', 1, 'C'); // Antes 6
    }
}

/**
 * 4. CREACIÓN Y CONFIGURACIÓN DEL DOCUMENTO PDF
 */
// --- Usamos el tamaño personalizado Horizontal [Ancho, Alto] en mm ---
$pdf = new PDF('L', 'mm', [215, 140]);

$pdf->setMedicoInfo($info);
$pdf->setTipoConsulta($es_control);
$pdf->AddPage();
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 15); // --- AJUSTE PROFESIONAL: Margen inferior más pequeño
$pdf->SetTextColor(COLOR_DARK[0], COLOR_DARK[1], COLOR_DARK[2]);

// --- DATOS DEL PACIENTE ---
$ancho_total = $pdf->GetPageWidth() - 20;

// --- AJUSTE PROFESIONAL: Fuente más pequeña y altura de celda reducida ---
$pdf->SetFont('Arial', 'B', 9); // Antes 10
$pdf->Cell(22, 5, 'Paciente:', 0, 0); // Antes 25 y 6
$pdf->SetFont('Arial', '', 9); // Antes 10
$pdf->Cell($ancho_total - 57, 5, utf8_decode(mb_convert_case($info['nombre'].' '.$info['apellido'], MB_CASE_TITLE, 'UTF-8')), 0, 0); // Antes -60 y 6
$pdf->SetFont('Arial', 'B', 9); // Antes 10
$pdf->Cell(13, 5, 'Fecha:', 0, 0); // Antes 15 y 6
$pdf->SetFont('Arial', '', 9); // Antes 10
$pdf->Cell(0, 5, date("d/m/Y", strtotime($info['fecha_emision'])), 0, 1); // Antes 6

$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(22, 5, 'Documento:', 0, 0);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($ancho_total - 57, 5, $info['numero_documento'], 0, 0);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(13, 5, 'Edad:', 0, 0);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 5, calcularEdadDetalladaPDF($info['fecha_nacimiento']), 0, 1);

$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(22, 5, 'Peso:', 0, 0);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($ancho_total - 57, 5, (!empty($info['peso_kg']) ? $info['peso_kg'] . ' kg' : 'N/A'), 0, 0);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(13, 5, 'Talla:', 0, 0); 
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 5, (!empty($info['talla_cm']) ? $info['talla_cm'] . ' cm' : 'N/A'), 0, 1); 

// --- AJUSTE PROFESIONAL: Menos espacio entre datos y tabla ---
$pdf->Ln(3); // Antes 5

/**
 * 6. TABLA DE MEDICAMENTOS (CON LÓGICA DE FILA FLEXIBLE)
 */
 
$pdf->SetFillColor(230,230,230); 
// --- AJUSTE PROFESIONAL: Fuente más pequeña y altura de celda reducida ---
$pdf->SetFont('Arial', 'B', 9); // Antes 10
$ancho_med = $ancho_total * 0.35;
$ancho_dosis = $ancho_total * 0.50;
$ancho_cant = $ancho_total * 0.15;
$widths = [$ancho_med, $ancho_dosis, $ancho_cant];

$pdf->Cell($ancho_med, 6, 'Medicamento', 1, 0, 'C', true); // Antes 7
$pdf->Cell($ancho_dosis, 6, utf8_decode('Dosis / Indicación'), 1, 0, 'C', true); // Antes 7
$pdf->Cell($ancho_cant, 6, 'Cantidad', 1, 1, 'C', true); // Antes 7

// --- Lógica de MultiCell para filas ---
// --- AJUSTE PROFESIONAL: Fuente más pequeña y altura de línea reducida ---
$pdf->SetFont('Arial', '', 8); // Antes 9
$lineHeight = 5; // Antes 6
$table_x = 10;
$current_y = $pdf->GetY();
$final_y = $current_y;

if (count($medicamentos) > 0) {
    
    foreach($medicamentos as $med) {
        
        $txt1 = utf8_decode($med['nombre_medicamento']);
        $txt2 = utf8_decode($med['horario_dosis']);
        $txt3 = utf8_decode($med['cantidad']);

        $pdf->SetXY($table_x, $current_y);
        $pdf->MultiCell($widths[0], $lineHeight, $txt1, 0, 'J');
        $y_final_celda1 = $pdf->GetY();
        
        $pdf->SetXY($table_x + $widths[0], $current_y);
        $pdf->MultiCell($widths[1], $lineHeight, $txt2, 0, 'J');
        $y_final_celda2 = $pdf->GetY();
        
        $pdf->SetXY($table_x + $widths[0] + $widths[1], $current_y);
        $pdf->MultiCell($widths[2], $lineHeight, $txt3, 0, 'C');
        $y_final_celda3 = $pdf->GetY();
        
        $y_siguiente_fila = max($y_final_celda1, $y_final_celda2, $y_final_celda3);
        $rowHeight = $y_siguiente_fila - $current_y;

        $pdf->Rect($table_x, $current_y, $widths[0], $rowHeight);
        $pdf->Rect($table_x + $widths[0], $current_y, $widths[1], $rowHeight);
        $pdf->Rect($table_x + $widths[0] + $widths[1], $current_y, $widths[2], $rowHeight);
        
        $pdf->SetY($y_siguiente_fila);
        $current_y = $y_siguiente_fila;
    }
    
    $final_y = $current_y;

} else {
    $pdf->Cell($ancho_total, 6, 'No se recetaron medicamentos.', 1, 1, 'C');
    $final_y = $pdf->GetY();
}

// --- AJUSTE PROFESIONAL: Menos espacio entre tabla y firma ---
$pdf->SetY($final_y + 7); // Antes 15

// --- AJUSTE PROFESIONAL: Firma más compacta ---
$pdf->SetFont('Arial', '', 9); // Antes 10
$pdf->Cell(0, 8, '_________________________', 0, 1, 'C'); // Antes 10
$pdf->SetFont('Arial', 'B', 8); // Antes 9
$pdf->Cell(0, 4, utf8_decode('Dr. ' . $info['nombre_medico'] . ' ' . $info['apellido_medico']), 0, 1, 'C'); // Antes 5
$pdf->SetFont('Arial', '', 7); // Antes 8
$pdf->Cell(0, 4, utf8_decode($info['especialidad'] ?? ''), 0, 1, 'C'); // Se mantiene
$pdf->Cell(0, 4, utf8_decode('RM: ' . ($info['registro_medico'] ?? 'N/A')), 0, 1, 'C'); // Se mantiene

/**
 * 7. GENERACIÓN DEL ARCHIVO PDF
 */
$pdf->Output('I', 'Receta_'.$info['numero_documento'].'.pdf');
?>