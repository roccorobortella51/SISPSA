<?php

use yii\helpers\Html;
use app\models\Contratos;
use app\components\ContractHelper;

/** @var app\models\UserDatos $model */

$contrato = Contratos::find()
    ->where(['user_id' => $model->id])
    ->orderBy(['id' => SORT_DESC])
    ->one();

$estatusRaw = 'Sin Contrato';
if ($contrato && !empty($contrato->estatus)) {
    $estatusRaw = $contrato->estatus;
}

$estatusInfo = [
    'Activo' => [
        'class' => 'success',
        'icon' => 'fa-check-circle',
        'label' => 'Contrato Activo',
        'desc' => 'El afiliado tiene acceso completo a los servicios médicos.',
    ],
    'Suspendido' => [
        'class' => 'secondary',
        'icon' => 'fa-pause-circle',
        'label' => 'Contrato Suspendido',
        'desc' => 'El contrato está suspendido por cuotas vencidas. Debe regularizarse para reactivar la cobertura.',
    ],
    'Registrado' => [
        'class' => 'primary',
        'icon' => 'fa-clipboard-list',
        'label' => 'Contrato Registrado',
        'desc' => 'El contrato ha sido registrado y está pendiente de activación.',
    ],
    'Anulado' => [
        'class' => 'danger',
        'icon' => 'fa-ban',
        'label' => 'Contrato Anulado',
        'desc' => 'El contrato fue anulado. El afiliado no cuenta con cobertura.',
    ],
    'Vencido' => [
        'class' => 'warning',
        'icon' => 'fa-calendar-times',
        'label' => 'Contrato Vencido',
        'desc' => 'El contrato ha superado su fecha de vigencia sin renovación.',
    ],
    'Pendiente' => [
        'class' => 'info',
        'icon' => 'fa-clock',
        'label' => 'Contrato Pendiente',
        'desc' => 'El contrato está pendiente de aprobación.',
    ],
    'Sin Contrato' => [
        'class' => 'light',
        'icon' => 'fa-file',
        'label' => 'Sin Contrato',
        'desc' => 'Este afiliado no tiene contratos registrados.',
    ],
];
$info = $estatusInfo[$estatusRaw] ?? $estatusInfo['Sin Contrato'];
$pendingPaymentStatus = ContractHelper::getPendingPaymentStatus($model->id);

$cuotasVencidas = 0;
$montoVencido = 0;
if ($contrato) {
    try {
        $cuotasVencidas = (int)\app\models\Cuotas::find()
            ->where(['contrato_id' => $contrato->id, 'estatus' => 'vencida'])
            ->count();
        $montoVencido = (float)\app\models\Cuotas::find()
            ->where(['contrato_id' => $contrato->id, 'estatus' => 'vencida'])
            ->sum('monto_usd') ?: 0;
    } catch (\Exception $e) {
    }
}

$vigenciaTexto = null;
$diasParaVencer = null;
$barPercent = null;
$barClass = 'bg-success';
if ($contrato && $contrato->fecha_ini && $contrato->fecha_ven) {
    try {
        $ini = new \DateTime($contrato->fecha_ini);
        $ven = new \DateTime($contrato->fecha_ven);
        $hoy = new \DateTime();

        $vigenciaTexto = Yii::$app->formatter->asDate($contrato->fecha_ini, 'd/M/Y')
            . ' — '
            . Yii::$app->formatter->asDate($contrato->fecha_ven, 'd/M/Y');

        if ($ven > $hoy) {
            $diasParaVencer = $hoy->diff($ven)->days;
        }

        $totalDays = max(1, $ini->diff($ven)->days);
        $elapsed = max(0, $ini->diff($hoy)->days);
        $barPercent = (int) round(min(100, ($elapsed / $totalDays) * 100));

        if ($diasParaVencer === null) {
            $barClass = 'bg-danger';
        } elseif ($diasParaVencer <= 30) {
            $barClass = 'bg-warning';
        } else {
            $barClass = 'bg-success';
        }
    } catch (\Exception $e) {
    }
}
?>

