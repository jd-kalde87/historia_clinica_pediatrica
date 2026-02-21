<?php
// CONTROLADOR PEDIÁTRICO V2.0 (SOPORTE COMPLETO CRUD)
session_start();
require_once '../core/db_connection.php';
require_once '../core/funciones.php';

header('Content-Type: application/json'); // Respuesta siempre en JSON para AJAX

// 1. BLOQUE AJAX: ELIMINAR HISTORIA CLÍNICA
if (isset($_POST['accion']) && $_POST['accion'] === 'eliminar_historia') {
    
    if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Medico') {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        exit();
    }

    $conexion = conectarDB();
    $id_borrar = (int)$_POST['id_historia'];
    
    try {
        $conexion->begin_transaction();

        // A. Borrar medicamentos asociados
        $sql_meds = "DELETE mr FROM medicamentos_recetados mr 
                     JOIN recetas_medicas rm ON mr.id_receta = rm.id_receta 
                     WHERE rm.id_historia = ?";
        $stmt = $conexion->prepare($sql_meds);
        $stmt->bind_param("i", $id_borrar);
        $stmt->execute();
        $stmt->close();

        // B. Borrar recetas
        $sql_recetas = "DELETE FROM recetas_medicas WHERE id_historia = ?";
        $stmt = $conexion->prepare($sql_recetas);
        $stmt->bind_param("i", $id_borrar);
        $stmt->execute();
        $stmt->close();

        // C. Borrar archivos adjuntos (registro BD)
        $sql_archivos = "DELETE FROM archivos_adjuntos WHERE id_historia = ?";
        $stmt = $conexion->prepare($sql_archivos);
        $stmt->bind_param("i", $id_borrar);
        $stmt->execute();
        $stmt->close();

        // D. Borrar la historia clínica
        $sql_historia = "DELETE FROM historias_clinicas WHERE id_historia = ?";
        $stmt = $conexion->prepare($sql_historia);
        $stmt->bind_param("i", $id_borrar);
        $stmt->execute();
        $stmt->close();

        $conexion->commit();
        echo json_encode(['success' => true]);

    } catch (Exception $e) {
        $conexion->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    $conexion->close();
    exit();
}

// -----------------------------------------------------------------------
// 2. BLOQUE POST: GUARDAR O EDITAR HISTORIA
// -----------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Medico') {
    echo json_encode(['status' => 'error', 'message' => 'Acceso no autorizado.']);
    exit();
}

$conexion = conectarDB();
$conexion->autocommit(FALSE);

$numero_documento = $conexion->real_escape_string(trim($_POST['numero_documento']));
$id_cita_a_completar = (int)($_POST['id_cita_a_completar'] ?? 0);
$form_type = $_POST['form_type'] ?? 'pediatrica_completa'; 
$id_historia_editar = isset($_POST['id_historia_editar']) ? (int)$_POST['id_historia_editar'] : 0;

