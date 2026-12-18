<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\Contratos $source */
/** @var array $planOptions */
/** @var array $formValues */
/** @var string|null $errorMessage */

$this->title = 'Cambiar plan';
$affiliate = $source->user;
$affiliateName = $affiliate ? trim($affiliate->nombres . ' ' . $affiliate->apellidos) : 'No disponible';
$currentPlan = $source->plan ? $source->plan->nombre : 'Sin plan';
?>

<div class="change-plan-page">
    <div class="change-plan-header">
        <div class="change-plan-title-block">
            <span class="change-plan-kicker">Contratos</span>
            <h1><?= Html::encode($this->title) ?></h1>
            <p>Contrato n.º <?= Html::encode($source->id) ?></p>
        </div>
        <?= Html::a(
            '<i class="fas fa-arrow-left mr-2" aria-hidden="true"></i>Volver',
            ['index-list', 'user_id' => $source->user_id],
            ['class' => 'change-plan-back']
        ) ?>
    </div>

    <?php if ($errorMessage): ?>
        <div class="change-plan-alert change-plan-alert-error" role="alert">
            <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
            <div><?= Html::encode($errorMessage) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!$planOptions): ?>
        <div class="change-plan-alert change-plan-alert-warning" role="alert">
            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
            <div>No hay otros planes activos disponibles para la clínica de este contrato.</div>
        </div>
    <?php else: ?>
        <div class="change-plan-layout">
            <aside class="change-plan-summary" aria-label="Resumen del contrato">
                <div class="change-plan-summary-heading">
                    <span class="change-plan-summary-icon">
                        <i class="fas fa-file-contract" aria-hidden="true"></i>
                    </span>
                    <div>
                        <span>Contrato seleccionado</span>
                        <strong>#<?= Html::encode($source->id) ?></strong>
                    </div>
                </div>
                <dl>
                    <div>
                        <dt>Afiliado</dt>
                        <dd><?= Html::encode($affiliateName) ?></dd>
                    </div>
                    <div>
                        <dt>Plan actual</dt>
                        <dd><?= Html::encode($currentPlan) ?></dd>
                    </div>
                </dl>
            </aside>

            <section class="change-plan-form-card" aria-labelledby="change-plan-form-title">
                <div class="change-plan-form-heading">
                    <h2 id="change-plan-form-title">Detalles del nuevo plan</h2>
                    <p>Seleccione el plan y configure las fechas del nuevo contrato.</p>
                </div>

                <?= Html::beginForm(Url::to(['change-plan', 'id' => $source->id]), 'post') ?>
                <div class="change-plan-field">
                    <label for="change-plan-id">Nuevo plan <span aria-hidden="true">*</span></label>
                    <?= Html::dropDownList('plan_id', $formValues['plan_id'], $planOptions, [
                        'id' => 'change-plan-id',
                        'class' => 'change-plan-control',
                        'required' => true,
                    ]) ?>
                </div>
                <div class="change-plan-date-grid">
                    <div class="change-plan-field">
                        <label for="change-plan-start">Fecha de inicio <span aria-hidden="true">*</span></label>
                        <?= Html::input('date', 'fecha_ini', $formValues['fecha_ini'], [
                            'id' => 'change-plan-start',
                            'class' => 'change-plan-control',
                            'required' => true,
                        ]) ?>
                    </div>
                    <div class="change-plan-field">
                        <label for="change-plan-end">Fecha de vencimiento <span aria-hidden="true">*</span></label>
                        <?= Html::input('date', 'fecha_ven', $formValues['fecha_ven'], [
                            'id' => 'change-plan-end',
                            'class' => 'change-plan-control',
                            'required' => true,
                            'readonly' => true,
                            'aria-readonly' => 'true',
                            'tabindex' => '-1',
                        ]) ?>
                    </div>
                </div>

                <div class="change-plan-note">
                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                    <p>
                        Al confirmar, el contrato actual será anulado y se conservarán las cuotas pagadas.
                        Se creará un contrato nuevo con el plan y las fechas seleccionados.
                    </p>
                </div>

                <div class="change-plan-actions">
                    <?= Html::a('Cancelar', ['index-list', 'user_id' => $source->user_id], ['class' => 'change-plan-cancel']) ?>
                    <?= Html::submitButton('<i class="fas fa-exchange-alt mr-1"></i> Confirmar cambio de plan', [
                        'class' => 'change-plan-submit',
                        'data' => ['confirm' => '¿Confirma anular el contrato actual y crear el nuevo contrato?'],
                    ]) ?>
                </div>
                <?= Html::endForm() ?>
            </section>
        </div>
    <?php endif; ?>
