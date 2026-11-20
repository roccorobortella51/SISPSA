<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Url;
use app\models\Planes;
use app\models\RmClinica;
use app\models\UserDatos;

/* @var $this yii\web\View */
/* @var $model app\models\Contratos */
/* @var $form yii\bootstrap4\ActiveForm */

if (!isset($model) || !($model instanceof \app\models\Contratos)) {
    throw new \yii\base\InvalidConfigException('The contract form requires a Contratos model.');
}

// Helper function to format field values
$formatValue = function ($value) {
    return $value ? Html::encode($value) : '<span class="text-muted fst-italic">No especificado</span>';
};

// Get related model names for display
$planNombre = $model && $model->plan ? $model->plan->nombre : null;
$clinicaNombre = $model && $model->clinica ? $model->clinica->nombre : null;
$userNombre = $model && $model->user ? ($model->user->nombres . ' ' . $model->user->apellidos) : null;
$userCedula = $model && $model->user ? ($model->user->tipo_cedula . '-' . $model->user->cedula) : null;

// Format the initial date for the custom display layer
$initialDateStr = $model->fecha_ini ? Yii::$app->formatter->asDate($model->fecha_ini, 'php:d/m/Y') : 'DD/MM/YYYY';

// Retrieve the minimum allowed date.
// Fallback: If the controller doesn't pass $minDate, use $model->fecha_ini
// (the suggested renewal start date). This is much safer than defaulting
// to today's date, which would allow overlapping coverage.
$minDateRaw = isset($minDate) && !empty($minDate) ? $minDate : $model->fecha_ini;
$minDateStr = Yii::$app->formatter->asDate($minDateRaw, 'php:d/m/Y');
?>

