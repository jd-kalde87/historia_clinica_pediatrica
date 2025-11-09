<div class="card card-purple">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-child mr-2"></i> Signos Vitales y Crecimiento
        </h3>
    </div>
    <div class="card-body">

        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label for="peso_kg">Peso (kg)</label>
                    <input type="number" step="0.01" class="form-control" id="peso_kg" name="peso_kg" placeholder="0.00">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="talla_cm">Talla / Longitud (cm)</label>
                    <input type="number" step="0.01" class="form-control" id="talla_cm" name="talla_cm" placeholder="0.00">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="perimetro_cefalico_cm">Perímetro Cefálico (cm)</label>
                    <input type="number" step="0.01" class="form-control" id="perimetro_cefalico_cm" name="perimetro_cefalico_cm" placeholder="0.00">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label>IMC (kg/m²)</label>
                    <input type="text" class="form-control" id="imc" name="imc" readonly>
                </div>
            </div>
        </div>

        <div class="row bg-light pt-2 pb-2 mb-3 rounded">
            <div class="col-md-12 mb-2">
                <strong><i class="fas fa-chart-line"></i> Indicadores de Crecimiento (OMS):</strong>
            </div>
            <div class="col-md-3">
                <div class="form-group mb-0">
                    <label class="small">Percentil Peso/Edad</label>
                    <input type="text" class="form-control form-control-sm" id="percentil_peso" name="percentil_peso" readonly>
                    <span id="alerta_peso_edad" class="badge mt-1" style="width: 100%; font-size: 0.85em;"></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group mb-0">
                    <label class="small">Percentil Talla/Edad</label>
                    <input type="text" class="form-control form-control-sm" id="percentil_talla" name="percentil_talla" readonly>
                    <span id="alerta_talla_edad" class="badge mt-1" style="width: 100%; font-size: 0.85em;"></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group mb-0">
                    <label class="small">Percentil IMC/Edad</label>
                    <input type="text" class="form-control form-control-sm" id="percentil_imc" name="percentil_imc" readonly>
                    <span id="alerta_imc_edad" class="badge mt-1" style="width: 100%; font-size: 0.85em;"></span>
                </div>
            </div>
             <div class="col-md-3">
                <div class="form-group mb-0">
                    <label class="small">Percentil PC/Edad</label>
                    <input type="text" class="form-control form-control-sm" id="percentil_cefalico" name="percentil_cefalico" readonly>
                    <span id="alerta_cefalico_edad" class="badge mt-1" style="width: 100%; font-size: 0.85em;"></span>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label for="frecuencia_cardiaca">Frecuencia Cardíaca (lat/min)</label>
                    <input type="number" class="form-control" id="frecuencia_cardiaca" name="frecuencia_cardiaca">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="frecuencia_respiratoria">Frecuencia Respiratoria (resp/min)</label>
                    <input type="number" class="form-control" id="frecuencia_respiratoria" name="frecuencia_respiratoria">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="temperatura_c">Temperatura (°C)</label>
                    <input type="number" step="0.01" class="form-control" id="temperatura_c" name="temperatura_c">
                </div>
            </div>
        </div>

    </div></div>