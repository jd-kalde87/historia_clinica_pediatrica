<?php
// CONTROLADOR DE PACIENTES PEDIÁTRICO V1.1 (Fix respuesta JSON consistente)
header('Content-Type: application/json');
require_once '../core/db_connection.php';
require_once '../core/funciones.php'; 

$conexion = conectarDB();
$response = ['status' => 'error', 'message' => 'Acción no válida.'];

/**
 * ===============================================
 * MANEJO DE SOLICITUDES GET (Leer datos)
 * ===============================================
 */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';

    // --- 1. OBTENER UN PACIENTE (Buscador) ---
    if ($action === 'get_one' && isset($_GET['documento'])) {
        $documento = trim($_GET['documento']);
        $sql = "SELECT * FROM pacientes WHERE numero_documento = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $documento);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $paciente = $res->fetch_assoc();
            $paciente['edad'] = calcularEdad($paciente['fecha_nacimiento']); 
            $paciente['nombre'] = mb_convert_case($paciente['nombre'], MB_CASE_TITLE, 'UTF-8');
            $paciente['apellido'] = mb_convert_case($paciente['apellido'], MB_CASE_TITLE, 'UTF-8');
            
            $sql_c = "SELECT id_historia, codigo_historia, fecha_consulta, motivo_consulta FROM historias_clinicas WHERE paciente_documento = ? ORDER BY fecha_consulta DESC";
            $stmt_c = $conexion->prepare($sql_c);
            $stmt_c->bind_param("s", $documento);
            $stmt_c->execute();
            $res_c = $stmt_c->get_result();
            $consultas = [];
            while ($row = $res_c->fetch_assoc()) { $consultas[] = $row; }

            $response = ['status' => 'success', 'paciente' => $paciente, 'consultas' => $consultas];
            $stmt_c->close();
        } else {
            $response = ['status' => 'not_found', 'message' => 'Paciente no encontrado.'];
        }
        $stmt->close();

    // --- 2. OBTENER TODOS (Para la tabla de gestión) ---
    } elseif ($action === 'get_all') {
        $sql = "SELECT numero_documento, nombre, apellido, telefono_whatsapp FROM pacientes ORDER BY apellido ASC";
        $res = $conexion->query($sql);
        $pacientes = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $row['nombre_completo'] = mb_convert_case($row['nombre'].' '.$row['apellido'], MB_CASE_TITLE, 'UTF-8');
                $pacientes[] = $row;
            }
        }
        $response = ['data' => $pacientes];

    // --- 3. OBTENER COMPLETO (Para editar) ---
    } elseif ($action === 'get_paciente_completo' && isset($_GET['documento'])) {
        $documento = trim($_GET['documento']);
        $stmt = $conexion->prepare("SELECT * FROM pacientes WHERE numero_documento = ?");
        $stmt->bind_param("s", $documento);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $paciente = $res->fetch_assoc();
            $paciente['nombre'] = mb_convert_case($paciente['nombre'], MB_CASE_TITLE, 'UTF-8');
            $paciente['apellido'] = mb_convert_case($paciente['apellido'], MB_CASE_TITLE, 'UTF-8');
            $response = ['status' => 'success', 'data' => $paciente];
        } else {
            $response = ['status' => 'error', 'message' => 'Paciente no encontrado.'];
        }
        $stmt->close();

    // --- 4. OBTENER LISTADO GENERAL (Para la tabla de solo lectura) ---
    } elseif ($action === 'get_all_listado') {
        $sql = "SELECT numero_documento, nombre, apellido, sexo, fecha_nacimiento FROM pacientes ORDER BY apellido ASC";
        $res = $conexion->query($sql);
        $pacientes = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $row['nombre'] = mb_convert_case($row['nombre'], MB_CASE_TITLE, 'UTF-8');
                $row['apellido'] = mb_convert_case($row['apellido'], MB_CASE_TITLE, 'UTF-8');
                $row['sexo'] = ucfirst(strtolower($row['sexo'] ?? 'N/A'));
                $row['fecha_nacimiento'] = date("d/m/Y", strtotime($row['fecha_nacimiento']));
                $pacientes[] = $row;
            }
        }
        $response = ['data' => $pacientes];
    }

/**
 * ===============================================
 * MANEJO DE SOLICITUDES POST (Actualizar datos)
 * ===============================================
 */
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conexion->autocommit(FALSE);
    try {
        $doc_original = $conexion->real_escape_string(trim($_POST['numero_documento_original']));
        $nombre = mb_convert_case(trim($_POST['nombre']), MB_CASE_TITLE, 'UTF-8');
        $apellido = mb_convert_case(trim($_POST['apellido']), MB_CASE_TITLE, 'UTF-8');
        $tipo_nac = $_POST['tipo_nacimiento'] ?? 'DESCONOCIDO';
        $padre_madre = $_POST['nombre_padre_madre'] ?? NULL;

        $sql = "UPDATE pacientes SET 
                    tipo_documento=?, nombre=?, apellido=?, fecha_nacimiento=?, 
                    sexo=?, direccion=?, telefono_whatsapp=?, 
                    tipo_nacimiento=?, nombre_padre_madre=? 
                WHERE numero_documento=?";
        
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("ssssssssss",
            $_POST['tipo_documento'], $nombre, $apellido, $_POST['fecha_nacimiento'],
            $_POST['sexo'], $_POST['direccion'], $_POST['telefono_whatsapp'],
            $tipo_nac, $padre_madre, $doc_original
        );

        if (!$stmt->execute()) { throw new Exception("Error al actualizar: " . $stmt->error); }

        $conexion->commit();
        // --- CORRECCIÓN AQUÍ: Usar 'status' => 'success' ---
        $response = ['status' => 'success', 'message' => '¡Datos actualizados correctamente!'];
        $stmt->close();

    } catch (Exception $e) {
        $conexion->rollback();
        $response = ['status' => 'error', 'message' => $e->getMessage()];
    }
}

$conexion->close();
echo json_encode($response);
?>