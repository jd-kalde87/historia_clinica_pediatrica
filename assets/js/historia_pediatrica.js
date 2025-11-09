document.addEventListener('DOMContentLoaded', function() {

    // =================================================================
    // 1. REFERENCIAS A ELEMENTOS DEL DOM
    // =================================================================
    const fechaNacInput = document.getElementById('fecha_nacimiento');
    const edadDetalladaInput = document.getElementById('edad_detallada');
    const sexoSelect = document.getElementById('sexo');
    const pesoInput = document.getElementById('peso_kg');
    const tallaInput = document.getElementById('talla_cm');
    const pcInput = document.getElementById('perimetro_cefalico_cm');
    const imcInput = document.getElementById('imc');

    // Badges
    const alertaPeso = document.getElementById('alerta_peso_edad');
    const alertaTalla = document.getElementById('alerta_talla_edad');
    const alertaIMC = document.getElementById('alerta_imc_edad');
    const alertaPC = document.getElementById('alerta_cefalico_edad');

    // --- CAMBIO: Añadido para la carga de datos ---
    const documentoACargarInput = document.getElementById('documento_a_cargar');

    // =================================================================
    // 2. CÁLCULO DE EDAD DETALLADA (Años, Meses, Días)
    // =================================================================
    function calcularEdadDetallada(fechaNacStr = null) {
        const fechaBase = fechaNacStr || (fechaNacInput ? fechaNacInput.value : null);
        if (!fechaBase) return null;

        const hoy = new Date();
        const cumpleanos = new Date(fechaBase);
        
        const offset = cumpleanos.getTimezoneOffset();
        const nac = new Date(cumpleanos.getTime() + (offset * 60 * 1000));

        let anos = hoy.getFullYear() - nac.getFullYear();
        let meses = hoy.getMonth() - nac.getMonth();
        let dias = hoy.getDate() - nac.getDate();

        if (dias < 0) {
            meses--;
            dias += new Date(hoy.getFullYear(), hoy.getMonth(), 0).getDate();
        }
        if (meses < 0) {
            anos--;
            meses += 12;
        }
        if (anos < 0) { 
             if(edadDetalladaInput) edadDetalladaInput.value = "Fecha Inválida";
             return null;
        }

        let textoEdad = "";
        if (anos > 0) textoEdad += `${anos}a `;
        if (meses > 0 || anos > 0) textoEdad += `${meses}m `;
        textoEdad += `${dias}d`;

        if(edadDetalladaInput) edadDetalladaInput.value = textoEdad;
        return (anos * 12) + meses + (dias / 30.44); // Edad en meses precisos
    }

    // =================================================================
    // 3. CÁLCULOS ANTROPOMÉTRICOS
    // =================================================================
    function calcularIMC() {
        const peso = parseFloat(pesoInput.value);
        const talla = parseFloat(tallaInput.value);
        if (peso > 0 && talla > 0) {
            const tallaMetros = talla / 100;
            const imc = peso / (tallaMetros * tallaMetros);
            if(imcInput) imcInput.value = imc.toFixed(2);
            return imc;
        }
        if(imcInput) imcInput.value = '';
        return null;
    }

    // =================================================================
    // 4. LÓGICA DE PERCENTILES (SIMULACIÓN V1)
    // =================================================================
    function actualizarPercentiles() {
        const edadMeses = calcularEdadDetallada();
        const imc = calcularIMC();
        
        if (!edadMeses && edadMeses !== 0) {
             [alertaPeso, alertaTalla, alertaIMC, alertaPC].forEach(a => { if(a) { a.textContent = ''; a.className = 'badge mt-1'; }});
             return;
        }

        // --- A. Peso/Edad (Simulado) ---
        if (pesoInput && pesoInput.value) {
            let val = parseFloat(pesoInput.value);
            let txt = "Normal", cls = "badge-success";
            let esperado = (edadMeses + 9) / 2; 
            if (val < esperado * 0.8) { txt = "Bajo Peso"; cls = "badge-warning"; }
            if (val > esperado * 1.3) { txt = "Peso Alto"; cls = "badge-warning"; }
            if (alertaPeso) { alertaPeso.textContent = txt; alertaPeso.className = `badge mt-1 ${cls}`; }
            if (document.getElementById('percentil_peso')) document.getElementById('percentil_peso').value = txt;
        }

        // --- B. Talla/Edad (Simulado) ---
        if (tallaInput && tallaInput.value) {
            let val = parseFloat(tallaInput.value);
            let txt = "Normal", cls = "badge-success";
            let esperado = 50 + (edadMeses * 2.5);
            if (val < esperado * 0.9) { txt = "Talla Baja"; cls = "badge-warning"; }
            if (val > esperado * 1.15) { txt = "Talla Alta"; cls = "badge-info"; }
             if (alertaTalla) { alertaTalla.textContent = txt; alertaTalla.className = `badge mt-1 ${cls}`; }
             if (document.getElementById('percentil_talla')) document.getElementById('percentil_talla').value = txt;
        }
        
        // --- C. IMC/Edad (Simulado) ---
        if (imc) {
            let txt = "Eutrófico", cls = "badge-success";
            if (imc > 18) { txt = "Sobrepeso"; cls = "badge-warning"; }
            if (imc > 20) { txt = "Obesidad"; cls = "badge-danger"; }
            if (imc < 14) { txt = "Delgadez"; cls = "badge-warning"; }
            if (alertaIMC) { alertaIMC.textContent = txt; alertaIMC.className = `badge mt-1 ${cls}`; }
            if (document.getElementById('percentil_imc')) document.getElementById('percentil_imc').value = txt;
        }

        // --- D. Percentil PC/Edad (Simulado) ---
        if (pcInput && pcInput.value) {
            let val = parseFloat(pcInput.value);
            let txt = "Normal", cls = "badge-success";
            let esperado = 35 + (edadMeses * 0.8);
            if (edadMeses > 12) esperado = 46 + ((edadMeses - 12) * 0.2);
            if (val < esperado * 0.9) { txt = "Microcefalia (Riesgo)"; cls = "badge-danger"; }
            else if (val > esperado * 1.1) { txt = "Macrocefalia (Riesgo)"; cls = "badge-warning"; }
            if (alertaPC) { alertaPC.textContent = txt; alertaPC.className = `badge mt-1 ${cls}`; }
            if (document.getElementById('percentil_cefalico')) document.getElementById('percentil_cefalico').value = txt;
        }
    }

    // =================================================================
    // 5. LISTENERS (ESCUCHADORES DE EVENTOS)
    // =================================================================
    [fechaNacInput, sexoSelect, pesoInput, tallaInput, pcInput].forEach(el => {
        if(el) {
             el.addEventListener('input', actualizarPercentiles);
             el.addEventListener('change', actualizarPercentiles);
        }
    });

    // =================================================================
    // 6. LÓGICA PARA CARGAR PACIENTES EXISTENTES (¡LA QUE FALTABA!)
    // =================================================================
    if (documentoACargarInput && documentoACargarInput.value) {
        const documento = documentoACargarInput.value;
        // Llamamos al controlador que ya sabe traer los datos pediátricos
        fetch(`../controllers/paciente_controller.php?action=get_one&documento=${documento}`)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    rellenarFormularioPaciente(data.paciente);
                } else {
                    // Si no se encuentra (raro si viene de la búsqueda), solo pre-llenamos el documento
                    document.getElementById('numero_documento').value = documento;
                }
            })
            .catch(error => console.error('Error al cargar datos del paciente:', error));
    }

    function rellenarFormularioPaciente(paciente) {
        // Mapeo de IDs de campo a propiedades del paciente
        const campos = {
            'tipo_documento': paciente.tipo_documento,
            'numero_documento': paciente.numero_documento,
            'nombre': paciente.nombre,
            'apellido': paciente.apellido,
            'fecha_nacimiento': paciente.fecha_nacimiento,
            'sexo': paciente.sexo,
            'telefono_whatsapp': paciente.telefono_whatsapp,
            'direccion': paciente.direccion,
            // Nuevos campos pediátricos
            'tipo_nacimiento': paciente.tipo_nacimiento,
            'nombre_padre_madre': paciente.nombre_padre_madre
        };

        // Rellena cada campo
        for (const [id, valor] of Object.entries(campos)) {
            const campo = document.getElementById(id);
            if (campo) {
                campo.value = valor || ''; // Usa valor o string vacío si es null/undefined
                
                // Bloqueamos el documento para evitar que se cambie
                if (id === 'numero_documento') {
                     campo.setAttribute('readonly', true);
                } else {
                    campo.removeAttribute('readonly');
                    campo.removeAttribute('disabled');
                }
            }
        }
        
        // Disparamos 'change'/'input' para forzar la actualización de cálculos y UI
        if (fechaNacInput) fechaNacInput.dispatchEvent(new Event('input')); 
        if (sexoSelect) sexoSelect.dispatchEvent(new Event('change'));
        
        // Forzar un cálculo inicial con los datos cargados
        setTimeout(actualizarPercentiles, 100); // Pequeño delay
    }

    // --- Lógica de Receta (del JS de adulto, para que funcione el botón) ---
    const btnAgregarMedicamento = document.getElementById('btn-agregar-medicamento');
    const containerReceta = document.getElementById('receta-medica-container');

    if (btnAgregarMedicamento) {
        btnAgregarMedicamento.addEventListener('click', function() {
            const nuevaFila = document.createElement('div');
            nuevaFila.classList.add('row', 'medicamento-row', 'align-items-end');
            nuevaFila.innerHTML = `
                <div class="col-md-5"><div class="form-group mb-0"><label>Medicamento</label><input type="text" class="form-control" name="medicamento_nombre[]" placeholder="Nombre y presentación"></div></div>
                <div class="col-md-4"><div class="form-group mb-0"><label>Dosis / Indicación</label><input type="text" class="form-control" name="medicamento_dosis[]" placeholder="Ej: 5ml cada 8 horas..."></div></div>
                <div class="col-md-3"><div class="form-group mb-0"><label>Cantidad</label><input type="text" class="form-control" name="medicamento_cantidad[]" placeholder="Ej: 1 Frasco"></div></div>
                <div class="col-12"><button type="button" class="btn btn-danger btn-sm btn-remover-medicamento float-right mb-2">Quitar</button></div>
            `;
            // Pequeña corrección para el botón de eliminar
            const primeraFila = containerReceta.querySelector('.medicamento-row');
            if (primeraFila && !primeraFila.querySelector('.btn-remover-medicamento')) {
                // Añadir botón de eliminar a la primera fila si no lo tiene
                const btnEliminarHtml = '<div class="col-12"><button type="button" class="btn btn-danger btn-sm btn-remover-medicamento float-right mb-2">Quitar</button></div>';
                primeraFila.insertAdjacentHTML('beforeend', btnEliminarHtml);
            }
            containerReceta.appendChild(nuevaFila);
        });
    }

    if (containerReceta) {
        containerReceta.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('btn-remover-medicamento')) {
                // Asegurarnos de no eliminar la última fila
                if (containerReceta.querySelectorAll('.medicamento-row').length > 1) {
                    e.target.closest('.medicamento-row').remove();
                } else {
                    toastr.warning('Debe haber al menos una fila de medicamento.');
                }
            }
        });
    }

});