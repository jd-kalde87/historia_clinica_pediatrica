<?php
session_start();
require_once __DIR__ . '/../core/fpdf/fpdf.php';
require_once __DIR__ . '/../core/db_connection.php';
require_once __DIR__ . '/../core/config.php';
// --- CAMBIO: Asegurarnos de incluir el archivo con la nueva función ---
require_once __DIR__ . '/../core/funciones.php'; 

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) { die('ID no válido.'); }
$id_historia = $_GET['id'];

$conexion = conectarDB();
$sql = "SELECT hc.*, p.*, m.nombre_medico, m.apellido_medico, m.especialidad, m.registro_medico, m.cedula_medico
        FROM historias_clinicas hc
        JOIN pacientes p ON hc.paciente_documento = p.numero_documento
        JOIN usuarios m ON hc.id_medico = m.id_medico
        WHERE hc.id_historia = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_historia);
$stmt->execute();
$consulta = $stmt->get_result()->fetch_assoc();
$stmt->close(); $conexion->close();

if (!$consulta) die('Consulta no encontrada.');

$es_control = (isset($consulta['motivo_consulta']) && $consulta['motivo_consulta'] === 'NOTA DE CONTROL / EVOLUCION');
$es_pediatrica = !empty($consulta['perimetro_cefalico_cm']);

class PDF extends FPDF {
    private $medicoInfo;
    private $tituloReporte;
    function setMedicoInfo($info) { $this->medicoInfo = $info; }
    function setTitulo($t) { $this->tituloReporte = $t; }

    function Header() {
        $this->SetTextColor(COLOR_DARK[0], COLOR_DARK[1], COLOR_DARK[2]);
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 7, utf8_decode(NOMBRE_CENTRO_MEDICO), 0, 1, 'C');
        $this->Ln(5);
        $this->SetFillColor(COLOR_PRIMARY[0], COLOR_PRIMARY[1], COLOR_PRIMARY[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, utf8_decode($this->tituloReporte), 0, 1, 'C', true);
        $this->Ln(5);
    }
    function Footer() {
        $this->SetY(-15); $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 5, utf8_decode(DIRECCION_CENTRO_MEDICO . ' | ' . CONTACTO_CENTRO_MEDICO), 'T', 1, 'C');
    }
    function Seccion($titulo, $contenido) {
        if (empty($contenido)) return;
        $this->SetTextColor(COLOR_DARK[0], COLOR_DARK[1], COLOR_DARK[2]);
        $this->SetFont('Arial', 'B', 11);
        $this->SetFillColor(240,240,240);
        $this->Cell(0, 7, utf8_decode($titulo), 'TLR', 1, 'L', true);
        $this->SetFont('Arial', '', 10);
        $this->MultiCell(0, 6, utf8_decode($contenido), 'LRB');
        $this->Ln(3);
    }
}

$pdf = new PDF('P', 'mm', 'Letter');
$pdf->setMedicoInfo($consulta);
$titulo = $es_control ? 'NOTA DE CONTROL PEDIATRICO' : 'HISTORIA CLINICA PEDIATRICA';
$pdf->setTitulo($titulo);
$pdf->AddPage();
$pdf->SetTextColor(COLOR_DARK[0], COLOR_DARK[1], COLOR_DARK[2]);