<div class="contratos-form p-3">

    <?php $form = ActiveForm::begin([
        'options' => ['class' => 'shadow p-4 rounded-3 bg-light'],
        'fieldConfig' => [
            'template' => "{label}\n{input}\n{hint}\n{error}",
            'options' => ['class' => 'form-group mb-3'],
            'labelOptions' => ['class' => 'form-label text-primary fw-bold'],
        ],
    ]); ?>

    <!-- INFORMACIÓN DEL AFILIADO (READ-ONLY) -->
    <div class="card mb-4 border-info">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="fas fa-user me-2"></i> Información del Afiliado</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase">Nombre Completo</label>
                        <div class="h6"><?= $formatValue($userNombre) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase">Cédula</label>
                        <div class="h6"><?= $formatValue($userCedula) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase">Email</label>
                        <div class="h6"><?= $formatValue($model->user?->email) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- EYE-CATCHING HERO DATES CARD                                 -->
    <!-- ============================================================ -->
    <div class="card shadow-lg mb-4 hero-dates-card">
        <!-- Bold Gradient Header -->
        <div class="hero-dates-header py-4 px-4">
            <div class="d-flex align-items-center">
                <div class="hero-dates-icon mr-3">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div>
                    <h3 class="mb-0 text-white font-weight-bold" style="font-size: 1.5rem;">Período de Cobertura</h3>
                    <p class="mb-0 text-white-50" style="font-size: 1.5rem;">
                        Verifique la fecha de inicio para el nuevo contrato. El sistema le sugiere la fecha ideal, pero puede ajustarla.
                    </p>
                </div>
            </div>
        </div>

        <div class="card-body p-4 bg-white">
            <div class="row align-items-center">

                <!-- FECHA DE INICIO (EDITABLE HERO STYLE) -->
                <div class="col-md-5">
                    <label class="hero-label text-primary mb-2">
                        <i class="fas fa-pen mr-1"></i> Fecha de Inicio <span class="text-danger">*</span>
                    </label>

                    <!-- The Wrapper -->
                    <div class="hero-date-wrapper" onclick="document.getElementById('fecha-ini-field').showPicker()">
                        <!-- Custom Text Overlay (DD/MM/YYYY) -->
                        <div class="hero-text-overlay" id="custom-date-text">
                            <?= $initialDateStr ?>
                        </div>

                        <!-- Custom Calendar Icon (FontAwesome) -->
                        <div class="hero-custom-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>

                        <!-- The Native Input (Invisible text, clickable) with MIN attribute -->
                        <?= Html::activeInput('date', $model, 'fecha_ini', [
                            'class' => 'hero-native-input',
                            'id' => 'fecha-ini-field',
                            'onkeydown' => 'return false;', // Prevents typing
                            'min' => $minDateRaw, // Prevents selecting dates before this
                        ]) ?>
                    </div>

                    <!-- Dynamic helper text based on contract status -->
                    <div class="mt-3 p-2 rounded" style="background-color: #f0f7ff; border: 1px solid #cce5ff;">
                        <small class="text-primary font-weight-bold d-block" style="font-size: 1.5rem;">
                            <i class="fas fa-info-circle mr-1"></i>
                            <?php
                            // $minDateRaw is today if expired, or the future expiration date if active.
                            $today = date('Y-m-d');

                            // If minDate is today (or in the past), it means the previous contract already expired.
                            if ($minDateRaw <= $today):
                            ?>
                                El contrato anterior ya venció. La nueva cobertura puede iniciar <strong>hoy (<?= date('d/m/Y') ?>)</strong> o en una fecha futura.
                            <?php else:
                                // If minDate is in the future, the contract is still active.
                                $minStr = Yii::$app->formatter->asDate($minDateRaw, 'php:d/m/Y');
                            ?>
                                La nueva cobertura no puede iniciar antes del <strong><?= $minStr ?></strong>,
                                que corresponde al vencimiento del contrato actual.
                            <?php endif; ?>
                        </small>
                    </div>
                </div>

                <!-- MIDDLE ARROW -->
                <div class="col-md-2 text-center my-4 my-md-0">
                    <div class="hero-arrow d-inline-flex align-items-center justify-content-center">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>

                <!-- FECHA DE VENCIMIENTO (READ-ONLY HERO STYLE) -->
                <div class="col-md-5">
                    <label class="hero-label text-muted mb-2">
                        <i class="fas fa-lock mr-1"></i> Fecha de Vencimiento
                    </label>

                    <div class="hero-readonly-date d-flex align-items-center" id="fecha-ven-display">
                        <?= $model->fecha_ven
                            ? Yii::$app->formatter->asDate($model->fecha_ven, 'php:d/m/Y')
                            : '<span class="text-muted font-weight-normal">Se calculará al guardar</span>' ?>
                    </div>
                    <?= Html::hiddenInput('Contratos[fecha_ven]', $model->fecha_ven, ['id' => 'fecha-ven-hidden']) ?>
                    <i class="fas fa-magic mr-1 mt-3" style="font-size: 1.5rem;"></i> Calculado automáticamente (+1 año).


                </div>

            </div>
        </div>
    </div>

    <h4 class="mb-4 text-info border-bottom pb-2"><i class="fas fa-info-circle me-2"></i> Información General del Contrato</h4>
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Plan</label>
                <div class="form-control bg-light" style="min-height: 38px; padding: 0.375rem 0.75rem;">
                    <?= $formatValue($planNombre) ?>
                    <small class="text-muted">(ID: <?= $model->plan_id ?: 'N/A' ?>)</small>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Clínica</label>
                <div class="form-control bg-light" style="min-height: 38px; padding: 0.375rem 0.75rem;">
                    <?= $formatValue($clinicaNombre) ?>
                    <small class="text-muted">(ID: <?= $model->clinica_id ?: 'N/A' ?>)</small>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Número de Contrato</label>
                <div class="form-control bg-light"><?= $formatValue($model->nrocontrato) ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Sucursal</label>
                <div class="form-control bg-light"><?= $formatValue($model->sucursal) ?></div>
            </div>
        </div>
    </div>

    <h4 class="mt-4 mb-4 text-info border-bottom pb-2"><i class="fas fa-dollar-sign me-2"></i> Detalles de Pago</h4>
    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Monto</label>
                <div class="form-control bg-light">$ <?= number_format($model->monto, 2) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Frecuencia de Pago</label>
                <div class="form-control bg-light"><?= $formatValue($model->frecuencia_pago) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Moneda</label>
                <div class="form-control bg-light"><?= $formatValue($model->moneda) ?></div>
            </div>
        </div>
    </div>

    <h4 class="mt-4 mb-4 text-info border-bottom pb-2"><i class="fas fa-clipboard-list me-2"></i> Estado y Documentación</h4>
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Estatus</label>
                <div class="form-control bg-light">
                    <?php if ($model->estatus): ?>
                        <?php if ($model->estatus === 'Activo'): ?>
                            <span class="badge badge-success p-2"><?= $model->estatus ?></span>
                        <?php elseif ($model->estatus === 'Anulado'): ?>
                            <span class="badge badge-danger p-2"><?= $model->estatus ?></span>
                        <?php elseif ($model->estatus === 'Creado manual'): ?>
                            <span class="badge badge-dark p-2"><?= $model->estatus ?></span>
                        <?php elseif ($model->estatus === 'suspendido'): ?>
                            <span class="badge badge-warning p-2">Suspendido</span>
                        <?php elseif ($model->estatus === 'Vencido'): ?>
                            <span class="badge badge-secondary p-2"><?= $model->estatus ?></span>
                        <?php else: ?>
                            <span class="badge badge-info p-2"><?= $model->estatus ?></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="text-muted fst-italic">No especificado</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">PDF del Contrato</label>
                <div class="form-control bg-light">
                    <?php if ($model->pdf): ?>
                        <a href="<?= $model->pdf ?>" target="_blank" class="text-primary">
                            <i class="fas fa-file-pdf"></i> Ver documento
                        </a>
                    <?php else: ?>
                        <span class="text-muted fst-italic">No disponible</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <h4 class="mt-4 mb-4 text-info border-bottom pb-2"><i class="fas fa-history me-2"></i> Información de Auditoría</h4>
    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Fecha de Creación</label>
                <div class="form-control bg-light"><?= $model->created_at ? Yii::$app->formatter->asDatetime($model->created_at) : '<span class="text-muted fst-italic">No disponible</span>' ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label text-primary fw-bold">Última Actualización</label>
                <div class="form-control bg-light"><?= $model->updated_at ? Yii::$app->formatter->asDatetime($model->updated_at) : '<span class="text-muted fst-italic">No disponible</span>' ?></div>
            </div>
        </div>
    </div>

    <!-- Información de Anulación (solo visible si está anulado) -->
    <?php if ($model->estatus === 'Anulado'): ?>
        <div class="card mt-4 border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="fas fa-ban me-2"></i> Información de Anulación</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label text-muted small text-uppercase">Anulado Por</label>
                            <div class="h6"><?= $formatValue($model->anulado_por) ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label text-muted small text-uppercase">Fecha de Anulación</label>
                            <div class="h6"><?= $model->anulado_fecha ? Yii::$app->formatter->asDatetime($model->anulado_fecha) : '<span class="text-muted fst-italic">No especificada</span>' ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label text-muted small text-uppercase">Motivo</label>
                            <div class="h6"><?= $formatValue($model->anulado_motivo) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="form-group mt-4 d-flex justify-content-between">
        <?= Html::a(
            '<i class="fas fa-undo me-2"></i> Volver',
            ($model && $model->user_id) ? ['index', 'user_id' => $model->user_id] : ['index'],
            ['class' => 'btn btn-secondary rounded-pill px-4 shadow-sm']
        ) ?>
        <?= Html::submitButton('<i class="fas fa-save me-2"></i> Renovar Contrato', [
            'class' => 'btn btn-success rounded-pill px-4 shadow-sm'
        ]) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<?php
