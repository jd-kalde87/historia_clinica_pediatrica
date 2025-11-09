<div class="card card-warning">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-stethoscope mr-2"></i> Examen Físico Estructurado</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
            <table class="table table-sm table-head-fixed table-hover text-nowrap">
                <thead>
                    <tr>
                        <th style="width: 30%">Sistema</th>
                        <th style="width: 20%">Estado</th>
                        <th style="width: 50%">Hallazgos (si aplica)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sistemas = [
                        "1. Cabeza/Cuello", "2. Ojos/Fondo de Ojo", "3. Oídos/Otoscopia", 
                        "4. Nariz/Senos", "5. Boca/Faringe", "6. Tórax/Pulmones", 
                        "7. Corazón/Cardiovascular", "8. Abdomen/Vísceras", "9. Genitourinario", 
                        "10. Ano/Recto", "11. Extremidades", "12. Columna Vertebral", 
                        "13. Piel/Faneras", "14. Neurológico", "15. Ganglios Linfáticos",
                        "16. Osteomuscular", "17. Estado Nutricional", "18. Estado Hidratación",
                        "19. Desarrollo Psicomotor", "20. Otro"
                    ];
                    foreach ($sistemas as $i => $sistema) {
                        // Usamos un índice seguro para el nombre del campo
                        $campo_idx = "sis_" . ($i + 1); 
                    ?>
                    <tr>
                        <td class="align-middle"><?php echo $sistema; ?></td>
                        <td>
                            <select class="form-control form-control-sm select-examen" data-target="#hallazgo_<?php echo $campo_idx; ?>" name="examen_estado[<?php echo $campo_idx; ?>]">
                                <option value="Normal">Normal</option>
                                <option value="Anormal">Anormal</option>
                                <option value="No evaluado">No evaluado</option>
                            </select>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm hallazgo-input" 
                                   id="hallazgo_<?php echo $campo_idx; ?>" 
                                   name="examen_hallazgo[<?php echo $campo_idx; ?>]" 
                                   placeholder="Describa hallazgo..." style="display: none;" disabled>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Pequeño script local para manejar la visibilidad de este componente específico
document.addEventListener("DOMContentLoaded", function() {
    // Delegación de eventos para mejor rendimiento si hay muchas filas
    const tablaExamen = document.querySelector('.card-warning .table');
    if (tablaExamen) {
        tablaExamen.addEventListener('change', function(e) {
            if (e.target && e.target.classList.contains('select-examen')) {
                const select = e.target;
                const targetId = select.getAttribute('data-target');
                const input = document.querySelector(targetId);
                if (input) {
                    if (select.value === 'Anormal') {
                        input.style.display = 'block';
                        input.disabled = false;
                        input.focus();
                    } else {
                        input.style.display = 'none';
                        input.disabled = true;
                        input.value = ''; // Limpiar al ocultar
                    }
                }
            }
        });
    }
});
</script>