try {
    // --- 3. ACTUALIZAR PACIENTE (Solo si es Historia Completa y NO es solo un control rápido) ---
    if ($form_type === 'pediatrica_completa') {
        
        $nombre_paciente = mb_convert_case(trim($_POST['nombre']), MB_CASE_TITLE, 'UTF-8');
        $apellido_paciente = mb_convert_case(trim($_POST['apellido']), MB_CASE_TITLE, 'UTF-8');
        $tipo_nacimiento = $_POST['tipo_nacimiento'] ?? 'DESCONOCIDO';
        $nombre_padre_madre = $_POST['nombre_padre_madre'] ?? NULL;

        // Verificar existencia
        $check = $conexion->query("SELECT numero_documento FROM pacientes WHERE numero_documento = '$numero_documento'");
        
        if ($check->num_rows > 0) {
            $sql_p = "UPDATE pacientes SET tipo_documento=?, nombre=?, apellido=?, fecha_nacimiento=?, sexo=?, direccion=?, telefono_whatsapp=?, tipo_nacimiento=?, nombre_padre_madre=? WHERE numero_documento=?";
            $stmt_p = $conexion->prepare($sql_p);
            $stmt_p->bind_param("ssssssssss", $_POST['tipo_documento'], $nombre_paciente, $apellido_paciente, $_POST['fecha_nacimiento'], $_POST['sexo'], $_POST['direccion'], $_POST['telefono_whatsapp'], $tipo_nacimiento, $nombre_padre_madre, $numero_documento);
        } else {
            $sql_p = "INSERT INTO pacientes (numero_documento, tipo_documento, nombre, apellido, fecha_nacimiento, sexo, direccion, telefono_whatsapp, tipo_nacimiento, nombre_padre_madre) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_p = $conexion->prepare($sql_p);
            $stmt_p->bind_param("ssssssssss", $numero_documento, $_POST['tipo_documento'], $nombre_paciente, $apellido_paciente, $_POST['fecha_nacimiento'], $_POST['sexo'], $_POST['direccion'], $_POST['telefono_whatsapp'], $tipo_nacimiento, $nombre_padre_madre);
        }
        if (!$stmt_p->execute()) throw new Exception("Error paciente: " . $stmt_p->error);
        $stmt_p->close();
    }

    // --- 4. PREPARACIÓN DE DATOS CLÍNICOS ---

    // Examen Físico JSON
    $examen_json = NULL;
    if (isset($_POST['examen_estado']) && is_array($_POST['examen_estado'])) {
        $examen_estructurado = [];
        foreach ($_POST['examen_estado'] as $sistema => $estado) {
            $examen_estructurado[] = [
                'sistema' => $sistema,
                'estado' => $estado,
                'hallazgo' => $_POST['examen_hallazgo'][$sistema] ?? ''
            ];
        }
        $examen_json = json_encode($examen_estructurado, JSON_UNESCAPED_UNICODE);
    }

    // Variables numéricas
    $peso = !empty($_POST['peso_kg']) ? (float)$_POST['peso_kg'] : NULL;
    $talla = !empty($_POST['talla_cm']) ? (float)$_POST['talla_cm'] : NULL;
    $pc = !empty($_POST['perimetro_cefalico_cm']) ? (float)$_POST['perimetro_cefalico_cm'] : NULL;
    $fc = !empty($_POST['frecuencia_cardiaca']) ? (int)$_POST['frecuencia_cardiaca'] : NULL;
    $fr = !empty($_POST['frecuencia_respiratoria']) ? (int)$_POST['frecuencia_respiratoria'] : NULL;
    $temp = !empty($_POST['temperatura_c']) ? (float)$_POST['temperatura_c'] : NULL;
    
    // IMC
    $imc = NULL;
    if ($peso && $talla && $talla > 0) {
        $talla_m = $talla / 100;
        $imc = round($peso / ($talla_m * $talla_m), 2);
    } elseif (!empty($_POST['imc'])) {
        $imc = (float)$_POST['imc'];
    }

    $id_medico = $_SESSION['id_usuario'];
    $id_historia_final = 0;
    $msg_final = "";

    // --- 5. LÓGICA INSERT vs UPDATE ---
    
    if ($id_historia_editar > 0) {
        // === MODO EDICIÓN ===
        $sql_historia = "UPDATE historias_clinicas SET 
            nombre_acompanante=?, motivo_consulta=?, enfermedad_actual=?, 
            antecedentes_personales=?, antecedentes_familiares=?,
            examen_fisico=?, examen_fisico_json=?, hallazgos_examen_fisico=?,
            diagnostico_principal=?, solicitud_examenes=?, tratamiento=?,
            peso_kg=?, talla_cm=?, perimetro_cefalico_cm=?, imc=?,
            percentil_peso=?, percentil_talla=?, percentil_imc=?, percentil_cefalico=?,
            frecuencia_cardiaca=?, frecuencia_respiratoria=?, temperatura_c=?
            WHERE id_historia=?";
            
        $stmt_h = $conexion->prepare($sql_historia);
        // Tipos: sssssssssssddddssssiidi (23 vars)
        $stmt_h->bind_param("sssssssssssddddssssiidi",
            $_POST['nombre_acompanante'], $_POST['motivo_consulta'], $_POST['enfermedad_actual'],
            $_POST['antecedentes_personales'], $_POST['antecedentes_familiares'],
            $_POST['examen_fisico'], $examen_json, $_POST['hallazgos_examen_fisico'],
            $_POST['diagnostico_principal'], $_POST['solicitud_examenes'], $_POST['tratamiento'],
            $peso, $talla, $pc, $imc,
            $_POST['percentil_peso'], $_POST['percentil_talla'], $_POST['percentil_imc'], $_POST['percentil_cefalico'],
            $fc, $fr, $temp, $id_historia_editar
        );

        if (!$stmt_h->execute()) throw new Exception("Error al actualizar: " . $stmt_h->error);
        $stmt_h->close();
        
        $id_historia_final = $id_historia_editar;
        
        // Limpiamos recetas antiguas para reinsertar las nuevas editadas
        $conexion->query("DELETE mr FROM medicamentos_recetados mr JOIN recetas_medicas rm ON mr.id_receta = rm.id_receta WHERE rm.id_historia = $id_historia_final");
        $conexion->query("DELETE FROM recetas_medicas WHERE id_historia = $id_historia_final");
        
        $msg_final = "Consulta actualizada correctamente.";

    } else {
        // === MODO CREACIÓN ===
        $res_id = $conexion->query("SELECT MAX(id_historia) as last_id FROM historias_clinicas");
        $nuevo_id = ($res_id->fetch_assoc()['last_id'] ?? 0) + 1;
        $codigo_historia = 'HCP-' . str_pad($nuevo_id, 5, '0', STR_PAD_LEFT);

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

        if (!$stmt_hc->execute()) throw new Exception("Error al guardar: " . $stmt_hc->error);
        $id_historia_final = $conexion->insert_id;
        $stmt_hc->close();
        
        $msg_final = "Consulta guardada. Código: " . $codigo_historia;
    }

    // --- 6. PROCESAR RECETAS (Común para ambos modos) ---
    if (!empty($_POST['medicamento_nombre']) && is_array($_POST['medicamento_nombre'])) {
        if (!empty(trim($_POST['medicamento_nombre'][0]))) {
             $conexion->query("INSERT INTO recetas_medicas (id_historia, fecha_emision) VALUES ($id_historia_final, CURDATE())");
             $id_receta = $conexion->insert_id;
             $stmt_med = $conexion->prepare("INSERT INTO medicamentos_recetados (id_receta, nombre_medicamento, horario_dosis, cantidad) VALUES (?, ?, ?, ?)");
             
             foreach ($_POST['medicamento_nombre'] as $k => $nom) {
                 if (!empty(trim($nom))) {
                     $dosis = $_POST['medicamento_dosis'][$k] ?? '';
                     $cant = $_POST['medicamento_cantidad'][$k] ?? '';
                     $stmt_med->bind_param("isss", $id_receta, $nom, $dosis, $cant);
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
    echo json_encode(['status' => 'success', 'message' => $msg_final, 'id_historia' => $id_historia_final]);

} catch (Exception $e) {
    $conexion->rollback();
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}

$conexion->close();
?>