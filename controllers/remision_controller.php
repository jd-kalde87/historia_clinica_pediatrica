<?php
session_start();
require_once '../core/db_connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_SESSION['id_usuario'])) {
        echo json_encode(['status' => 'error', 'message' => 'Sesión expirada']);
        exit();
    }

    $conexion = conectarDB();
    $id_medico = $_SESSION['id_usuario'];
    
    $nombre_paciente = trim($_POST['nombre_paciente']);
    $documento_paciente = trim($_POST['documento_paciente'] ?? '');
    $contenido = trim($_POST['contenido']);

    if (empty($nombre_paciente) || empty($contenido)) {
        echo json_encode(['status' => 'error', 'message' => 'El nombre y el contenido son obligatorios']);
        exit();
    }

    try {
        $sql = "INSERT INTO remisiones (id_medico, nombre_paciente, documento_paciente, contenido, fecha_creacion) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("isss", $id_medico, $nombre_paciente, $documento_paciente, $contenido);
        
        if ($stmt->execute()) {
            $id_remision = $conexion->insert_id;
            echo json_encode(['status' => 'success', 'message' => 'Documento generado correctamente', 'id_remision' => $id_remision]);
        } else {
            throw new Exception("Error al guardar en BD");
        }
        $stmt->close();
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
    $conexion->close();
}
?>