</div>

<?php
$this->registerCss(<<<CSS
.change-plan-page {
    max-width: 1120px;
    margin: 0 auto;
    padding: 28px 16px 48px;
    color: #323130;
    font-family: "Segoe UI", SegoeUI, "Helvetica Neue", Helvetica, Arial, sans-serif;
}
.change-plan-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    padding: 22px 24px;
    margin-bottom: 20px;
    background: #fff;
    border: 1px solid #edebe9;
    border-top: 4px solid #0078d4;
    border-radius: 2px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}
.change-plan-title-block h1 {
    margin: 2px 0 4px;
    color: #201f1e;
    font-size: 28px;
    font-weight: 600;
    line-height: 1.2;
}
.change-plan-title-block p {
    margin: 0;
    color: #605e5c;
    font-size: 14px;
}
.change-plan-kicker {
    color: #0078d4;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}
.change-plan-back,
.change-plan-back:hover,
.change-plan-back:focus {
    display: inline-flex;
    align-items: center;
    min-height: 36px;
    padding: 7px 14px;
    color: #323130;
    background: #fff;
    border: 1px solid #8a8886;
    border-radius: 2px;
    text-decoration: none;
}
.change-plan-back:hover {
    background: #f3f2f1;
}
.change-plan-layout {
    display: grid;
    grid-template-columns: 280px minmax(0, 1fr);
    gap: 20px;
    align-items: start;
}
.change-plan-summary,
.change-plan-form-card {
    background: #fff;
    border: 1px solid #edebe9;
    border-radius: 2px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}
.change-plan-summary {
    padding: 20px;
}
.change-plan-summary-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 16px;
    border-bottom: 1px solid #edebe9;
}
.change-plan-summary-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    flex: 0 0 40px;
    color: #fff;
    background: #0078d4;
    border-radius: 2px;
}
.change-plan-summary-heading span:not(.change-plan-summary-icon) {
    display: block;
    color: #605e5c;
    font-size: 12px;
}
.change-plan-summary-heading strong {
    display: block;
    margin-top: 2px;
    color: #201f1e;
    font-size: 18px;
}
.change-plan-summary dl {
    margin: 16px 0 0;
}
.change-plan-summary dl div + div {
    margin-top: 16px;
}
.change-plan-summary dt {
    color: #605e5c;
    font-size: 12px;
    font-weight: 600;
}
.change-plan-summary dd {
    margin: 4px 0 0;
    color: #201f1e;
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
}
.change-plan-form-card {
    padding: 24px;
}
.change-plan-form-heading {
    padding-bottom: 16px;
    margin-bottom: 20px;
    border-bottom: 1px solid #edebe9;
}
.change-plan-form-heading h2 {
    margin: 0 0 4px;
    color: #201f1e;
    font-size: 20px;
    font-weight: 600;
}
.change-plan-form-heading p {
    margin: 0;
    color: #605e5c;
    font-size: 14px;
}
.change-plan-field {
    margin-bottom: 18px;
}
.change-plan-field label {
    display: block;
    margin-bottom: 6px;
    color: #323130;
    font-size: 14px;
    font-weight: 600;
}
.change-plan-field label span {
    color: #a80000;
}
.change-plan-control {
    width: 100%;
    height: 42px;
    padding: 8px 10px;
    color: #323130;
    background: #fff;
    border: 1px solid #8a8886;
    border-radius: 2px;
    font-family: inherit;
    font-size: 14px;
    outline: none;
}
.change-plan-control:hover {
    border-color: #323130;
}
.change-plan-control:focus {
    border-color: #0078d4;
    box-shadow: inset 0 0 0 1px #0078d4;
}
.change-plan-control[readonly] {
    color: #605e5c;
    background: #f3f2f1;
    border-color: #c8c6c4;
    cursor: default;
}
.change-plan-date-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.change-plan-note {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 14px;
    margin: 2px 0 20px;
    color: #323130;
    background: #f3f9fd;
    border-left: 3px solid #0078d4;
}
.change-plan-note i {
    margin-top: 3px;
    color: #0078d4;
}
.change-plan-note p {
    margin: 0;
    font-size: 13px;
    line-height: 1.5;
}
.change-plan-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 18px;
    border-top: 1px solid #edebe9;
}
.change-plan-cancel,
.change-plan-cancel:hover,
.change-plan-cancel:focus,
.change-plan-submit {
    min-height: 38px;
    padding: 8px 16px;
    border-radius: 2px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    line-height: 20px;
    text-decoration: none;
}
.change-plan-cancel,
.change-plan-cancel:hover,
.change-plan-cancel:focus {
    color: #323130;
    background: #fff;
    border: 1px solid #8a8886;
}
.change-plan-cancel:hover {
    background: #f3f2f1;
}
.change-plan-submit {
    color: #fff;
    background: #0078d4;
    border: 1px solid #0078d4;
    cursor: pointer;
}
.change-plan-submit:hover {
    background: #106ebe;
    border-color: #106ebe;
}
.change-plan-submit:focus {
    outline: 2px solid #201f1e;
    outline-offset: 2px;
}
.change-plan-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 14px 16px;
    margin-bottom: 20px;
    border: 1px solid;
    border-radius: 2px;
    font-size: 14px;
}
.change-plan-alert i {
    margin-top: 2px;
}
.change-plan-alert-error {
    color: #a80000;
    background: #fde7e9;
    border-color: #a80000;
}
.change-plan-alert-warning {
    color: #8a4b00;
    background: #fff4ce;
    border-color: #ffb900;
}
@media (max-width: 767.98px) {
    .change-plan-page {
        padding: 16px 10px 32px;
    }
    .change-plan-header {
        align-items: stretch;
        flex-direction: column;
        padding: 18px;
    }
    .change-plan-back {
        justify-content: center;
    }
    .change-plan-layout,
    .change-plan-date-grid {
        grid-template-columns: 1fr;
    }
    .change-plan-form-card {
        padding: 18px;
    }
    .change-plan-actions {
        flex-direction: column-reverse;
    }
    .change-plan-cancel,
    .change-plan-submit {
        justify-content: center;
        width: 100%;
        text-align: center;
    }
}
CSS);
$this->registerJs(<<<JS
(function () {
    var startInput = document.getElementById('change-plan-start');
    var endInput = document.getElementById('change-plan-end');

    if (!startInput || !endInput) {
        return;
    }

    function updateEndDate() {
        if (!startInput.value) {
            endInput.value = '';
            return;
        }

        var parts = startInput.value.split('-').map(Number);
        if (parts.length !== 3) {
            return;
        }

        var targetYear = parts[0] + 1;
        var targetMonth = parts[1];
        var daysInTargetMonth = new Date(Date.UTC(targetYear, targetMonth, 0)).getUTCDate();
        var targetDay = Math.min(parts[2], daysInTargetMonth);
        var endDate = new Date(Date.UTC(targetYear, targetMonth - 1, targetDay));
        endDate.setUTCDate(endDate.getUTCDate() - 1);

        var year = endDate.getUTCFullYear();
        var month = String(endDate.getUTCMonth() + 1).padStart(2, '0');
        var day = String(endDate.getUTCDate()).padStart(2, '0');
        endInput.value = year + '-' + month + '-' + day;
    }

    startInput.addEventListener('change', updateEndDate);
    updateEndDate();
})();
JS);
?>
