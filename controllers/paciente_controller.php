<?php
// =========================================================
// CONTROLADOR DE PACIENTES - VERSIÓN FINAL CORREGIDA
// =========================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../core/db_connection.php';
require_once '../core/funciones.php';

// Solo usuarios autenticados con rol Médico o Secretaria pueden usar este controlador
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado.']);
    exit;
}
$rol = $_SESSION['rol'] ?? '';
if (!in_array($rol, ['Medico', 'Secretaria'], true)) {
    echo json_encode(['status' => 'error', 'message' => 'No tiene permiso para gestionar pacientes.']);
    exit;
}

$conexion = conectarDB();
$conexion->set_charset("utf8mb4");

$response = ['status' => 'error', 'message' => 'Error desconocido.'];

try {
    // =================================================================================
    // MANEJO DE SOLICITUDES GET
    // =================================================================================
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? '';

        // --- 1. OBTENER TODOS (Para Listar y Gestionar) ---
        if ($action === 'get_all') {
            // Seleccionamos TODOS los campos necesarios para ambas tablas
            $sql = "SELECT numero_documento, tipo_documento, nombre, apellido, sexo, fecha_nacimiento, telefono_whatsapp FROM pacientes ORDER BY apellido ASC";
            $res = $conexion->query($sql);
            
            $pacientes = [];
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $nom = $row['nombre'] ?? '';
                    $ape = $row['apellido'] ?? '';
                    
                    // Formatear nombres individuales
                    $row['nombre'] = mb_convert_case($nom, MB_CASE_TITLE, 'UTF-8');
                    $row['apellido'] = mb_convert_case($ape, MB_CASE_TITLE, 'UTF-8');

                    // --- CORRECCIÓN AQUÍ: Restauramos 'nombre_completo' ---
                    // Esto es lo que faltaba y causaba el error en Gestionar Pacientes
                    $row['nombre_completo'] = $row['nombre'] . ' ' . $row['apellido'];
                    
                    // Aseguramos que los campos opcionales existan
                    if (!isset($row['tipo_documento'])) $row['tipo_documento'] = '';
                    if (!isset($row['telefono_whatsapp'])) $row['telefono_whatsapp'] = '';

                    $pacientes[] = $row;
                }
            }
            $response = ['status' => 'success', 'data' => $pacientes];
        
        // --- 2. OBTENER UNO (Para llenar formularios) ---
        } elseif ($action === 'get_one' && isset($_GET['documento'])) {
            $documento = trim($_GET['documento']);
            
            $stmt = $conexion->prepare("SELECT * FROM pacientes WHERE numero_documento = ? LIMIT 1");
            $stmt->bind_param("s", $documento);
            
            if ($stmt->execute()) {
                $res = $stmt->get_result();
                if ($res->num_rows > 0) {
                    $paciente = $res->fetch_assoc();
                    $paciente['nombre'] = mb_convert_case($paciente['nombre'] ?? '', MB_CASE_TITLE, 'UTF-8');
                    $paciente['apellido'] = mb_convert_case($paciente['apellido'] ?? '', MB_CASE_TITLE, 'UTF-8');
                    
                    $response = ['status' => 'success', 'paciente' => $paciente];
                } else {
                    $response = ['status' => 'not_found', 'message' => 'Paciente no encontrado.'];
                }
            } else {
                throw new Exception("Error al ejecutar consulta: " . $stmt->error);
            }
            $stmt->close();

        // --- 3. BUSCAR PACIENTE CON HISTORIAL (Para pantalla de búsqueda) ---
        } elseif ($action === 'buscar_historial' && isset($_GET['documento'])) {
            $documento = trim($_GET['documento']);

            // A. Datos del Paciente
            $stmt = $conexion->prepare("SELECT * FROM pacientes WHERE numero_documento = ? LIMIT 1");
            $stmt->bind_param("s", $documento);
            $stmt->execute();
            $res_p = $stmt->get_result();
            $stmt->close();

            if ($res_p->num_rows > 0) {
                $paciente = $res_p->fetch_assoc();
                $paciente['nombre'] = mb_convert_case($paciente['nombre'] ?? '', MB_CASE_TITLE, 'UTF-8');
                $paciente['apellido'] = mb_convert_case($paciente['apellido'] ?? '', MB_CASE_TITLE, 'UTF-8');

                // B. Historial de Consultas
                $stmt_h = $conexion->prepare("SELECT id_historia, codigo_historia, fecha_consulta, motivo_consulta, diagnostico_principal 
                                              FROM historias_clinicas 
                                              WHERE paciente_documento = ? 
                                              ORDER BY fecha_consulta DESC");
                $stmt_h->bind_param("s", $documento);
                $stmt_h->execute();
                $res_h = $stmt_h->get_result();
                
                $consultas = [];
                while ($row = $res_h->fetch_assoc()) {
                    $consultas[] = $row;
                }
                $stmt_h->close();

                $response = ['status' => 'success', 'paciente' => $paciente, 'consultas' => $consultas];
            } else {
                $response = ['status' => 'not_found', 'message' => 'Paciente no encontrado.'];
            }
        }

    // =================================================================================
    // MANEJO DE SOLICITUDES POST
    // =================================================================================
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        $action = $_POST['action'] ?? 'create'; 
        $conexion->autocommit(FALSE); 

        $numero_documento = trim($_POST['numero_documento'] ?? '');
        if(empty($numero_documento)) throw new Exception("El número de documento es obligatorio.");

        $tipo_documento = $_POST['tipo_documento'] ?? 'RC';
        $nombre = mb_convert_case(trim($_POST['nombre'] ?? ''), MB_CASE_TITLE, 'UTF-8');
        $apellido = mb_convert_case(trim($_POST['apellido'] ?? ''), MB_CASE_TITLE, 'UTF-8');
        $fecha_nac = $_POST['fecha_nacimiento'] ?? date('Y-m-d');
        $sexo = $_POST['sexo'] ?? 'MASCULINO';
        $direccion = $_POST['direccion'] ?? '';
        $tel = $_POST['telefono_whatsapp'] ?? '';
        $tipo_nac = $_POST['tipo_nacimiento'] ?? 'DESCONOCIDO';
        $padre_madre = $_POST['nombre_padre_madre'] ?? '';

        if ($action === 'create') {
            $check = $conexion->prepare("SELECT numero_documento FROM pacientes WHERE numero_documento = ?");
            $check->bind_param("s", $numero_documento);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                throw new Exception("El documento ya existe.");
            }
            $check->close();

            $sql = "INSERT INTO pacientes (numero_documento, tipo_documento, nombre, apellido, fecha_nacimiento, sexo, direccion, telefono_whatsapp, tipo_nacimiento, nombre_padre_madre) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("ssssssssss", $numero_documento, $tipo_documento, $nombre, $apellido, $fecha_nac, $sexo, $direccion, $tel, $tipo_nac, $padre_madre);
            
            if (!$stmt->execute()) throw new Exception("Error al guardar: " . $stmt->error);
            $mensaje = "Paciente registrado correctamente.";

        } elseif ($action === 'update') {
            $doc_original = $_POST['numero_documento_original'] ?? $numero_documento;
            
            $sql = "UPDATE pacientes SET tipo_documento=?, nombre=?, apellido=?, fecha_nacimiento=?, sexo=?, direccion=?, telefono_whatsapp=?, tipo_nacimiento=?, nombre_padre_madre=? WHERE numero_documento=?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("ssssssssss", $tipo_documento, $nombre, $apellido, $fecha_nac, $sexo, $direccion, $tel, $tipo_nac, $padre_madre, $doc_original);

            if (!$stmt->execute()) throw new Exception("Error al actualizar: " . $stmt->error);
            $mensaje = "Datos actualizados correctamente.";
        }

        $conexion->commit();
        $response = ['status' => 'success', 'message' => $mensaje];
    }

} catch (Exception $e) {
    if(isset($conexion)) $conexion->rollback();
    $response = ['status' => 'error', 'message' => $e->getMessage()];
} finally {
    if(isset($conexion)) $conexion->close();
}

echo json_encode($response);
?>