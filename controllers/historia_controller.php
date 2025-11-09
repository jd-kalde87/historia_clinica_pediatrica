<?php
// CONTROLADOR PEDIÁTRICO V1.0
session_start();
require_once '../core/db_connection.php';
require_once '../core/funciones.php';

// 1. VERIFICACIÓN DE SEGURIDAD
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Medico') {
    $redirect_url = defined('BASE_URL') ? BASE_URL . 'views/buscar_paciente.php' : '../views/buscar_paciente.php';
    header('Location: ' . $redirect_url . '?status=error&msg=' . urlencode('Acceso no autorizado.'));
    exit();
}

// 2. CONEXIÓN Y TRANSACCIÓN
$conexion = conectarDB();
$conexion->autocommit(FALSE);

$numero_documento = $conexion->real_escape_string(trim($_POST['numero_documento']));
$id_cita_a_completar = (int)($_POST['id_cita_a_completar'] ?? 0);
// --- PEDIATRÍA: Leemos el tipo de formulario para saber si actualizar paciente ---
$form_type = $_POST['form_type'] ?? 'pediatrica_completa'; 

try {
    // --- 3. PROCESAR DATOS DEL PACIENTE (SOLO SI ES CONSULTA COMPLETA) ---
    if ($form_type === 'pediatrica_completa') {
        
        $nombre_paciente = mb_convert_case(trim($_POST['nombre']), MB_CASE_TITLE, 'UTF-8');
        $apellido_paciente = mb_convert_case(trim($_POST['apellido']), MB_CASE_TITLE, 'UTF-8');
        
        // --- PEDIATRÍA: Nuevos campos exclusivos ---
        $tipo_nacimiento = $_POST['tipo_nacimiento'] ?? 'DESCONOCIDO';
        $nombre_padre_madre = $_POST['nombre_padre_madre'] ?? NULL;
        // -------------------------------------------

        // Verificar si existe
        $stmt_check = $conexion->prepare("SELECT numero_documento FROM pacientes WHERE numero_documento = ?");
        $stmt_check->bind_param("s", $numero_documento);
        $stmt_check->execute();
        $existe = $stmt_check->get_result()->num_rows > 0;
        $stmt_check->close();

        if ($existe) {
            // ACTUALIZAR PACIENTE (Incluyendo nuevos campos pediátricos)
            $sql_p = "UPDATE pacientes SET tipo_documento=?, nombre=?, apellido=?, fecha_nacimiento=?, sexo=?, direccion=?, telefono_whatsapp=?, tipo_nacimiento=?, nombre_padre_madre=? WHERE numero_documento=?";
            $stmt_p = $conexion->prepare($sql_p);
            // "ssssssssss" = 10 strings
            $stmt_p->bind_param("ssssssssss", 
                $_POST['tipo_documento'], $nombre_paciente, $apellido_paciente, $_POST['fecha_nacimiento'], 
                $_POST['sexo'], $_POST['direccion'], $_POST['telefono_whatsapp'],
                $tipo_nacimiento, $nombre_padre_madre, $numero_documento
            );
        } else {
            // INSERTAR PACIENTE
            $sql_p = "INSERT INTO pacientes (numero_documento, tipo_documento, nombre, apellido, fecha_nacimiento, sexo, direccion, telefono_whatsapp, tipo_nacimiento, nombre_padre_madre) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_p = $conexion->prepare($sql_p);
            $stmt_p->bind_param("ssssssssss", 
                $numero_documento, $_POST['tipo_documento'], $nombre_paciente, $apellido_paciente, 
                $_POST['fecha_nacimiento'], $_POST['sexo'], $_POST['direccion'], $_POST['telefono_whatsapp'],
                $tipo_nacimiento, $nombre_padre_madre
            );
        }
        if (!$stmt_p->execute()) { throw new Exception("Error al guardar paciente: " . $stmt_p->error); }
        $stmt_p->close();
    }

    // --- 4. PREPARAR DATOS DE LA HISTORIA CLÍNICA ---
    
    // A. Generar Código
    $res_id = $conexion->query("SELECT MAX(id_historia) as last_id FROM historias_clinicas");
    $nuevo_id = ($res_id->fetch_assoc()['last_id'] ?? 0) + 1;
    $codigo_historia = 'HCP-' . str_pad($nuevo_id, 5, '0', STR_PAD_LEFT); // HCP = Historia Clínica Pediátrica

    // --- PEDIATRÍA: Procesar Examen Físico Estructurado (JSON) ---
    $examen_json = NULL;
    if (isset($_POST['examen_estado']) && is_array($_POST['examen_estado'])) {
        $examen_estructurado = [];
        foreach ($_POST['examen_estado'] as $sistema => $estado) {
            // Guardamos: Sistema, Estado y Hallazgo (si existe)
            $examen_estructurado[] = [
                'sistema' => $sistema,
                'estado' => $estado,
                'hallazgo' => $_POST['examen_hallazgo'][$sistema] ?? ''
            ];
        }
        // Convertimos el array a JSON para guardarlo en un solo campo de texto
        $examen_json = json_encode($examen_estructurado, JSON_UNESCAPED_UNICODE);
    }

    // C. Recoger variables (asignando NULL si están vacías)
    $peso = !empty($_POST['peso_kg']) ? (float)$_POST['peso_kg'] : NULL;
    $talla = !empty($_POST['talla_cm']) ? (float)$_POST['talla_cm'] : NULL;
    // --- PEDIATRÍA: Perímetro Cefálico ---
    $pc = !empty($_POST['perimetro_cefalico_cm']) ? (float)$_POST['perimetro_cefalico_cm'] : NULL;
    
    // Recalcular IMC en el servidor por seguridad
    $imc = NULL;
    if ($peso && $talla && $talla > 0) {
        $talla_m = $talla / 100;
        $imc = round($peso / ($talla_m * $talla_m), 2);
    } elseif (!empty($_POST['imc'])) {
        $imc = (float)$_POST['imc'];
    }

    $fc = !empty($_POST['frecuencia_cardiaca']) ? (int)$_POST['frecuencia_cardiaca'] : NULL;
    $fr = !empty($_POST['frecuencia_respiratoria']) ? (int)$_POST['frecuencia_respiratoria'] : NULL;
    $temp = !empty($_POST['temperatura_c']) ? (float)$_POST['temperatura_c'] : NULL;

    // --- 5. INSERTAR EN HISTORIAS_CLINICAS (Estructura Pediátrica) ---
    // Esta consulta coincide con la base de datos 'cliniax_pediatria_db'
    $sql_hc = "INSERT INTO historias_clinicas (
        codigo_historia, paciente_documento, id_medico, fecha_consulta,
        nombre_acompanante, motivo_consulta, enfermedad_actual, 
        antecedentes_personales, antecedentes_familiares,
        examen_fisico, examen_fisico_json, hallazgos_examen_fisico,
        diagnostico_principal, solicitud_examenes, tratamiento,
        peso_kg, talla_cm, perimetro_cefalico_cm, imc,
        percentil_peso, percentil_talla, percentil_imc, percentil_cefalico,
        frecuencia_cardiaca, frecuencia_respiratoria, temperatura_c
    ) VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt_hc = $conexion->prepare($sql_hc);
    $id_medico = $_SESSION['id_usuario'];

    // "ssissssssssssssddddssssiid" = 26 variables
    $stmt_hc->bind_param("ssisssssssssssddddssssiid",
        $codigo_historia, $numero_documento, $id_medico,
        $_POST['nombre_acompanante'], $_POST['motivo_consulta'], $_POST['enfermedad_actual'],
        $_POST['antecedentes_personales'], $_POST['antecedentes_familiares'],
        $_POST['examen_fisico'], $examen_json, $_POST['hallazgos_examen_fisico'],
        $_POST['diagnostico_principal'], $_POST['solicitud_examenes'], $_POST['tratamiento'],
        $peso, $talla, $pc, $imc,
        $_POST['percentil_peso'], $_POST['percentil_talla'], $_POST['percentil_imc'], $_POST['percentil_cefalico'],
        $fc, $fr, $temp
    );

    if (!$stmt_hc->execute()) { throw new Exception("Error al guardar historia: " . $stmt_hc->error); }
    $id_historia = $conexion->insert_id;
    $stmt_hc->close();

    // --- 6. PROCESAR RECETA MÉDICA ---
    if (!empty($_POST['medicamento_nombre']) && is_array($_POST['medicamento_nombre'])) {
        // Verificar si al menos el primer medicamento tiene nombre
        if (!empty(trim($_POST['medicamento_nombre'][0]))) {
             $conexion->query("INSERT INTO recetas_medicas (id_historia, fecha_emision) VALUES ($id_historia, CURDATE())");
             $id_receta = $conexion->insert_id;
             $stmt_med = $conexion->prepare("INSERT INTO medicamentos_recetados (id_receta, nombre_medicamento, horario_dosis, cantidad) VALUES (?, ?, ?, ?)");
             
             foreach ($_POST['medicamento_nombre'] as $k => $nom) {
                 if (!empty(trim($nom))) {
                     $stmt_med->bind_param("isss", $id_receta, $nom, $_POST['medicamento_dosis'][$k], $_POST['medicamento_cantidad'][$k]);
                     $stmt_med->execute();
                 }
             }
             $stmt_med->close();
        }
    }

    // 7. COMPLETAR CITA
    if ($id_cita_a_completar > 0) {
        $conexion->query("UPDATE citas SET estado_cita='Completada' WHERE id_cita=$id_cita_a_completar");
    }

    $conexion->commit();
    header('Location: ../views/dashboard.php?status=success&msg=' . urlencode('Consulta Pediátrica guardada. Código: ' . $codigo_historia));

} catch (Exception $e) {
    $conexion->rollback();
    // Redirección inteligente en caso de error
    $pag = ($form_type === 'control') ? 'nuevo_control.php' : 'nueva_historia.php';
    header('Location: ../views/' . $pag . '?documento=' . $numero_documento . '&status=error&msg=' . urlencode($e->getMessage()));
} finally {
    if (isset($conexion)) $conexion->close();
}
?>