// --- 1. DATOS DEL PACIENTE ---
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(35, 6, 'Paciente:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(110, 6, utf8_decode(mb_convert_case($consulta['nombre'].' '.$consulta['apellido'], MB_CASE_TITLE, 'UTF-8')), 0, 0);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(15, 6, 'Fecha:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, date("d/m/Y", strtotime($consulta['fecha_consulta'])), 0, 1);

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(35, 6, 'Documento:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(110, 6, utf8_decode($consulta['tipo_documento'].' '.$consulta['numero_documento']), 0, 0);

$nac = new DateTime($consulta['fecha_nacimiento']);
$hoy = new DateTime($consulta['fecha_consulta']);
$diff = $hoy->diff($nac);
$edadStr = ($diff->y > 0) ? $diff->y . utf8_decode(' años') . ($diff->m > 0 ? ' ' . $diff->m . 'm' : '') : $diff->m . ' meses ' . $diff->d . 'd';

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(15, 6, 'Edad:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, $edadStr, 0, 1);

if (!empty($consulta['nombre_padre_madre'])) {
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(35, 6, 'Responsable:', 0, 0);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 6, utf8_decode($consulta['nombre_padre_madre']), 0, 1);
}
$pdf->Ln(5);

// --- 2. CONTENIDO ---
if ($es_control) {
    $pdf->Seccion('Evolucion / Nota de Control:', $consulta['enfermedad_actual']);
} else {
    $pdf->Seccion('Motivo de Consulta:', $consulta['motivo_consulta']);
    $pdf->Seccion('Enfermedad Actual:', $consulta['enfermedad_actual']);
    
    $antecedentes_txt = "Personales: " . ($consulta['antecedentes_personales'] ?? 'Niega') . "\n" .
                        "Familiares: " . ($consulta['antecedentes_familiares'] ?? 'Niega');
    if (!empty($consulta['tipo_nacimiento']) && $consulta['tipo_nacimiento'] !== 'DESCONOCIDO') {
        $antecedentes_txt .= "\nTipo Nacimiento: " . ucfirst(strtolower($consulta['tipo_nacimiento']));
    }
    $pdf->Seccion('Antecedentes:', $antecedentes_txt);

    // --- 3. SIGNOS VITALES PEDIÁTRICOS ---
    if ($es_pediatrica) {
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell(0, 7, utf8_decode('Antropometría y Signos Vitales'), 1, 1, 'L', true);
        
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(45, 6, utf8_decode('Peso: ' . ($consulta['peso_kg']??'-').' kg'), 'L', 0);
        $pdf->Cell(45, 6, utf8_decode('Talla: ' . ($consulta['talla_cm']??'-').' cm'), 0, 0);
        $pdf->Cell(50, 6, utf8_decode('P. Cefálico: ' . ($consulta['perimetro_cefalico_cm']??'-').' cm'), 0, 0);
        $pdf->Cell(0, 6, utf8_decode('IMC: ' . ($consulta['imc']??'-')), 'R', 1);
        
        $pdf->SetFont('Arial', 'I', 9);
        $pdf->Cell(45, 6, utf8_decode('(' . ($consulta['percentil_peso']??'').')'), 'L', 0);
        $pdf->Cell(45, 6, utf8_decode('(' . ($consulta['percentil_talla']??'').')'), 0, 0);
        $pdf->Cell(50, 6, utf8_decode('(' . ($consulta['percentil_cefalico']??'').')'), 0, 0);
        $pdf->Cell(0, 6, utf8_decode('(' . ($consulta['percentil_imc']??'').')'), 'R', 1);

        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(65, 6, utf8_decode('FC: ' . ($consulta['frecuencia_cardiaca']??'-').' /min'), 'LB', 0);
        $pdf->Cell(65, 6, utf8_decode('FR: ' . ($consulta['frecuencia_respiratoria']??'-').' /min'), 'B', 0);
        $pdf->Cell(0, 6, utf8_decode('Temp: ' . ($consulta['temperatura_c']??'-').' °C'), 'RB', 1);
        $pdf->Ln(3);
    }

    // --- 4. EXAMEN FÍSICO ESTRUCTURADO ---
    $examen_json = json_decode($consulta['examen_fisico_json'] ?? '[]', true);
    if (!empty($examen_json) && is_array($examen_json)) {
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell(0, 7, utf8_decode('Examen Físico por Sistemas'), 1, 1, 'L', true);
        
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(60, 6, 'Sistema', 1, 0);
        $pdf->Cell(30, 6, 'Estado', 1, 0, 'C');
        $pdf->Cell(0, 6, 'Hallazgos', 1, 1);
        
        $pdf->SetFont('Arial', '', 9);
        foreach ($examen_json as $item) {
            if (($item['estado'] ?? '') === 'Anormal' || !empty($item['hallazgo'])) {
                // --- CAMBIO: Usar la función de traducción ---
                $pdf->Cell(60, 6, utf8_decode(traducirCodigoSistema($item['sistema'])), 1, 0);
                // -------------------------------------------
                $pdf->SetFont('Arial', 'B', 9);
                $pdf->Cell(30, 6, utf8_decode($item['estado']), 1, 0, 'C');
                $pdf->SetFont('Arial', '', 9);
                $pdf->MultiCell(0, 6, utf8_decode($item['hallazgo']), 1);
            }
        }
        $pdf->Ln(2);
    }
    if (!empty($consulta['examen_fisico'])) {
         $pdf->Seccion('Observaciones Generales Examen Fisico:', $consulta['examen_fisico']);
    }
}

// --- 5. DIAGNÓSTICO Y PLAN ---
$pdf->Seccion('Diagnostico Principal:', $consulta['diagnostico_principal']);
$pdf->Seccion('Conducta y Tratamiento:', $consulta['tratamiento']);
$pdf->Seccion('Ordenes Medicas / Vacunacion:', $consulta['solicitud_examenes']);

// --- 6. FIRMA ---
$pdf->Ln(12); // Espacio ajustado
if ($pdf->GetY() > 240) $pdf->AddPage();
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 5, '_________________________', 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 5, utf8_decode('Dr(a). ' . mb_convert_case($consulta['nombre_medico'].' '.$consulta['apellido_medico'], MB_CASE_TITLE, 'UTF-8')), 0, 1, 'C');
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 4, utf8_decode($consulta['especialidad']), 0, 1, 'C');
$pdf->Cell(0, 4, utf8_decode('RM: ' . $consulta['registro_medico']), 0, 1, 'C');

$pdf->Output('I', 'Consulta_'.$consulta['codigo_historia'].'.pdf');
?>