<!-- ============================================== -->
<!-- Drawer body — every font size is INLINE        -->
<!-- so no external stylesheet can override it      -->
<!-- ============================================== -->
<div class="estatus-drawer-body"
    style="padding: 22px 24px 24px 24px;
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: #323130;
            font-size: 1.5rem;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;">

    <!-- ═════════ HERO ═════════ -->
    <div class="estatus-drawer-hero estatus-<?= Html::encode($info['class']) ?>"
        style="display: flex;
                align-items: center;
                gap: 18px;
                padding: 22px;
                border-radius: 16px;
                margin-bottom: 22px;
                border: 1px solid transparent;
                position: relative;
                overflow: hidden;
                background: <?=
                            $info['class'] === 'success'   ? 'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)' : ($info['class'] === 'secondary' ? 'linear-gradient(135deg, #bdc3c7 0%, #9da5ab 100%)' : ($info['class'] === 'primary'   ? 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)' : ($info['class'] === 'danger'    ? 'linear-gradient(135deg, #ff5858 0%, #f09819 100%)' : ($info['class'] === 'warning'   ? 'linear-gradient(135deg, #f6d365 0%, #fda085 100%)' : ($info['class'] === 'info'      ? 'linear-gradient(135deg, #a1c4fd 0%, #c2e9fb 100%)' :
                                'linear-gradient(135deg, #e0eafc 0%, #cfdef3 100%)'))))) ?>;
                color: <?=
                        $info['class'] === 'success'   ? '#05392a' : ($info['class'] === 'secondary' ? '#212b30' : ($info['class'] === 'primary'   ? '#002c4a' : ($info['class'] === 'danger'    ? '#4a0a0a' : ($info['class'] === 'warning'   ? '#4a2c00' : ($info['class'] === 'info'      ? '#0d3b5c' :
                            '#2b3a55'))))) ?>;">

        <div class="estatus-drawer-hero-icon"
            style="width: 64px;
                    height: 64px;
                    border-radius: 16px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 1.5rem;
                    flex-shrink: 0;
                    background: rgba(255, 255, 255, 0.9);
                    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.1);
                    position: relative;
                    z-index: 1;
                    color: <?=
                            $info['class'] === 'success'   ? '#0a7a4a' : ($info['class'] === 'secondary' ? '#4a5560' : ($info['class'] === 'primary'   ? '#005ea1' : ($info['class'] === 'danger'    ? '#b71c1c' : ($info['class'] === 'warning'   ? '#c46a00' : ($info['class'] === 'info'      ? '#0e6ba8' :
                                '#5b6f99'))))) ?>;">
            <i class="fas <?= Html::encode($info['icon']) ?>"></i>
        </div>

        <div class="estatus-drawer-hero-text"
            style="display: flex; flex-direction: column; gap: 6px; min-width: 0; position: relative; z-index: 1;">
            <span class="estatus-drawer-hero-label"
                style="font-size: 1.5rem; font-weight: 700; letter-spacing: 0.1px; line-height: 1.2;">
                <?= Html::encode($info['label']) ?>
            </span>
            <span class="estatus-drawer-hero-sub"
                style="font-size: 1.5rem; line-height: 1.5; opacity: 0.9;">
                <?= Html::encode($info['desc']) ?>
            </span>
        </div>
    </div>

    <!-- ═════════ AFILIADO ═════════ -->
    <div class="estatus-drawer-section"
        style="margin-bottom: 22px;
                padding: 18px 20px;
                background: #ffffff;
                border: 1px solid #e8e6e3;
                border-radius: 14px;
                box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);">

        <div class="estatus-drawer-section-title"
            style="font-size: 1.5rem;
                    font-weight: 800;
                    text-transform: uppercase;
                    letter-spacing: 1.1px;
                    color: #5b5fc7;
                    margin-bottom: 16px;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    padding-bottom: 12px;
                    border-bottom: 2px solid #eeecff;">
            <i class="fas fa-user-circle" style="font-size: 1.5rem; color: #5b5fc7;"></i>
            <span>Afiliado</span>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 11px 0; border-bottom: 1px dashed #f0efed;">
            <span style="color: #605e5c; font-weight: 500; font-size: 1.5rem;">Nombre</span>
            <span style="color: #201f1e; font-weight: 700; text-align: right; font-size: 1.5rem; word-break: break-word;">
                <?= Html::encode(trim(($model->nombres ?? '') . ' ' . ($model->apellidos ?? ''))) ?>
            </span>
        </div>

        <?php if (!empty($model->cedula)): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 11px 0; border-bottom: 1px dashed #f0efed;">
                <span style="color: #605e5c; font-weight: 500; font-size: 1.5rem;">Cédula</span>
                <span style="color: #201f1e; font-weight: 700; text-align: right; font-size: 1.5rem;">
                    <?= Html::encode($model->tipo_cedula . '-' . $model->cedula) ?>
                </span>
            </div>
        <?php endif; ?>

        <?php if ($model->clinica): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 11px 0; border-bottom: none;">
                <span style="color: #605e5c; font-weight: 500; font-size: 1.5rem;">Clínica</span>
                <span style="color: #201f1e; font-weight: 700; text-align: right; font-size: 1.5rem;">
                    <?= Html::encode($model->clinica->nombre) ?>
                </span>
            </div>
        <?php endif; ?>
    </div>

    <!-- ═════════ CONTRATO ═════════ -->
    <?php if ($contrato): ?>
        <div class="estatus-drawer-section"
            style="margin-bottom: 22px;
                padding: 18px 20px;
                background: #ffffff;
                border: 1px solid #e8e6e3;
                border-radius: 14px;
                box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);">

            <div class="estatus-drawer-section-title"
                style="font-size: 1.5rem;
                    font-weight: 800;
                    text-transform: uppercase;
                    letter-spacing: 1.1px;
                    color: #5b5fc7;
                    margin-bottom: 16px;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    padding-bottom: 12px;
                    border-bottom: 2px solid #eeecff;">
                <i class="fas fa-file-signature" style="font-size: 1.5rem; color: #5b5fc7;"></i>
                <span>Contrato #<?= Html::encode($contrato->id) ?></span>
            </div>

            <?php if (!empty($contrato->nrocontrato)): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 11px 0; border-bottom: 1px dashed #f0efed;">
                    <span style="color: #605e5c; font-weight: 500; font-size: 1.5rem;">Número</span>
                    <span style="text-align: right;">
                        <code style="background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
                             color: #3730a3;
                             padding: 5px 12px;
                             border-radius: 6px;
                             font-size: 1.5rem;
                             font-weight: 700;
                             letter-spacing: 0.3px;"><?= Html::encode($contrato->nrocontrato) ?></code>
                    </span>
                </div>
            <?php endif; ?>

            <?php if ($vigenciaTexto !== null): ?>
                <div style="padding: 12px 0; border-bottom: 1px dashed #f0efed;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px;">
                        <span style="color: #605e5c; font-weight: 500; font-size: 1.5rem;">Vigencia</span>
                        <span style="color: #201f1e; font-weight: 700; text-align: right; font-size: 1.5rem;">
                            <?= Html::encode($vigenciaTexto) ?>
                            <?php if ($diasParaVencer !== null): ?>
                                <small style="color: #a19f9d; font-weight: 500; font-size: 1.5rem; margin-left: 6px;">· <?= $diasParaVencer ?>d</small>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php if ($barPercent !== null): ?>
                        <div style="height: 8px; background: #f0efed; border-radius: 4px; margin-top: 12px; overflow: hidden;">
                            <div style="height: 100%;
                            border-radius: 4px;
                            width: <?= $barPercent ?>%;
                            background: <?=
                                        $barClass === 'bg-success' ? 'linear-gradient(90deg, #43e97b 0%, #38f9d7 100%)' : ($barClass === 'bg-warning' ? 'linear-gradient(90deg, #f6d365 0%, #fda085 100%)' :
                                            'linear-gradient(90deg, #ff5858 0%, #f09819 100%)') ?>;"></div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php elseif (!empty($contrato->fecha_ven)): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 11px 0; border-bottom: 1px dashed #f0efed;">
                    <span style="color: #605e5c; font-weight: 500; font-size: 1.5rem;">Vencimiento</span>
                    <span style="color: #201f1e; font-weight: 700; text-align: right; font-size: 1.5rem;">
                        <?= Yii::$app->formatter->asDate($contrato->fecha_ven, 'd/M/Y') ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (!empty($contrato->monto)): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 11px 0; border-bottom: 1px dashed #f0efed;">
                    <span style="color: #605e5c; font-weight: 500; font-size: 1.5rem;">Monto</span>
                    <span style="color: #201f1e; font-weight: 700; text-align: right; font-size: 1.5rem;">
                        <?= Yii::$app->formatter->asCurrency($contrato->monto, 'USD') ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (!empty($contrato->plan)): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 11px 0; border-bottom: none;">
                    <span style="color: #605e5c; font-weight: 500; font-size: 1.5rem;">Plan</span>
                    <span style="color: #201f1e; font-weight: 700; text-align: right; font-size: 1.5rem;">
                        <?= Html::encode($contrato->plan->nombre ?? '') ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($pendingPaymentStatus && !empty($pendingPaymentStatus['has_pending'])): ?>
        <section class="estatus-drawer-pending-payments" role="status" aria-label="Pagos pendientes de conciliación">
            <div class="estatus-drawer-pending-heading">
                <span class="estatus-drawer-pending-icon"><i class="fas fa-hourglass-half" aria-hidden="true"></i></span>
                <div>
                    <strong>Pagos pendientes de conciliación</strong>
                    <span><?= (int)$pendingPaymentStatus['count'] ?> pago<?= (int)$pendingPaymentStatus['count'] === 1 ? '' : 's' ?> por conciliar</span>
                </div>
            </div>
            <div class="estatus-drawer-pending-total">
                <span>Total recibido pendiente de conciliar</span>
                <strong><?= Yii::$app->formatter->asCurrency((float)$pendingPaymentStatus['total_amount'], 'USD') ?></strong>
            </div>
            <div class="estatus-drawer-payment-list">
                <?php foreach ($pendingPaymentStatus['details'] as $payment): ?>
                    <div class="estatus-drawer-payment">
                        <div class="estatus-drawer-payment-main">
                            <strong><?= Yii::$app->formatter->asCurrency((float)$payment['amount'], 'USD') ?></strong>
                            <span><?= Html::encode($payment['date'] ?: 'Fecha no disponible') ?></span>
                        </div>
                        <div class="estatus-drawer-payment-meta">
                            <?php if (!empty($payment['method'])): ?>
                                <span><?= Html::encode($payment['method']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($payment['reference'])): ?>
                                <span>Ref. <?= Html::encode($payment['reference']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- ═════════ ALERTA ═════════ -->
    <?php if ($cuotasVencidas > 0): ?>
        <div class="estatus-drawer-alert <?= $cuotasVencidas >= 3 ? 'alert-critical' : 'alert-warning' ?>"
            style="display: flex;
                gap: 16px;
                padding: 16px 18px;
                border-radius: 14px;
                margin-bottom: 22px;
                border: 1px solid <?= $cuotasVencidas >= 3 ? '#f0a5aa' : '#f0d68a' ?>;
                align-items: flex-start;
                background: <?=
                            $cuotasVencidas >= 3
                                ? 'linear-gradient(135deg, #fde7e9 0%, #fbd3d6 100%)'
                                : 'linear-gradient(135deg, #fff9e5 0%, #fdeeb8 100%)' ?>;
                color: <?= $cuotasVencidas >= 3 ? '#8e1a22' : '#6b4b00' ?>;">
            <div style="font-size: 1.5rem; flex-shrink: 0; margin-top: 2px; color: <?= $cuotasVencidas >= 3 ? '#c50f1f' : '#c19c00' ?>;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div style="display: flex; flex-direction: column; gap: 5px; font-size: 1.5rem; line-height: 1.5;">
                <strong style="font-weight: 800; font-size: 1.5rem;">
                    <?= (int)$cuotasVencidas ?> cuota<?= $cuotasVencidas == 1 ? '' : 's' ?> vencida<?= $cuotasVencidas == 1 ? '' : 's' ?>
                </strong>
                <?php if ($montoVencido > 0): ?>
                    <span>Monto total: <?= Yii::$app->formatter->asCurrency($montoVencido, 'USD') ?></span>
                <?php endif; ?>
                <?php if ($cuotasVencidas >= 3): ?>
                    <em style="font-style: normal; font-weight: 700;">Estado crítico — requiere atención inmediata</em>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ═════════ ACCIONES ═════════ -->
    <div class="estatus-drawer-actions" style="padding: 18px 0 4px 0; text-align: center; border-top: 1px solid #eeecff; margin-top: 6px;">
        <div style="display: inline-block;
                    font-size: 1.5rem;
                    font-weight: 800;
                    text-transform: uppercase;
                    letter-spacing: 1.4px;
                    color: #8a8886;
                    margin-bottom: 14px;">Ver</div>

        <div style="display: flex; justify-content: center; align-items: stretch; gap: 12px;">
            <a href="<?= \yii\helpers\Url::to(['/contratos/index-list', 'user_id' => $model->id]) ?>"
                data-pjax="0"
                class="drawer-action-contracts"
                style="flex: 1 1 0;
                      display: inline-flex;
                      flex-direction: column;
                      align-items: center;
                      justify-content: center;
                      gap: 8px;
                      padding: 16px 10px;
                      border-radius: 12px;
                      font-size: 1.5rem;
                      font-weight: 700;
                      text-decoration: none;
                      background: linear-gradient(135deg, #d95353 0%, #e35a5a 100%);
                      color: #ffffff !important;
                      box-shadow: 0 4px 12px rgb(239, 115, 115);
                      border: 1.5px solid transparent;">
                <i class="fas fa-file-contract" style="font-size: 1.5rem;"></i>
                <span>Contratos</span>
            </a>

            <a href="<?= \yii\helpers\Url::to(['/contratos/index', 'user_id' => $model->id]) ?>"
                data-pjax="0"
                class="drawer-action-payments"
                style="flex: 1 1 0;
                      display: inline-flex;
                      flex-direction: column;
                      align-items: center;
                      justify-content: center;
                      gap: 8px;
                      padding: 16px 10px;
                      border-radius: 12px;
                      font-size: 1.5rem;
                      font-weight: 700;
                      text-decoration: none;
                      background: #51f277;
                      color: #0078d4;
                      border: 1.5px solid #0078d4;">
                <i class="fas fa-file-invoice-dollar" style="font-size: 1.5rem;"></i>
                <span>Pagos</span>
            </a>

            <a href="<?= \yii\helpers\Url::to(['view', 'id' => $model->id]) ?>"
                data-pjax="0"
                class="drawer-action-affiliate"
                style="flex: 1 1 0;
                      display: inline-flex;
                      flex-direction: column;
                      align-items: center;
                      justify-content: center;
                      gap: 8px;
                      padding: 16px 10px;
                      border-radius: 12px;
                      font-size: 1.5rem;
                      font-weight: 700;
                      text-decoration: none;
                      background: #eac49e;
                      color: #605e5c;
                      border: 1.5px solid #e8e6e3;">
                <i class="fas fa-user-circle" style="font-size: 1.5rem;"></i>
                <span>Afiliado</span>
            </a>
        </div>
    </div>

</div>