// Pass the minDate to JS so we can validate programmatically
$minDateJs = $minDateRaw;
$js = <<<JS
$(document).ready(function() {
    var dateField = $('#fecha-ini-field');
    var textDisplay = $('#custom-date-text');
    var minDate = '$minDateJs'; // e.g., '2026-11-06'

    function formatDateDisplay(dateStr) {
        var parts = dateStr.split('-');
        if(parts.length === 3) {
            return parts[2] + '/' + parts[1] + '/' + parts[0];
        }
        return dateStr;
    }

    function updateDates() {
        var fechaIni = dateField.val();

        // 1. Strict Validation - Reject ANY date before minDate
        if (fechaIni && fechaIni < minDate) {
            // Force reset to minimum allowed date
            dateField.val(minDate);
            fechaIni = minDate;
            
            // Alert the user about the correction
            alert("⚠️ Fecha inválida.\n\nLa fecha de inicio no puede ser anterior al " + formatDateDisplay(minDate) + " (fecha de vencimiento del contrato anterior).\n\nSe ha ajustado automáticamente a la fecha mínima permitida.");
        }

        if (fechaIni) {
            // 2. Update custom overlay text
            textDisplay.text(formatDateDisplay(fechaIni));

            // 3. Calculate +1 Year for Vencimiento
            var parts = fechaIni.split('-');
            var year = parseInt(parts[0]);
            var month = parseInt(parts[1]) - 1;
            var day = parseInt(parts[2]);
            var fecha = new Date(year, month, day);
            fecha.setFullYear(fecha.getFullYear() + 1);

            var newYear = fecha.getFullYear();
            var newMonth = String(fecha.getMonth() + 1).padStart(2, '0');
            var newDay = String(fecha.getDate()).padStart(2, '0');
            
            var displayDateVen = newDay + '/' + newMonth + '/' + newYear;
            var hiddenVen = newYear + '-' + newMonth + '-' + newDay;

            $('#fecha-ven-display').text(displayDateVen).removeClass('text-muted');
            $('#fecha-ven-hidden').val(hiddenVen);
        } else {
            textDisplay.text('DD/MM/YYYY');
            $('#fecha-ven-display').html('<span class="text-muted font-weight-normal">Se calculará al guardar</span>');
            $('#fecha-ven-hidden').val('');
        }
    }

    // Listen to all possible change events to catch manual typing and calendar selection
    dateField.on('change input blur', updateDates);

    // Initial load check
    if (dateField.val()) {
        updateDates();
    }
});
JS;
$this->registerJs($js);
?>

