<?php
session_start();
require_once __DIR__ . '/../core/fpdf/fpdf.php';
require_once __DIR__ . '/../core/db_connection.php';
require_once __DIR__ . '/../core/config.php';

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) { die('ID no válido.'); }
$id_remision = $_GET['id'];

$conexion = conectarDB();

// Obtenemos los datos de la remisión uniendo con la tabla de usuarios (médicos) para la firma
$sql = "SELECT r.*, m.nombre_medico, m.apellido_medico, m.especialidad, m.registro_medico, m.cedula_medico
        FROM remisiones r
        JOIN usuarios m ON r.id_medico = m.id_medico
        WHERE r.id_remision = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_remision);
$stmt->execute();
$datos = $stmt->get_result()->fetch_assoc();
$stmt->close(); 
$conexion->close();

if (!$datos) die('Documento no encontrado.');

// --- CLASE PDF IDÉNTICA A LA DE HISTORIA CLÍNICA ---
class PDF extends FPDF {
    private $tituloReporte;
    function setTitulo($t) { $this->tituloReporte = $t; }

    function Header() {
        // Logo y Nombre del Centro (Definidos en config.php)
        $this->SetTextColor(COLOR_DARK[0], COLOR_DARK[1], COLOR_DARK[2]);
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 7, utf8_decode(NOMBRE_CENTRO_MEDICO), 0, 1, 'C');
        $this->Ln(5);
        
        // Título del Reporte con fondo de color primario
        $this->SetFillColor(COLOR_PRIMARY[0], COLOR_PRIMARY[1], COLOR_PRIMARY[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, utf8_decode($this->tituloReporte), 0, 1, 'C', true);
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15); 
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, utf8_decode(DIRECCION_CENTRO_MEDICO . ' | ' . CONTACTO_CENTRO_MEDICO), 'T', 1, 'C');
        $this->Cell(0, 5, utf8_decode('Página '.$this->PageNo()), 0, 1, 'C');
    }
}

$pdf = new PDF('P', 'mm', 'Letter');
$pdf->setTitulo('REMISION / CONCEPTO MEDICO');
$pdf->AddPage();
$pdf->SetTextColor(COLOR_DARK[0], COLOR_DARK[1], COLOR_DARK[2]);

// --- 1. DATOS DEL PACIENTE (FORMATO LIBRE) ---
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(40, 6, 'Fecha:', 0, 0);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 6, date("d/m/Y h:i A", strtotime($datos['fecha_creacion'])), 0, 1);

$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(40, 6, 'Paciente:', 0, 0);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 6, utf8_decode($datos['nombre_paciente']), 0, 1);

if(!empty($datos['documento_paciente'])){
    $pdf->Ln(2);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(40, 6, 'Documento:', 0, 0);
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 6, utf8_decode($datos['documento_paciente']), 0, 1);
}

$pdf->Ln(10);
$pdf->Line($pdf->GetX(), $pdf->GetY(), 200, $pdf->GetY()); // Línea separadora
$pdf->Ln(10);

// --- 2. CONTENIDO DEL CONCEPTO ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 7, utf8_decode('DETALLE DEL CONCEPTO / REMISIÓN:'), 0, 1, 'L');
$pdf->Ln(4);

$pdf->SetFont('Arial', '', 11);
// MultiCell para que el texto largo haga saltos de línea automáticos
$pdf->MultiCell(0, 7, utf8_decode($datos['contenido']), 0, 'J');

// --- 3. FIRMA DEL MÉDICO ---
$pdf->Ln(30); // Espacio para firmar

// Verificamos si hay espacio en la página, si no, nueva página
if ($pdf->GetY() > 220) $pdf->AddPage();

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 5, '_________________________', 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 5, utf8_decode('Dr(a). ' . mb_convert_case($datos['nombre_medico'].' '.$datos['apellido_medico'], MB_CASE_TITLE, 'UTF-8')), 0, 1, 'C');
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 4, utf8_decode($datos['especialidad']), 0, 1, 'C');
$pdf->Cell(0, 4, utf8_decode('RM: ' . $datos['registro_medico']), 0, 1, 'C');
// $pdf->Cell(0, 4, utf8_decode('CC: ' . $datos['cedula_medico']), 0, 1, 'C'); // Opcional

$pdf->Output('I', 'Remision_'.$id_remision.'.pdf');
?>