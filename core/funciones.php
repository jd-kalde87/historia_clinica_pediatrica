<?php
require_once 'config.php'; // <-- AÑADIR ESTA LÍNEA (Ya la tenías)

/**
 * Genera un mensaje de texto formateado y codificado para WhatsApp 
 * a partir de los datos de una consulta y una receta.
 */
function generarMensajeWhatsApp($consulta, $medicamentos,  $codificar = true) {
    // ... (código existente sin cambios) ...
    $mensaje = "*Resumen de tu Consulta Médica* 🩺\n\n";
    $mensaje .= "*Paciente:* " . ($consulta['nombre'] ?? '') . " " . ($consulta['apellido'] ?? '') . "\n";
    $mensaje .= "*Fecha:* " . date("d/m/Y", strtotime($consulta['fecha_consulta'])) . "\n";
    $mensaje .= "*Médico:* Dr(a). " . ($consulta['nombre_medico'] ?? '') . " " . ($consulta['az|pellido_medico'] ?? '') . "\n\n";
    $mensaje .= "--------------------------------------\n\n";

    if (!empty($consulta['diagnostico_principal'])) {
        $mensaje .= "*Diagnóstico Principal:*\n" . $consulta['diagnostico_principal'] . "\n\n";
    }
    if (!empty($consulta['tratamiento'])) {
        $mensaje .= "*Tratamiento a Seguir:*\n" . $consulta['tratamiento'] . "\n\n";
    }

    if (!empty($medicamentos)) {
        $mensaje .= "*Receta Médica* 💊\n";
        foreach ($medicamentos as $medicamento) {
            $mensaje .= "• *" . $medicamento['nombre_medicamento'] . "*\n";
            $mensaje .= "  Dosis: " . $medicamento['horario_dosis'] . "\n";
            $mensaje .= "  Cantidad: " . $medicamento['cantidad'] . "\n\n";
        }
    }

    $mensaje .= "--------------------------------------\n";
    $mensaje .= "_Este es un resumen informativo. Guarda este mensaje para tus registros._";

    return $codificar ? urlencode($mensaje) : $mensaje;
}

function calcularEdad($fechaNacimiento) {
    if(!$fechaNacimiento) return 'N/A';
    $nacimiento = new DateTime($fechaNacimiento);
    $ahora = new DateTime();
    $edad = $ahora->diff($nacimiento);
    return $edad->y;
}

/**
 * Genera un mensaje de texto para confirmar una cita agendada.
 */
function generarMensajeConfirmacionCita($info, $codificar = true) {
    $zonaHoraria = new DateTimeZone('America/Bogota');
    $fecha_objeto = new DateTime($info['fecha_cita'], $zonaHoraria);
    
    $formateador = new IntlDateFormatter(
        'es_ES',
        IntlDateFormatter::FULL,
        IntlDateFormatter::NONE,
        $zonaHoraria,
        IntlDateFormatter::GREGORIAN,
        'eeee, d \'de\' MMMM \'de\' yyyy'
    );
    
    $fecha_formateada = $formateador->format($fecha_objeto);
    $hora_formateada = date('h:i A', strtotime($info['hora_cita']));

    $mensaje = "🗓️ *Confirmación de Cita*\n\n";
    $mensaje .= "Hola *" . ($info['nombre_paciente'] ?? '') . " " . ($info['apellido_paciente'] ?? '') . "*,\n\n";
    $mensaje .= "Te confirmamos tu cita en *" . NOMBRE_CENTRO_MEDICO . "*:\n\n";
    $mensaje .= "🩺 *Médico:* Dr(a). " . ($info['nombre_medico'] ?? '') . " " . ($info['apellido_medico'] ?? '') . "\n";
    $mensaje .= "🗓️ *Fecha:* " . ucfirst($fecha_formateada) . "\n";
    $mensaje .= "⏰ *Hora:* " . $hora_formateada . "\n\n";
    $mensaje .= "Por favor, llega 10 minutos antes. ¡Te esperamos!";

    return $codificar ? urlencode($mensaje) : $mensaje;
}

// --- CAMBIO: SE ELIMINÓ UNA LLAVE '}' EXTRA QUE ESTABA AQUÍ ---


// --- NUEVA FUNCIÓN PARA TRADUCIR CÓDIGOS DE EXAMEN FÍSICO ---
/**
 * Traduce un código de sistema (ej. 'sis_1') a su nombre legible ('1. Cabeza/Cuello').
 * @param string $codigo El código guardado en el JSON.
 * @return string El nombre legible.
 */
function traducirCodigoSistema($codigo) {
    // Este mapa DEBE coincidir con el que se usa en 'form_examen_fisico_pediatria.php'
    $mapaSistemas = [
        'sis_1' => '1. Cabeza/Cuello',
        'sis_2' => '2. Ojos/Fondo de Ojo',
        'sis_3' => '3. Oídos/Otoscopia',
        'sis_4' => '4. Nariz/Senos',
        'sis_5' => '5. Boca/Faringe',
        'sis_6' => '6. Tórax/Pulmones',
        'sis_7' => '7. Corazón/Cardiovascular',
        'sis_8' => '8. Abdomen/Vísceras',
        'sis_9' => '9. Genitourinario',
        'sis_10' => '10. Ano/Recto',
        'sis_11' => '11. Extremidades',
        'sis_12' => '12. Columna Vertebral',
        'sis_13' => '13. Piel/Faneras',
        'sis_14' => '14. Neurológico',
        'sis_15' => '15. Ganglios Linfáticos',
        'sis_16' => '16. Osteomuscular',
        'sis_17' => '17. Estado Nutricional',
        'sis_18' => '18. Estado Hidratación',
        'sis_19' => '19. Desarrollo Psicomotor',
        'sis_20' => '20. Otro'
    ];

    // Devuelve el nombre legible si existe, o el mismo código si no se encuentra
    return $mapaSistemas[$codigo] ?? $codigo;
}
?>