<style>
    /* Base styling */
    .form-control.bg-light {
        background-color: #f8f9fa !important;
        border: 1px solid #e9ecef;
        color: #495057;
        cursor: default;
    }

    .form-control.bg-light:hover {
        background-color: #f8f9fa !important;
    }

    .badge {
        font-size: 0.9rem;
        padding: 0.5rem 1rem;
    }

    .badge-success {
        background-color: #28a745;
    }

    .badge-danger {
        background-color: #dc3545;
    }

    .badge-warning {
        background-color: #ffc107;
        color: #212529;
    }

    .badge-info {
        background-color: #17a2b8;
    }

    .badge-dark {
        background-color: #343a40;
    }

    .badge-secondary {
        background-color: #6c757d;
    }

    .card {
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .card-header {
        border-radius: 10px 10px 0 0 !important;
        font-weight: 600;
    }

    small.text-muted {
        font-size: 0.8rem;
    }

    .form-label {
        font-size: 0.9rem;
        margin-bottom: 0.25rem;
    }

    .h6 {
        font-size: 1rem;
        font-weight: 500;
        margin-bottom: 0;
    }

    /* Hero Dates Card */
    .hero-dates-card {
        border: none;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1) !important;
    }

    .hero-dates-header {
        background: linear-gradient(135deg, #0078d4 0%, #005a9e 100%);
        border-bottom: 3px solid #004578;
    }

    .hero-dates-icon {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 24px;
        box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.1);
    }

    .hero-label {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: block;
    }

    /* Ghost Overlay Wrapper (Hero) */
    .hero-date-wrapper {
        position: relative;
        width: 100%;
        height: 60px;
        background-color: #ffffff;
        border: 2px solid #0078d4;
        border-radius: 8px;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(0, 120, 212, 0.15);
        cursor: pointer;
    }

    .hero-date-wrapper:focus-within {
        border-color: #005a9e;
        box-shadow: 0 0 0 4px rgba(0, 120, 212, 0.25);
    }

    /* The Native Input */
    .hero-native-input {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border: none;
        background: transparent;
        color: transparent;
        /* Hides the text */
        cursor: pointer;
        z-index: 2;
        padding-left: 20px;
    }

    /* Hide the native calendar icon completely */
    .hero-native-input::-webkit-calendar-picker-indicator {
        opacity: 0;
        width: 100%;
        height: 100%;
        position: absolute;
        top: 0;
        left: 0;
        cursor: pointer;
    }

    .hero-native-input:focus {
        outline: none;
    }

    /* The Custom Text Overlay */
    .hero-text-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        padding: 10px 20px;
        padding-right: 60px;
        /* Prevents text from hiding under the custom icon */
        font-size: 24px;
        font-weight: 800;
        color: #0078d4;
        display: flex;
        align-items: center;
        pointer-events: none;
        z-index: 1;
    }

    /* Custom Calendar Icon */
    .hero-custom-icon {
        position: absolute;
        right: 20px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 24px;
        color: #0078d4;
        pointer-events: none;
        z-index: 3;
    }

    /* Read-Only Result Styling (Hero) */
    .hero-readonly-date {
        height: 60px !important;
        font-size: 24px !important;
        font-weight: 800 !important;
        color: #495057 !important;
        background-color: #f3f2f1 !important;
        border: 2px dashed #ced4da !important;
        border-radius: 8px !important;
        padding: 10px 20px !important;
        cursor: not-allowed !important;
    }

    /* Center Arrow (Hero) */
    .hero-arrow {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background-color: #f3f2f1;
        color: #0078d4;
        font-size: 20px;
        border: 2px solid #e1dfdd;
        flex-shrink: 0;
    }

    @media (max-width: 767.98px) {
        .hero-arrow {
            transform: rotate(90deg);
        }

        .hero-text-overlay,
        .hero-readonly-date {
            font-size: 20px !important;
        }

        .hero-custom-icon {
            font-size: 20px;
        }
    }
</style>