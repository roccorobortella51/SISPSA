<?php

use yii\helpers\Html;
use yii\helpers\Url;
use app\models\Cuotas;
use app\models\Contratos;

// Register jQuery and Bootstrap 4 assets
\yii\web\JqueryAsset::register($this);
\yii\bootstrap4\BootstrapAsset::register($this);
\yii\bootstrap4\BootstrapPluginAsset::register($this);

$this->title = 'Contratos';
$dataProvider = isset($dataProvider) ? $dataProvider : (isset($contratosDataProvider) ? $contratosDataProvider : null);

?>

<?php $afiliado_datos = (isset($afiliado) && is_object($afiliado)) ? $afiliado->nombres . ' ' . $afiliado->apellidos . " " . $afiliado->tipo_cedula . ' ' . $afiliado->cedula : ''; ?>

<div class="view-main-container">
    <!-- Header with Page Title and User Info -->
    <div class="card mb-4 border-primary">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
            <div>
                <h2 class="mb-0 font-weight-bold">
                    <i class="fas fa-file-contract mr-2"></i><?= Html::encode($this->title) ?>
                </h2>
            </div>
            <div class="d-flex">
                <?php if (isset($searchModel) && $searchModel->estatus === 'Anulado'): ?>
                    <?= Html::a(
                        '<i class="fas fa-plus mr-2"></i> Nuevo Contrato',
                        ['create'],
                        [
                            'class' => 'btn btn-light btn-sm mr-2',
                            'data-toggle' => 'tooltip',
                            'title' => 'Crear un nuevo contrato para este afiliado'
                        ]
                    ) ?>
                <?php endif; ?>

                <?= Html::a(
                    '<i class="fas fa-undo-alt mr-2"></i> Volver',
                    Url::to(['user-datos/view', 'id' => (is_object($afiliado) ? $afiliado->id : '')]),
                    [
                        'class' => 'btn btn-light btn-sm',
                        'data-toggle' => 'tooltip',
                        'title' => 'Volver al perfil del afiliado'
                    ]
                ); ?>
            </div>
        </div>
        <?php if ($afiliado_datos && $dataProvider): ?>
            <div class="card-body bg-light py-3">
                <div class="row align-items-center">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary text-white rounded-circle p-3 mr-3" data-toggle="tooltip" title="Afiliado titular del contrato">
                                <i class="fas fa-user fa-lg"></i>
                            </div>
                            <div>
                                <label class="text-muted small d-block mb-1">Afiliado</label>
                                <div class="font-weight-bold text-dark h5 mb-0"
                                    data-toggle="tooltip"
                                    title="<strong>Afiliado:</strong> <?= Html::encode($afiliado_datos) ?>"
                                    style="cursor: help;">
                                    <?= $afiliado_datos ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3 mb-md-0">
                        <div class="text-center">
                            <div class="text-muted small mb-1">Total Contratos</div>
                            <div class="font-weight-bold text-primary display-4"
                                data-toggle="tooltip"
                                title="<strong>Total de Contratos:</strong> <?= $dataProvider ? $dataProvider->getTotalCount() : 0 ?> contrato(s) registrado(s) para este afiliado"
                                style="cursor: help;">
                                <?= $dataProvider ? $dataProvider->getTotalCount() : 0 ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <div class="text-muted small mb-1">Contratos Activos</div>
                            <div class="font-weight-bold text-success display-4"
                                data-toggle="tooltip"
                                title="<strong>Contratos Activos:</strong> Contratos actualmente vigentes con cobertura activa"
                                style="cursor: help;">
                                <?php
                                $activeCount = 0;
                                foreach ($dataProvider->getModels() as $model) {
                                    if ($model->estatus === 'Activo') {
                                        $activeCount++;
                                    }
                                }
                                echo $activeCount;
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Contracts List -->
    <?php if ($dataProvider && $dataProvider->getTotalCount() > 0): ?>
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="text-dark mb-0">
                    <i class="fas fa-list mr-2 text-primary"></i>Lista de Contratos
                    <span class="badge badge-primary ml-2"><?= $dataProvider->getTotalCount() ?> registros</span>
                </h4>
                <small class="text-muted">
                    <i class="fas fa-info-circle mr-1"></i>
                    Haga clic en cualquier contrato para ver los detalles del mismo
                </small>
            </div>
        </div>

        <?php foreach ($dataProvider->getModels() as $index => $model): ?>
            <?php
            // Calculate chronological order number (1 to N)
            $rowOffset = $dataProvider->pagination ? $dataProvider->pagination->getOffset() : 0;
            $rowNumber = $rowOffset + $index + 1;

            $pagosDelContrato = $model->getPagosDelContrato()->orderBy(['fecha_pago' => SORT_ASC])->all();
            $totalPagado = 0;
            $totalPagos = count($pagosDelContrato);
            $lastPaymentDate = null;

            foreach ($pagosDelContrato as $pago) {
                $totalPagado += floatval($pago->monto_pagado);
                if (!$lastPaymentDate || strtotime($pago->fecha_pago) > strtotime($lastPaymentDate)) {
                    $lastPaymentDate = $pago->fecha_pago;
                }
            }

            $remainingDays = null;
            $remainingStatus = '';
            $remainingColor = '';
            if ($model->fecha_ven) {
                $today = new DateTime();
                $endDate = new DateTime($model->fecha_ven);
                if ($today < $endDate) {
                    $remainingDays = $today->diff($endDate)->days;
                    $remainingStatus = 'días restantes';
                    $remainingColor = '#28a745';
                } elseif ($today > $endDate) {
                    $remainingDays = $endDate->diff($today)->days;
                    $remainingStatus = 'días vencido';
                    $remainingColor = '#dc3545';
                } else {
                    $remainingDays = 0;
                    $remainingStatus = 'finaliza hoy';
                    $remainingColor = '#ffc107';
                }
            }

            $periodoInfo = Yii::$app->formatter->asDate($model->fecha_ini, 'php:d/m/Y');
            if ($model->fecha_ven) {
                $periodoInfo .= ' - ' . Yii::$app->formatter->asDate($model->fecha_ven, 'php:d/m/Y');
            } else {
                $periodoInfo .= ' - Sin fecha de vencimiento';
            }

            $status = $model->estatus ?: 'Registrado';
            $statusIcons = [
                'Registrado' => '📋',
                'Activo' => '✅',
                'Anulado' => '❌',
                'Vencido' => '⏰',
                'Pendiente' => '⏳',
                'suspendido' => '⏸️',
            ];
            $icon = $statusIcons[$status] ?? '';

            $statusTooltipMsg = '<strong>Estatus del Contrato:</strong> ' . $status;
            if ($status === 'Activo') $statusTooltipMsg .= '<br>✅ El afiliado tiene cobertura completa';
            if ($status === 'suspendido') $statusTooltipMsg .= '<br>⏸️ Contrato suspendido por cuotas vencidas';
            if ($status === 'Anulado') $statusTooltipMsg .= '<br>❌ Contrato cancelado permanentemente';
            if ($status === 'Vencido') $statusTooltipMsg .= '<br>⏰ El contrato ha expirado';
            if ($status === 'Registrado') $statusTooltipMsg .= '<br>📋 Contrato registrado pero aún no activo';
            if ($status === 'Pendiente') $statusTooltipMsg .= '<br>⏳ Contrato pendiente de aprobación';

            $pendingCuotasCount = Cuotas::find()
                ->where(['contrato_id' => $model->id, 'estatus' => 'pendiente'])
                ->count();
            ?>

            <?php
            // ================================================================
            // RENEWAL / STATE COMPUTATION
            // ================================================================
            $daysLeftCard = $model->daysUntilExpiry();
            $isAnnuledCard = $model->estatus === Contratos::STATUS_ANULADO;

            // Replacement = a newer contract for the same affiliate whose
            // coverage has already started and is not annulled.
            $replacement = $isAnnuledCard ? null : $model->getActiveReplacementContract();

            // Strips: only when NOT annulled and there is no active replacement.
            $showWindowStrip = !$isAnnuledCard
                && $replacement === null
                && $daysLeftCard !== null
                && $daysLeftCard >= 0
                && $daysLeftCard <= Contratos::RENEWAL_WINDOW_DAYS;

            $showExpiredStrip = !$isAnnuledCard
                && $replacement === null
                && $daysLeftCard !== null
                && $daysLeftCard < 0;

            $showRenewedStrip = $replacement !== null;

            // NEUTRAL BORDER COLOR
            $borderColor = '#0078d4'; // Microsoft Blue for everyone
            ?>
            <!-- Contract Card -->
            <div class="card contract-card mb-3 shadow-sm border-0" style="border-radius: 10px; overflow: hidden; transition: all 0.3s ease; border-left: 4px solid #0078d4;">
                <div class="card-header bg-primary text-white py-1 px-3"
                    style="cursor: pointer; border-bottom: 0;" data-toggle="collapse"
                    data-target="#contractDetails<?= $model->id ?>"
                    aria-expanded="false"
                    aria-controls="contractDetails<?= $model->id ?>"
                    title="Haga clic para expandir o contraer los detalles del contrato">

                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center" style="gap: 12px;">
                            <div class="mr-2">
                                <div class="bg-white rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; box-shadow: 0 2px 6px rgba(0,0,0,0.12);">
                                    <i class="fas fa-chevron-down contract-toggle-icon text-primary" style="font-size: 14px;"></i>
                                </div>
                            </div>

                            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                <div class="d-flex align-items-center">
                                    <div>
                                        <div class="text-white-80 small font-weight-medium" style="opacity: 0.7; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px;">Contrato</div>
                                        <h6 class="mb-0 font-weight-bold text-white" style="font-size: 20px; letter-spacing: 0.3px; line-height: 1.2;">
                                            #<?= $rowNumber ?>
                                        </h6>
                                        <div class="text-white-50 small" style="font-size: 11px; opacity: 0.8;">
                                            ID: <?= $model->id ?>
                                        </div>
                                    </div>
                                </div>

                                <div style="width: 1px; height: 30px; background: rgba(255,255,255,0.2);"></div>

                                <div class="status-badge">
                                    <?php
                                    $badgeClasses = [
                                        'Registrado' => 'badge-info',
                                        'Activo' => 'badge-success',
                                        'Anulado' => 'badge-danger',
                                        'Vencido' => 'badge-warning',
                                        'Pendiente' => 'badge-primary',
                                        'suspendido' => 'badge-secondary',
                                    ];
                                    $class = $badgeClasses[$status] ?? 'badge-light';
                                    ?>
                                    <span class="badge <?= $class ?> font-weight-bold text-white px-3 py-1 status-blink"
                                        data-toggle="tooltip"
                                        title="<?= $statusTooltipMsg ?>"
                                        style="border-radius: 14px; font-size: 16px; text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 12px rgba(0,0,0,0.25); animation: blinkStatus 1.5s ease-in-out infinite; cursor: help;">
                                        <?= $icon ?> <?= $status ?>
                                    </span>
                                </div>

                                <div style="width: 1px; height: 30px; background: rgba(255,255,255,0.2);"></div>

                                <?php if ($model->nrocontrato): ?>
                                    <div class="d-flex align-items-center">
                                        <span class="badge px-3 py-1"
                                            data-toggle="tooltip"
                                            title="<strong>N° de Contrato:</strong> <?= Html::encode($model->nrocontrato) ?>"
                                            style="border-radius: 14px; font-size: 11px; color: #495057; background: rgba(255,255,255,0.9); display: inline-flex; align-items: center; gap: 4px; border: 1px solid rgba(255,255,255,0.2); box-shadow: 0 2px 4px rgba(0,0,0,0.05); cursor: help;">
                                            <i class="fas fa-hashtag" style="font-size: 10px; color: #6c757d;"></i>
                                            <?= $model->nrocontrato ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php
                        $cuotasDelContratoForBalance = Cuotas::find()->where(['contrato_id' => $model->id])->all();
                        $montoTotalCuotas = 0;
                        $montoPagadoCuotas = 0;
                        foreach ($cuotasDelContratoForBalance as $c) {
                            $montoTotalCuotas += $c->monto ?: 0;
                            if ($c->estatus === 'pagada') {
                                $montoPagadoCuotas += $c->monto ?: 0;
                            }
                        }
                        $saldoPendienteCuotas = $montoTotalCuotas - $montoPagadoCuotas;
                        $balanceColor = $saldoPendienteCuotas > 0 ? '#ffc107' : ($saldoPendienteCuotas < 0 ? '#dc3545' : '#28a745');
                        ?>
                        <div class="d-flex align-items-center" style="gap: 20px;">
                            <div class="text-right">
                                <div class="text-white-80 small font-weight-medium" style="opacity: 0.7; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <i class="fas fa-dollar-sign mr-1" style="font-size: 8px;"></i> Monto Total
                                </div>
                                <div class="font-weight-bold text-white"
                                    data-toggle="tooltip"
                                    title="<strong>Monto Total:</strong> Valor total del contrato: <?= $model->monto ? Yii::$app->formatter->asCurrency($model->monto, 'USD') : 'N/A' ?>"
                                    style="font-size: 17px; cursor: help;">
                                    <?= $model->monto ? Yii::$app->formatter->asCurrency($model->monto, 'USD') : 'N/A' ?>
                                </div>
                            </div>

                            <div style="width: 1px; height: 30px; background: rgba(255,255,255,0.2);"></div>

                            <div class="text-right">
                                <div class="text-white-80 small font-weight-medium" style="opacity: 0.7; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <i class="fas fa-receipt mr-1" style="font-size: 8px;"></i> Pagos
                                </div>
                                <div class="font-weight-bold text-white"
                                    data-toggle="tooltip"
                                    title="<strong>Pagos:</strong> <?= $totalPagos ?> pago(s) registrado(s) para este contrato"
                                    style="font-size: 17px; cursor: help;">
                                    <?= $totalPagos ?>
                                </div>
                            </div>

                            <div style="width: 1px; height: 30px; background: rgba(255,255,255,0.2);"></div>

                            <div class="text-right">
                                <div class="text-white-80 small font-weight-medium" style="opacity: 0.7; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <i class="fas fa-check-circle mr-1" style="font-size: 8px;"></i> Pagado
                                </div>
                                <div class="font-weight-bold text-white"
                                    data-toggle="tooltip"
                                    title="<strong>Total Pagado:</strong> <?= Yii::$app->formatter->asCurrency($montoPagadoCuotas, 'USD') ?> pagado hasta la fecha"
                                    style="font-size: 17px; color: #28a745; cursor: help;">
                                    <?= Yii::$app->formatter->asCurrency($montoPagadoCuotas, 'USD') ?>
                                </div>
                            </div>

                            <div style="width: 1px; height: 30px; background: rgba(255,255,255,0.2);"></div>

                            <div class="text-right">
                                <div class="text-white-80 small font-weight-medium" style="opacity: 0.7; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <i class="fas fa-balance-scale mr-1" style="font-size: 8px;"></i> Saldo
                                </div>
                                <div class="font-weight-bold"
                                    data-toggle="tooltip"
                                    title="<strong>Saldo Pendiente:</strong> <?= Yii::$app->formatter->asCurrency($saldoPendienteCuotas, 'USD') ?> <?= $saldoPendienteCuotas > 0 ? 'pendiente(s) de pago' : ($saldoPendienteCuotas == 0 ? '✓ Al día' : 'a favor') ?>"
                                    style="font-size: 17px; color: <?= $balanceColor ?>; cursor: help;">
                                    <?= Yii::$app->formatter->asCurrency($saldoPendienteCuotas, 'USD') ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php
                // ================================================================
                // EXPIRY / RENEWAL STRIP — rendered BETWEEN the card header and
                // the collapsible body, so it is visible even when collapsed.
                // Three states: renewed (green), window (amber), expired (red).
                // ================================================================
                ?>
                <?php if ($showRenewedStrip): ?>
                    <div class="d-flex align-items-center px-3 py-2"
                        style="background:#e8f5e9; border-left:4px solid #2e7d32; border-top:1px solid rgba(0,0,0,0.05);">
                        <i class="fas fa-check-circle mr-2" style="color:#2e7d32; font-size:15px;"></i>
                        <div style="font-size:12px; color:#1b5e20; line-height:1.4;">
                            <strong>Este contrato fue renovado.</strong>
                            La cobertura activa está en el contrato
                            <a href="<?= Url::to(['view', 'id' => $replacement->id]) ?>"
                                style="color:#1b5e20; font-weight:700; text-decoration:underline;">
                                #<?= (int)$replacement->id ?>
                            </a>
                            <?php if ($replacement->nrocontrato): ?>
                                (<?= Html::encode($replacement->nrocontrato) ?>)
                            <?php endif; ?>
                            — vigente del
                            <strong><?= Yii::$app->formatter->asDate($replacement->fecha_ini, 'php:d/m/Y') ?></strong>
                            al
                            <strong><?= $replacement->fecha_ven ? Yii::$app->formatter->asDate($replacement->fecha_ven, 'php:d/m/Y') : 'indefinido' ?></strong>.
                        </div>
                    </div>
                <?php elseif ($showWindowStrip): ?>
                    <div class="d-flex align-items-center px-3 py-2"
                        style="background:#fff8e1; border-left:4px solid #ffb900; border-top:1px solid rgba(0,0,0,0.05);">
                        <i class="fas fa-hourglass-half mr-2" style="color:#e0a800; font-size:15px;"></i>
                        <div style="font-size:12px; color:#5d4037; line-height:1.4;">
                            <strong>Este contrato vence en <?= (int)$daysLeftCard ?> día<?= $daysLeftCard === 1 ? '' : 's' ?>.</strong>
                            Puede generar un nuevo contrato ahora por adelantado —
                            la nueva cobertura comenzará el
                            <strong><?= Yii::$app->formatter->asDate($model->getRenewalStartDate(), 'php:d/m/Y') ?></strong>,
                            sin interrupción.
                        </div>
                    </div>
                <?php elseif ($showExpiredStrip): ?>
                    <div class="d-flex align-items-center px-3 py-2"
                        style="background:#ffebee; border-left:4px solid #d32f2f; border-top:1px solid rgba(0,0,0,0.05);">
                        <i class="fas fa-exclamation-circle mr-2" style="color:#c62828; font-size:15px;"></i>
                        <div style="font-size:12px; color:#b71c1c; line-height:1.4;">
                            <strong>Este contrato está vencido hace <?= (int)abs($daysLeftCard) ?> día<?= abs($daysLeftCard) === 1 ? '' : 's' ?>.</strong>
                            Genere un nuevo contrato para restablecer la cobertura.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Contract Details (Collapsible) -->
                <div id="contractDetails<?= $model->id ?>" class="collapse">
                    <div class="card-body pt-3 pb-3" style="background: #fafbfc; padding: 12px 16px !important;">
                        <!-- Contract Summary Cards -->
                        <div class="row mb-3" style="margin: 0 -4px;">
                            <!-- Card 1: PLAN -->
                            <div class="col-md-3 mb-2" style="padding: 0 4px;">
                                <div class="card border-0 h-100 shadow-lg" style="border-radius: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; position: relative; overflow: hidden;">
                                    <div style="position: absolute; top: -30px; right: -30px; width: 80px; height: 80px; background: rgba(255,255,255,0.05); border-radius: 50%;"></div>
                                    <div style="position: absolute; bottom: -40px; left: -40px; width: 100px; height: 100px; background: rgba(255,255,255,0.03); border-radius: 50%;"></div>
                                    <div class="card-body py-3 px-3" style="padding: 12px 16px !important; position: relative; z-index: 1;">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; flex-shrink: 0; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                                                <i class="fas fa-tag" style="color: #667eea; font-size: 20px;"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 ml-2 font-weight-bold" style="font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Plan</h6>
                                            </div>
                                        </div>
                                        <div class="pl-2">
                                            <div class="font-weight-bold"
                                                data-toggle="tooltip"
                                                title="<strong>Plan:</strong> <?= $model->plan ? Html::encode($model->plan->nombre) : 'N/A' ?>"
                                                style="font-size: 22px; color: #ffffff; text-shadow: 0 2px 4px rgba(0,0,0,0.1); cursor: help;">
                                                <?= $model->plan ? $model->plan->nombre : 'N/A' ?>
                                            </div>
                                            <?php if ($model->clinica): ?>
                                                <div style="font-size: 13px; opacity: 0.9; color: rgba(255,255,255,0.9); margin-top: 2px;"
                                                    data-toggle="tooltip"
                                                    title="<strong>Clínica:</strong> <?= Html::encode($model->clinica->nombre) ?>">
                                                    <i class="fas fa-hospital mr-1" style="font-size: 11px;"></i> <?= $model->clinica->nombre ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($model->plan): ?>
                                                <div class="d-flex justify-content-between align-items-center mt-2" style="background: rgba(255,255,255,0.12); border-radius: 8px; padding: 6px 12px;">
                                                    <span style="font-size: 14px; color: #ffffff; opacity: 0.95; font-weight: 500;">
                                                        <i class="fas fa-dollar-sign mr-1" style="font-size: 12px;"></i> <?= Yii::$app->formatter->asCurrency($model->plan->precio, 'USD') ?>/mes
                                                    </span>
                                                    <span class="badge" style="background: rgba(255,255,255,0.2); color: white; font-size: 11px; padding: 4px 12px; border-radius: 12px;">
                                                        <i class="fas fa-shield-alt mr-1" style="font-size: 10px;"></i> <?= Yii::$app->formatter->asCurrency($model->plan->cobertura, 'USD') ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card 2: TIEMPO -->
                            <div class="col-md-3 mb-2" style="padding: 0 4px;">
                                <div class="card border-0 h-100 shadow-lg" style="border-radius: 12px; background: linear-gradient(135deg, #36d1dc 0%, #5b86e5 100%); color: white; position: relative; overflow: hidden;">
                                    <div style="position: absolute; top: -30px; right: -30px; width: 80px; height: 80px; background: rgba(255,255,255,0.05); border-radius: 50%;"></div>
                                    <div style="position: absolute; bottom: -40px; left: -40px; width: 100px; height: 100px; background: rgba(255,255,255,0.03); border-radius: 50%;"></div>
                                    <div class="card-body py-3 px-3" style="padding: 12px 16px !important; position: relative; z-index: 1;">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; flex-shrink: 0; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                                                <i class="fas fa-calendar-alt" style="color: #36d1dc; font-size: 20px;"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 ml-2 font-weight-bold" style="font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Tiempo</h6>
                                            </div>
                                        </div>
                                        <div class="pl-2">
                                            <div style="font-size: 14px; opacity: 0.9; font-weight: 500;">
                                                <i class="fas fa-play mr-1" style="font-size: 11px;"></i> <?= Yii::$app->formatter->asDate($model->fecha_ini, 'php:d/m/Y') ?>
                                                <span style="margin: 0 6px;">→</span>
                                                <i class="fas fa-flag mr-1" style="font-size: 11px;"></i> <?= $model->fecha_ven ? Yii::$app->formatter->asDate($model->fecha_ven, 'php:d/m/Y') : 'Indefinido' ?>
                                            </div>
                                            <div class="mt-2">
                                                <?php if ($remainingDays !== null): ?>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <span style="font-size: 28px; font-weight: bold; color: #ffffff; text-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                                                <?= $remainingDays ?>
                                                            </span>
                                                            <span style="font-size: 14px; opacity: 0.8; font-weight: 500; margin-left: 4px;"><?= $remainingStatus ?></span>
                                                        </div>
                                                        <div class="progress" style="width: 40%; height: 6px; background: rgba(255,255,255,0.25); border-radius: 3px;">
                                                            <?php
                                                            $totalDays = 365;
                                                            if ($model->fecha_ven && $model->fecha_ini) {
                                                                $start = new DateTime($model->fecha_ini);
                                                                $end = new DateTime($model->fecha_ven);
                                                                $totalDays = $start->diff($end)->days;
                                                            }
                                                            $daysPassed = $totalDays - $remainingDays;
                                                            $progressPercent = $totalDays > 0 ? min(100, round(($daysPassed / $totalDays) * 100)) : 0;
                                                            ?>
                                                            <div class="progress-bar" style="width: <?= $progressPercent ?>%; height: 100%; background: rgba(255,255,255,0.8); border-radius: 3px; transition: width 0.5s ease;"></div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="font-size: 16px; opacity: 0.9; color: #ffffff; font-weight: 500;">Contrato Indefinido</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card 3: Cuotas -->
                            <div class="col-md-3 mb-2" style="padding: 0 4px;">
                                <?php
                                $cuotasDelContrato = Cuotas::find()->where(['contrato_id' => $model->id])->all();
                                $totalCuotas = count($cuotasDelContrato);
                                $pagadas = 0;
                                $pendientes = 0;
                                $vencidas = 0;
                                $enGracias = 0;
                                $montoTotal = 0;
                                $montoPagado = 0;

                                foreach ($cuotasDelContrato as $c) {
                                    $montoTotal += $c->monto ?: 0;
                                    switch ($c->estatus) {
                                        case 'pagada':
                                            $pagadas++;
                                            $montoPagado += $c->monto ?: 0;
                                            break;
                                        case 'pendiente':
                                            $pendientes++;
                                            break;
                                        case 'vencida':
                                            $vencidas++;
                                            break;
                                        case 'en_gracias':
                                            $enGracias++;
                                            break;
                                    }
                                }
                                $saldoPendiente = $montoTotal - $montoPagado;
                                ?>
                                <div class="card border-0 h-100 shadow-lg" style="border-radius: 12px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; position: relative; overflow: hidden;">
                                    <div style="position: absolute; top: -30px; right: -30px; width: 80px; height: 80px; background: rgba(255,255,255,0.05); border-radius: 50%;"></div>
                                    <div style="position: absolute; bottom: -40px; left: -40px; width: 100px; height: 100px; background: rgba(255,255,255,0.03); border-radius: 50%;"></div>
                                    <div class="card-body py-3 px-3" style="padding: 12px 16px !important; position: relative; z-index: 1;">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; flex-shrink: 0; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                                                <i class="fas fa-credit-card" style="color: #f5576c; font-size: 20px;"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 ml-2 font-weight-bold" style="font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Cuotas</h6>
                                            </div>
                                        </div>
                                        <div class="pl-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span style="font-size: 13px; opacity: 0.85;">Total</span>
                                                <span class="font-weight-bold" style="font-size: 18px;"><?= $totalCuotas ?></span>
                                            </div>
                                            <div class="row" style="margin: 4px -2px 0;">
                                                <div class="col-6" style="padding: 0 2px;">
                                                    <div class="d-flex justify-content-between align-items-center" style="background: rgba(255,255,255,0.12); border-radius: 4px; padding: 3px 8px;">
                                                        <span style="font-size: 11px; opacity: 0.8;">
                                                            <i class="fas fa-check-circle" style="color: #28a745; font-size: 10px;"></i> Pagadas
                                                        </span>
                                                        <span class="font-weight-bold" style="font-size: 15px;"><?= $pagadas ?></span>
                                                    </div>
                                                </div>
                                                <div class="col-6" style="padding: 0 2px;">
                                                    <div class="d-flex justify-content-between align-items-center" style="background: rgba(255,255,255,0.12); border-radius: 4px; padding: 3px 8px;">
                                                        <span style="font-size: 11px; opacity: 0.8;">
                                                            <i class="fas fa-clock" style="color: #ffc107; font-size: 10px;"></i> Pendientes
                                                        </span>
                                                        <span class="font-weight-bold" style="font-size: 15px;"><?= $pendientes ?></span>
                                                    </div>
                                                </div>
                                                <div class="col-6" style="padding: 0 2px; margin-top: 3px;">
                                                    <div class="d-flex justify-content-between align-items-center" style="background: rgba(255,255,255,0.12); border-radius: 4px; padding: 3px 8px;">
                                                        <span style="font-size: 11px; opacity: 0.8;">
                                                            <i class="fas fa-exclamation-triangle" style="color: #dc3545; font-size: 10px;"></i> Vencidas
                                                        </span>
                                                        <span class="font-weight-bold" style="font-size: 15px;"><?= $vencidas ?></span>
                                                    </div>
                                                </div>
                                                <div class="col-6" style="padding: 0 2px; margin-top: 3px;">
                                                    <div class="d-flex justify-content-between align-items-center" style="background: rgba(255,255,255,0.12); border-radius: 4px; padding: 3px 8px;">
                                                        <span style="font-size: 11px; opacity: 0.8;">
                                                            <i class="fas fa-hourglass-half" style="color: #17a2b8; font-size: 10px;"></i> En Gracias
                                                        </span>
                                                        <span class="font-weight-bold" style="font-size: 15px;"><?= $enGracias ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php if ($saldoPendiente > 0): ?>
                                                <div class="mt-2" style="border-top: 1px solid rgba(255,255,255,0.15); padding-top: 3px;">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span style="font-size: 12px; opacity: 0.8; font-weight: 500;">Saldo pendiente</span>
                                                        <span class="font-weight-bold" style="font-size: 16px; color: #ffc107;">$ <?= number_format($saldoPendiente, 2) ?></span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card 4: Resumen -->
                            <div class="col-md-3 mb-2" style="padding: 0 4px;">
                                <div class="card border-0 h-100 shadow-lg" style="border-radius: 12px; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; position: relative; overflow: hidden;">
                                    <div style="position: absolute; top: -30px; right: -30px; width: 80px; height: 80px; background: rgba(255,255,255,0.05); border-radius: 50%;"></div>
                                    <div style="position: absolute; bottom: -40px; left: -40px; width: 100px; height: 100px; background: rgba(255,255,255,0.03); border-radius: 50%;"></div>
                                    <div class="card-body py-3 px-3" style="padding: 12px 16px !important; position: relative; z-index: 1;">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; flex-shrink: 0; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                                                <i class="fas fa-lightbulb" style="color: #4facfe; font-size: 20px;"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 ml-2 font-weight-bold" style="font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Resumen</h6>
                                            </div>
                                        </div>
                                        <div class="pl-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span style="font-size: 12px; opacity: 0.85;">Estado</span>
                                                <?php
                                                $statusColors = [
                                                    'Activo' => '#28a745',
                                                    'Anulado' => '#dc3545',
                                                    'Vencido' => '#ffc107',
                                                    'Registrado' => '#17a2b8',
                                                    'Pendiente' => '#007bff',
                                                    'suspendido' => '#6c757d',
                                                ];
                                                $statusBgColor = $statusColors[$model->estatus] ?? '#6c757d';
                                                ?>
                                                <span style="background: <?= $statusBgColor ?>; color: white; font-size: 12px; padding: 4px 14px; border-radius: 20px; font-weight: 600; display: inline-block; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">
                                                    <?= $model->estatus ?: 'Registrado' ?>
                                                </span>
                                            </div>

                                            <?php
                                            $lastPayment = null;
                                            if (!empty($pagosDelContrato)) {
                                                $lastPayment = end($pagosDelContrato);
                                            }
                                            ?>
                                            <div class="d-flex justify-content-between align-items-center mt-2">
                                                <span style="font-size: 12px; opacity: 0.85;">Último pago</span>
                                                <span style="font-size: 14px; font-weight: 600;">
                                                    <?php if ($lastPayment): ?>
                                                        <?= Yii::$app->formatter->asDate($lastPayment->fecha_pago, 'php: d/m/Y') ?>
                                                        <small style="font-size: 12px; opacity: 0.75;">$<?= number_format($lastPayment->monto_pagado, 2) ?></small>
                                                    <?php else: ?>
                                                        <span style="opacity: 0.6;">Sin pagos</span>
                                                    <?php endif; ?>
                                                </span>
                                            </div>

                                            <?php
                                            $nextCuota = Cuotas::find()
                                                ->where(['contrato_id' => $model->id])
                                                ->andWhere(['in', 'estatus', ['pendiente', 'en_gracias']])
                                                ->orderBy(['fecha_vencimiento' => SORT_ASC])
                                                ->one();
                                            ?>
                                            <div class="d-flex justify-content-between align-items-center mt-1">
                                                <span style="font-size: 12px; opacity: 0.85;">Próximo vencimiento</span>
                                                <span style="font-size: 14px; font-weight: 600;">
                                                    <?php if ($nextCuota): ?>
                                                        <?= Yii::$app->formatter->asDate($nextCuota->fecha_vencimiento, 'php:d/m/Y') ?>
                                                        <small style="font-size: 12px; opacity: 0.75;">$<?= number_format($nextCuota->monto, 2) ?></small>
                                                    <?php else: ?>
                                                        <span style="opacity: 0.6; color: #28a745;">✓ Sin pendientes</span>
                                                    <?php endif; ?>
                                                </span>
                                            </div>

                                            <div class="mt-2" style="border-top: 1px solid rgba(255,255,255,0.15); padding-top: 3px;">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span style="font-size: 12px; opacity: 0.8;">
                                                        <i class="fas fa-file-invoice-dollar mr-1"></i> Total pagado
                                                    </span>
                                                    <span class="font-weight-bold" style="font-size: 16px;">$ <?= number_format($montoPagado, 2) ?></span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <span style="font-size: 12px; opacity: 0.8;">
                                                        <i class="fas fa-percent mr-1"></i> Progreso
                                                    </span>
                                                    <div class="d-flex align-items-center">
                                                        <div class="progress" style="width: 60px; height: 6px; background: rgba(255,255,255,0.25); border-radius: 3px;">
                                                            <?php $progressPercent = $montoTotal > 0 ? min(100, round(($montoPagado / $montoTotal) * 100)) : 0; ?>
                                                            <div class="progress-bar" style="width: <?= $progressPercent ?>%; height: 100%; background: rgba(255,255,255,0.8); border-radius: 3px;"></div>
                                                        </div>
                                                        <span class="ml-1" style="font-size: 14px; font-weight: 600;"><?= $progressPercent ?>%</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Payment History -->
                        <div class="mb-2">
                            <div style="background: linear-gradient(135deg, #90c6ed 0%, #49aaf8 100%); border-radius: 8px 8px 0 0; padding: 10px 18px; border-left: 4px solid #0078d4;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="d-flex align-items-center">
                                            <div style="background: linear-gradient(135deg, #0078d4 0%, #005a9e 100%); width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 12px; box-shadow: 0 2px 8px rgba(0,120,212,0.3);">
                                                <i class="fas fa-credit-card" style="color: white; font-size: 18px;"></i>
                                            </div>
                                            <div>
                                                <h5 class="mb-0 font-weight-bold" style="color: #005a9e; font-size: 16px;">
                                                    Historial de Pagos
                                                    <span class="badge ml-2" style="background: linear-gradient(135deg, #0078d4 0%, #005a9e 100%); padding: 4px 10px; border-radius: 14px; font-size: 11px; color: white;">
                                                        <?= $totalPagos ?>
                                                    </span>
                                                </h5>
                                                <p class="mb-0 mt-1" style="font-size: 12px; color: #495057; opacity: 0.8;">
                                                    <i class="fas fa-info-circle mr-1" style="font-size: 11px;"></i>
                                                    Registro detallado de todas las transacciones realizadas para este contrato
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <?php if ($model->estatus !== 'Anulado'): ?>
                                            <?= Html::a(
                                                '<i class="fas fa-plus-circle mr-1"></i> Nuevo Pago',
                                                Url::to(['pagos/create', 'user_id' => $model->user_id, 'contrato_id' => $model->id]),
                                                [
                                                    'class' => 'btn btn-success btn-sm',
                                                    'data-toggle' => 'tooltip',
                                                    'title' => 'Registrar un nuevo pago para este contrato',
                                                    'style' => 'background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); border: none; border-radius: 6px; padding: 4px 14px; font-size: 12px; font-weight: 600;'
                                                ]
                                            ) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($pagosDelContrato)): ?>
                                <div class="collapse show" id="paymentHistoryCollapse<?= $model->id ?>">
                                    <div class="card border-0 shadow-sm" style="border-radius: 0 0 8px 8px; overflow: hidden; border-top: none;">
                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0" id="payment-history-table" style="font-size: 14px;">
                                                <thead style="background: #0078d4 !important; border-bottom: 2px solid #005a9e;">
                                                    <tr>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 50px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Número secuencial del pago">#</th>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 100px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Fecha en que se realizó el pago">Fecha</th>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 110px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Monto pagado en dólares (USD)">Monto USD</th>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 110px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Monto equivalente en bolívares (Bs)">Monto Bs</th>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 90px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Tasa de cambio aplicada en el pago">Tasa</th>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 100px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Método utilizado para realizar el pago">Método</th>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 120px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Número de referencia o comprobante del pago">Referencia</th>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 100px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Comprobante digital del pago (imagen)">Comprobante</th>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 110px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Estado actual del pago en el sistema">Estatus</th>
                                                        <th class="text-center align-middle font-weight-bold" style="color: #ffffff !important; padding: 12px 8px; width: 130px; background: #0078d4 !important; font-size: 13px;" data-toggle="tooltip" title="Acciones disponibles para este pago">Acciones</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php $paymentCounter = 1; ?>
                                                    <?php foreach ($pagosDelContrato as $pago): ?>
                                                        <?php
                                                        $tasaCalculada = '';
                                                        if ($pago->monto_pagado > 0 && $pago->monto_usd > 0) {
                                                            $tasaCalculada = number_format($pago->monto_usd / $pago->monto_pagado, 2);
                                                        } elseif ($pago->tasa) {
                                                            $tasaCalculada = number_format($pago->tasa, 2);
                                                        } else {
                                                            $tasaCalculada = 'N/A';
                                                        }

                                                        $rowClass = ($paymentCounter % 2 == 0) ? 'payment-even' : 'payment-odd';
                                                        ?>
                                                        <tr class="<?= $rowClass ?>" style="border-bottom: 1px solid #e8edf2;">
                                                            <td class="text-center align-middle" style="padding: 8px 6px;">
                                                                <span class="badge" style="background: linear-gradient(135deg, #0078d4 0%, #005a9e 100%); color: white; padding: 5px 10px; border-radius: 6px; font-size: 13px; min-width: 35px; display: inline-block;">
                                                                    <?= str_pad($paymentCounter, 2, '0', STR_PAD_LEFT) ?>
                                                                </span>
                                                            </td>
                                                            <td class="text-center align-middle" style="padding: 8px 6px;" data-toggle="tooltip" title="Fecha del pago: <?= Yii::$app->formatter->asDate($pago->fecha_pago, 'php:d/m/Y') ?>">
                                                                <span class="font-weight-medium text-dark" style="font-size: 14px;">
                                                                    <i class="fas fa-calendar-day text-muted mr-1" style="font-size: 12px;"></i>
                                                                    <?= Yii::$app->formatter->asDate($pago->fecha_pago, 'php:d/m/Y') ?>
                                                                </span>
                                                            </td>
                                                            <td class="text-center align-middle" style="padding: 8px 6px;" data-toggle="tooltip" title="Monto pagado: $<?= Yii::$app->formatter->asDecimal($pago->monto_pagado, 2) ?> USD">
                                                                <span class="font-weight-bold text-success" style="font-size: 17px;">
                                                                    <i class="fas fa-dollar-sign mr-1" style="font-size: 12px;"></i>
                                                                    <?= Yii::$app->formatter->asDecimal($pago->monto_pagado, 2) ?>
                                                                </span>
                                                            </td>
                                                            <td class="text-center align-middle" style="padding: 8px 6px;" data-toggle="tooltip" title="Monto en bolívares: <?= Yii::$app->formatter->asDecimal($pago->monto_usd, 2) ?> Bs">
                                                                <span class="font-weight-bold text-primary" style="font-size: 17px;">
                                                                    <i class="fas fa-chart-line mr-1" style="font-size: 12px;"></i>
                                                                    <?= Yii::$app->formatter->asDecimal($pago->monto_usd, 2) ?>
                                                                </span>
                                                            </td>
                                                            <td class="text-center align-middle" style="padding: 8px 6px;" data-toggle="tooltip" title="Tasa de cambio: <?= $tasaCalculada ?>">
                                                                <?php if ($tasaCalculada !== 'N/A'): ?>
                                                                    <span class="badge" style="background-color: #e9ecef; color: #495057; padding: 4px 8px; font-size: 12px; font-weight: 600; border-radius: 4px;">
                                                                        <i class="fas fa-exchange-alt mr-1" style="font-size: 10px;"></i> <?= $tasaCalculada ?>
                                                                    </span>
                                                                <?php else: ?>
                                                                    <span class="text-muted small" style="font-size: 12px;">N/A</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="text-center align-middle" style="padding: 8px 6px;" data-toggle="tooltip" title="Método de pago: <?= $pago->metodo_pago ?: 'N/A' ?>">
                                                                <?php
                                                                $methods = [
                                                                    'transferencia' => '<span class="badge" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-university mr-1" style="font-size: 10px;"></i>Transferencia</span>',
                                                                    'transferencia_bancaria' => '<span class="badge" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-university mr-1" style="font-size: 10px;"></i>Transferencia</span>',
                                                                    'efectivo' => '<span class="badge" style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-money-bill-wave mr-1" style="font-size: 10px;"></i>Efectivo</span>',
                                                                    'efectivo_dolar' => '<span class="badge" style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-dollar-sign mr-1" style="font-size: 10px;"></i>Efectivo USD</span>',
                                                                    'efectivo - dólar ($)' => '<span class="badge" style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-dollar-sign mr-1" style="font-size: 10px;"></i>Efectivo USD</span>',
                                                                    'pago_movil' => '<span class="badge" style="background: linear-gradient(135deg, #17a2b8 0%, #0f6c7a 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-mobile-alt mr-1" style="font-size: 10px;"></i>Pago Móvil</span>',
                                                                    'pagomovil' => '<span class="badge" style="background: linear-gradient(135deg, #17a2b8 0%, #0f6c7a 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-mobile-alt mr-1" style="font-size: 10px;"></i>Pago Móvil</span>',
                                                                    'zelle' => '<span class="badge" style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color: #212529; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fab fa-zelle mr-1" style="font-size: 10px;"></i>Zelle</span>',
                                                                    'paypal' => '<span class="badge" style="background: linear-gradient(135deg, #003087 0%, #001f6b 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fab fa-paypal mr-1" style="font-size: 10px;"></i>PayPal</span>',
                                                                ];
                                                                $methodKey = strtolower(trim($pago->metodo_pago));
                                                                echo isset($methods[$methodKey]) ? $methods[$methodKey] : '<span class="badge badge-secondary" style="font-size: 12px; padding: 5px 12px;">' . ($pago->metodo_pago ?: 'N/A') . '</span>';
                                                                ?>
                                                            </td>
                                                            <td class="text-center align-middle" style="padding: 8px 6px;" data-toggle="tooltip" title="<?= $pago->numero_referencia_pago ? 'Número de referencia: ' . $pago->numero_referencia_pago : 'Sin número de referencia' ?>">
                                                                <?php if ($pago->numero_referencia_pago): ?>
                                                                    <code class="font-monospace small" style="background: #f5f5f5; padding: 3px 8px; border-radius: 4px; font-size: 12px;">
                                                                        <i class="fas fa-hashtag mr-1" style="color: #6c757d; font-size: 10px;"></i>
                                                                        <?= $pago->numero_referencia_pago ?>
                                                                    </code>
                                                                <?php else: ?>
                                                                    <span class="text-muted small" style="font-size: 12px;"><i class="fas fa-ban mr-1" style="font-size: 10px;"></i>Sin ref.</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="text-center align-middle" style="padding: 8px 6px;">
                                                                <?php if ($pago->imagen_prueba): ?>
                                                                    <?= Html::a(
                                                                        '<i class="fas fa-file-invoice-dollar mr-1" style="font-size: 12px;"></i>Ver',
                                                                        $pago->imagen_prueba,
                                                                        [
                                                                            'target' => '_blank',
                                                                            'data-toggle' => 'tooltip',
                                                                            'title' => 'Ver comprobante de pago en nueva pestaña',
                                                                            'class' => 'btn btn-sm btn-outline-primary',
                                                                            'style' => 'border-radius: 4px; padding: 3px 10px; font-size: 12px;'
                                                                        ]
                                                                    ) ?>
                                                                <?php else: ?>
                                                                    <span class="text-muted small" style="font-size: 12px;"><i class="fas fa-ban mr-1" style="font-size: 10px;"></i>Sin comp.</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="text-center align-middle" style="padding: 8px 6px;">
                                                                <?php
                                                                $badges = [
                                                                    'Conciliado' => '<span class="badge" style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-check-circle mr-1" style="font-size: 10px;"></i>Conciliado</span>',
                                                                    'Por Conciliar' => '<span class="badge" style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color: #212529; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-clock mr-1" style="font-size: 10px;"></i>Por Conciliar</span>',
                                                                    'pendiente' => '<span class="badge" style="background: linear-gradient(135deg, #17a2b8 0%, #0f6c7a 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-hourglass-half mr-1" style="font-size: 10px;"></i>Pendiente</span>',
                                                                    'cancelado' => '<span class="badge" style="background: linear-gradient(135deg, #dc3545 0%, #b02a37 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-times-circle mr-1" style="font-size: 10px;"></i>Cancelado</span>',
                                                                    'verificado' => '<span class="badge" style="background: linear-gradient(135deg, #0078d4 0%, #005a9e 100%); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px;"><i class="fas fa-check-double mr-1" style="font-size: 10px;"></i>Verificado</span>',
                                                                ];
                                                                $estatus = $pago->estatus ?? 'Por Conciliar';
                                                                $badgeHtml = isset($badges[$estatus]) ? $badges[$estatus] : '<span class="badge badge-secondary" style="font-size: 12px; padding: 5px 12px;">' . $estatus . '</span>';
                                                                $estatusTooltips = [
                                                                    'Conciliado' => 'Pago conciliado y verificado',
                                                                    'Por Conciliar' => 'Pago pendiente de conciliación bancaria',
                                                                    'pendiente' => 'Pago pendiente de procesamiento',
                                                                    'cancelado' => 'Pago cancelado',
                                                                    'verificado' => 'Pago verificado y confirmado',
                                                                ];
                                                                $estatusTip = $estatusTooltips[$estatus] ?? 'Estado del pago: ' . $estatus;
                                                                ?>
                                                                <span data-toggle="tooltip" title="<?= $estatusTip ?>">
                                                                    <?= $badgeHtml ?>
                                                                </span>
                                                            </td>
                                                            <!-- ========== ACCIONES COLUMN ========== -->
                                                            <td class="text-center align-middle" style="padding: 4px 2px; width: 130px;">
                                                                <div class="d-flex align-items-center justify-content-center" style="gap: 3px;">
                                                                    <?= Html::a(
                                                                        '<i class="fas fa-eye text-info" style="font-size: 18px;"></i>',
                                                                        Url::to(['pagos/view', 'id' => $pago->id]),
                                                                        [
                                                                            'title' => 'Ver detalles del pago',
                                                                            'data-toggle' => 'tooltip',
                                                                            'class' => 'action-icon',
                                                                            'style' => 'display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 4px; text-decoration: none; transition: all 0.2s ease;'
                                                                        ]
                                                                    ) ?>

                                                                    <?= Html::a(
                                                                        '<i class="fas fa-edit text-warning" style="font-size: 18px;"></i>',
                                                                        Url::to(['pagos/update', 'id' => $pago->id]),
                                                                        [
                                                                            'title' => 'Editar pago',
                                                                            'data-toggle' => 'tooltip',
                                                                            'class' => 'action-icon',
                                                                            'style' => 'display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 4px; text-decoration: none; transition: all 0.2s ease;'
                                                                        ]
                                                                    ) ?>

                                                                    <?php
                                                                    $receipts = \app\components\ReceiptGenerator::getReceiptsForPayment($pago->id);

                                                                    if (!empty($receipts)):
                                                                    ?>
                                                                        <?php if (count($receipts) == 1): ?>
                                                                            <?= Html::a(
                                                                                '<i class="fas fa-receipt" style="font-size: 18px; color: #1e7e34;"></i>',
                                                                                Url::to(['receipts/print', 'id' => $receipts[0]->id, 'auto_print' => 1]),
                                                                                [
                                                                                    'title' => 'Imprimir Recibo ' . $receipts[0]->receipt_number,
                                                                                    'data-toggle' => 'tooltip',
                                                                                    'class' => 'action-icon',
                                                                                    'style' => 'display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 4px; text-decoration: none; transition: all 0.2s ease; background-color: rgba(30, 126, 52, 0.08);',
                                                                                    'target' => '_blank'
                                                                                ]
                                                                            ) ?>
                                                                        <?php else: ?>
                                                                            <?php
                                                                            // Build a compact JSON payload for the receipts drawer.
                                                                            // The drawer renders each receipt as its own row, so we
                                                                            // never hit the BS4 dropdown-inside-overflow:auto clipping
                                                                            // bug that occurs with 12+ receipts.
                                                                            $receiptsPayload = [];
                                                                            foreach ($receipts as $receipt) {
                                                                                $receiptsPayload[] = [
                                                                                    'number'   => $receipt->receipt_number,
                                                                                    'date'     => !empty($receipt->created_at)
                                                                                        ? Yii::$app->formatter->asDate($receipt->created_at, 'php:d/m/Y')
                                                                                        : '',
                                                                                    'printUrl' => Url::to([
                                                                                        'receipts/print',
                                                                                        'id' => $receipt->id,
                                                                                        'auto_print' => 1,
                                                                                    ]),
                                                                                ];
                                                                            }
                                                                            ?>
                                                                            <?= Html::a(
                                                                                '<i class="fas fa-receipt" style="font-size: 18px; color: #1e7e34;"></i>',
                                                                                '#',
                                                                                [
                                                                                    'title' => 'Ver/Imprimir Recibos (' . count($receipts) . ')',
                                                                                    'data-toggle' => 'tooltip',
                                                                                    'class' => 'action-icon btn-receipts-drawer',
                                                                                    'data-payment-id' => $pago->id,
                                                                                    'data-receipts' => json_encode($receiptsPayload),
                                                                                    'data-print-all-url' => Url::to([
                                                                                        'receipts/print-all',
                                                                                        'paymentId' => $pago->id,
                                                                                        'auto_print' => 1,
                                                                                    ]),
                                                                                    'style' => 'display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 4px; text-decoration: none; transition: all 0.2s ease; background-color: rgba(30, 126, 52, 0.08);'
                                                                                ]
                                                                            ) ?>
                                                                        <?php endif; ?>
                                                                    <?php else: ?>
                                                                        <div class="btn-group" style="display: inline-flex;">
                                                                            <?= Html::a(
                                                                                '<i class="fas fa-receipt" style="font-size: 18px; color: #adb5bd;"></i>',
                                                                                '#',
                                                                                [
                                                                                    'title' => 'Sin recibos generados',
                                                                                    'data-toggle' => 'tooltip',
                                                                                    'class' => 'action-icon disabled',
                                                                                    'style' => 'display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 4px; text-decoration: none; cursor: not-allowed; background-color: rgba(173, 181, 189, 0.08);'
                                                                                ]
                                                                            ) ?>
                                                                            <?= Html::a(
                                                                                '<i class="fas fa-plus-circle text-primary" style="font-size: 18px;"></i>',
                                                                                Url::to(['pagos/generate-receipts', 'id' => $pago->id]),
                                                                                [
                                                                                    'title' => 'Generar Recibos para este pago',
                                                                                    'data-toggle' => 'tooltip',
                                                                                    'class' => 'action-icon',
                                                                                    'style' => 'display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 4px; text-decoration: none; transition: all 0.2s ease;',
                                                                                    'data' => [
                                                                                        'method' => 'post',
                                                                                        'confirm' => '¿Desea generar los recibos para este pago?'
                                                                                    ]
                                                                                ]
                                                                            ) ?>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                        <?php $paymentCounter++; ?>
                                                    <?php endforeach; ?>
                                                </tbody>
                                                <tfoot style="background: #f8f9fa; border-top: 2px solid #0078d4;">
                                                    <tr>
                                                        <td colspan="2" class="text-right font-weight-bold" style="padding: 12px;">
                                                            <i class="fas fa-chart-line mr-1 text-primary" style="font-size: 13px;"></i> Totales:
                                                        </td>
                                                        <td class="text-center font-weight-bold text-success" style="padding: 12px; font-size: 18px;">
                                                            <i class="fas fa-dollar-sign mr-1" style="font-size: 13px;"></i> <?= number_format(array_sum(array_map(function ($p) {
                                                                                                                                    return $p->monto_pagado;
                                                                                                                                }, $pagosDelContrato)), 2) ?>
                                                        </td>
                                                        <td class="text-center font-weight-bold text-primary" style="padding: 12px; font-size: 18px;">
                                                            <i class="fas fa-chart-line mr-1" style="font-size: 13px;"></i> <?= number_format(array_sum(array_map(function ($p) {
                                                                                                                                return $p->monto_usd;
                                                                                                                            }, $pagosDelContrato)), 2) ?>
                                                        </td>
                                                        <td colspan="6"></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>

                                        <!-- Summary Cards Row -->
                                        <div class="row p-3" style="background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%); border-top: 1px solid #e1e1e1;">
                                            <div class="col-md-3">
                                                <div class="card border-0 shadow-sm" style="border-radius: 8px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                                    <div class="card-body text-center py-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <small class="text-white-50" style="font-size: 9px;">TOTAL PAGOS</small>
                                                                <h4 class="text-white mb-0 font-weight-bold" style="font-size: 20px;"><?= $totalPagos ?></h4>
                                                            </div>
                                                            <div class="bg-white rounded-circle p-1" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                                                <i class="fas fa-receipt" style="color: #667eea; font-size: 14px;"></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="card border-0 shadow-sm" style="border-radius: 8px; background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);">
                                                    <div class="card-body text-center py-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <small class="text-white-50" style="font-size: 9px;">TOTAL USD</small>
                                                                <h4 class="text-white mb-0 font-weight-bold" style="font-size: 20px;">$ <?= number_format(array_sum(array_map(function ($p) {
                                                                                                                                            return $p->monto_pagado;
                                                                                                                                        }, $pagosDelContrato)), 0) ?></h4>
                                                            </div>
                                                            <div class="bg-white rounded-circle p-1" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                                                <i class="fas fa-dollar-sign" style="color: #28a745; font-size: 14px;"></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="card border-0 shadow-sm" style="border-radius: 8px; background: linear-gradient(135deg, #17a2b8 0%, #0f6c7a 100%);">
                                                    <div class="card-body text-center py-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <small class="text-white-50" style="font-size: 9px;">TOTAL BS</small>
                                                                <h4 class="text-white mb-0 font-weight-bold" style="font-size: 20px;">Bs <?= number_format(array_sum(array_map(function ($p) {
                                                                                                                                                return $p->monto_usd;
                                                                                                                                            }, $pagosDelContrato)), 0) ?></h4>
                                                            </div>
                                                            <div class="bg-white rounded-circle p-1" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                                                <i class="fas fa-chart-line" style="color: #17a2b8; font-size: 14px;"></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="card border-0 shadow-sm" style="border-radius: 8px; background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);">
                                                    <div class="card-body text-center py-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <small class="text-dark-50" style="font-size: 9px; color: rgba(0,0,0,0.6);">PROMEDIO</small>
                                                                <h4 class="mb-0 font-weight-bold" style="font-size: 18px; color: #212529;">$<?= $totalPagos > 0 ? number_format(array_sum(array_map(function ($p) {
                                                                                                                                                return $p->monto_pagado;
                                                                                                                                            }, $pagosDelContrato)) / $totalPagos, 2) : '0.00' ?></h4>
                                                            </div>
                                                            <div class="bg-white rounded-circle p-1" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                                                <i class="fas fa-calculator" style="color: #ffc107; font-size: 14px;"></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="card-footer" style="background: #f8f9fa; border-top: 1px solid #e1e1e1; padding: 6px 12px;">
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <small class="text-muted" style="font-size: 9px;">
                                                        <i class="fas fa-info-circle mr-1" style="font-size: 8px;"></i>
                                                        <?php if ($model->estatus === 'Anulado'): ?>
                                                            Se muestran solo los pagos realizados antes de la anulación (<?= $model->anulado_fecha ? Yii::$app->formatter->asDate($model->anulado_fecha, 'php:d/m/Y') : 'N/A' ?>).
                                                        <?php else: ?>
                                                            <i class="fas fa-check-circle text-success mr-1" style="font-size: 8px;"></i> Historial completo de pagos realizados durante la vigencia del contrato.
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                                <div class="col-md-4 text-right">
                                                    <small class="text-muted" style="font-size: 9px;">
                                                        <i class="fas fa-sync-alt mr-1" style="font-size: 8px;"></i>
                                                        <?= date('d/m/Y H:i') ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="card border-0 shadow-sm" style="border-radius: 0 0 8px 8px; background: linear-gradient(135deg, #fff9e6 0%, #fff3cd 100%);">
                                    <div class="card-body text-center py-3">
                                        <div class="mb-2">
                                            <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px;">
                                                <i class="fas fa-credit-card fa-2x text-white"></i>
                                            </div>
                                            <h6 class="text-dark mb-1 font-weight-bold" style="font-size: 14px;">No hay pagos registrados</h6>
                                            <p class="text-muted mb-0" style="font-size: 11px;">No se han registrado pagos para este contrato hasta el momento.</p>
                                        </div>
                                        <?php if ($model->estatus !== 'Anulado'): ?>
                                            <div class="mt-2">
                                                <?= Html::a(
                                                    '<i class="fas fa-plus-circle mr-1"></i> Registrar Primer Pago',
                                                    Url::to(['pagos/create', 'user_id' => $model->user_id, 'contrato_id' => $model->id]),
                                                    [
                                                        'class' => 'btn btn-success btn-sm',
                                                        'data-toggle' => 'tooltip',
                                                        'title' => 'Registrar el primer pago para este contrato',
                                                        'style' => 'background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); border: none; border-radius: 6px; padding: 4px 14px; font-size: 11px; font-weight: 600;'
                                                    ]
                                                ) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Action Buttons -->
                        <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center" style="border-top: 1px solid #e8edf2 !important;">
                            <div>
                                <small class="text-muted" style="font-size: 10px;">
                                    <i class="fas fa-calendar-alt mr-1" style="font-size: 9px;"></i>
                                    <?= $periodoInfo ?>
                                </small>
                            </div>
                            <div class="d-flex align-items-center" style="gap: 4px;">
                                <?php if ($model->estatus !== 'Anulado'): ?>
                                    <?= Html::a(
                                        '<i class="fas fa-eye mr-1" style="font-size: 10px;"></i> Ver Detalles del Contrato',
                                        ['view', 'id' => $model->id],
                                        [
                                            'class' => 'btn btn-primary btn-sm',
                                            'data-toggle' => 'tooltip',
                                            'title' => 'Ver la página completa con todos los detalles del contrato',
                                            'style' => 'padding: 2px 10px; font-size: 10px; border-radius: 4px; background: linear-gradient(135deg, #0078d4 0%, #005a9e 100%); border: none;'
                                        ]
                                    ) ?>
                                    <?php if (
                                        $model->isRenewable()
                                        && $replacement === null
                                        && $model->isLatestLiveContract()
                                    ): ?>
                                        <?= Html::a(
                                            '<i class="fas fa-sync-alt mr-1" style="font-size: 10px;"></i> Generar Nuevo Contrato',
                                            ['renew', 'id' => $model->id],
                                            [
                                                'class' => 'btn btn-info btn-sm',
                                                'title' => 'Crear un nuevo período de cobertura con este plan',
                                                'data-toggle' => 'tooltip',
                                                'style' => 'padding: 2px 10px; font-size: 10px; border-radius: 4px;'
                                            ]
                                        ) ?>
                                    <?php endif; ?>
                                    <?= Html::a(
                                        '<i class="fas fa-file-invoice-dollar mr-1" style="font-size: 10px;"></i> Pago',
                                        ['pagos/create', 'user_id' => $model->user_id, 'contrato_id' => $model->id],
                                        [
                                            'class' => 'btn btn-success btn-sm',
                                            'data-toggle' => 'tooltip',
                                            'title' => 'Registrar un nuevo pago para este contrato',
                                            'style' => 'padding: 2px 10px; font-size: 10px; border-radius: 4px; background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); border: none;'
                                        ]
                                    ) ?>
                                    <?php if (
                                        Yii::$app->user->can('superadmin') ||
                                        Yii::$app->user->can('GERENTE-COMERCIALIZACION') ||
                                        Yii::$app->user->can('GERENTE-CLINICA') ||
                                        Yii::$app->user->can('GERENTE-OPERACIONES')
                                    ): ?>
                                        <?= Html::button(
                                            '<i class="fas fa-ban mr-1" style="font-size: 10px;"></i> Anular',
                                            [
                                                'type' => 'button',
                                                'class' => 'btn btn-danger btn-sm btn-anular',
                                                'data-contrato-id' => $model->id,
                                                'data-contrato-nro' => $model->nrocontrato ?: 'N/A',
                                                'data-contrato-plan' => $model->plan ? $model->plan->nombre : 'N/A',
                                                'data-contrato-clinica' => $model->clinica ? $model->clinica->nombre : 'N/A',
                                                'data-contrato-fecha-ini' => Yii::$app->formatter->asDate($model->fecha_ini, 'php:d/m/Y'),
                                                'data-contrato-fecha-ven' => $model->fecha_ven ? Yii::$app->formatter->asDate($model->fecha_ven, 'php:d/m/Y') : 'N/A',
                                                'data-contrato-monto' => number_format($model->monto, 2),
                                                'data-contrato-estatus' => $model->estatus,
                                                'data-contrato-pending-cuotas' => $pendingCuotasCount,
                                                'title' => 'Anular este contrato (acción irreversible)',
                                                'style' => 'padding: 2px 10px; font-size: 10px; border-radius: 4px; background: linear-gradient(135deg, #dc3545 0%, #b02a37 100%); border: none;'
                                            ]
                                        ) ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-danger py-1 px-2" style="font-size: 10px;"
                                        data-toggle="tooltip"
                                        title="Este contrato ha sido anulado y no se pueden realizar acciones sobre él">
                                        <i class="fas fa-ban mr-1"></i> Anulado
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Pagination -->
        <?php if ($dataProvider->pagination->pageSize < $dataProvider->totalCount): ?>
            <div class="card mt-4 border-0 shadow-sm">
                <div class="card-body py-2">
                    <?= \yii\widgets\LinkPager::widget([
                        'pagination' => $dataProvider->pagination,
                        'options' => ['class' => 'pagination justify-content-center mb-0'],
                        'linkOptions' => ['class' => 'page-link'],
                        'pageCssClass' => 'page-item',
                        'prevPageCssClass' => 'page-item',
                        'nextPageCssClass' => 'page-item',
                        'disabledPageCssClass' => 'page-item disabled',
                        'activePageCssClass' => 'page-item active',
                    ]) ?>
                </div>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- No Contracts Message -->
        <div class="card border-warning shadow-sm">
            <div class="card-header bg-warning text-white py-3">
                <h5 class="mb-0">
                    <i class="fas fa-exclamation-circle mr-2"></i>Sin Contratos Registrados
                </h5>
            </div>
            <div class="card-body text-center py-5">
                <div class="mb-4">
                    <i class="fas fa-file-contract fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">No hay contratos registrados</h4>
                    <p class="text-muted">No se han registrado contratos para este afiliado.</p>
                </div>

                <div class="mt-4">
                    <?= Html::a(
                        '<i class="fas fa-plus-circle mr-2"></i> Crear Primer Contrato',
                        ['create'],
                        [
                            'class' => 'btn btn-success btn-lg py-2 px-4',
                            'data-toggle' => 'tooltip',
                            'title' => 'Crear el primer contrato para este afiliado'
                        ]
                    ) ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
// ============================================================
// ANULAR CONTRACT — OFF-CANVAS DRAWER (Fluent-style)
// ============================================================
?>

<!-- Backdrop -->
<div id="anularDrawerBackdrop"
    class="anular-drawer-backdrop"
    aria-hidden="true"
    tabindex="-1"></div>

<!-- Drawer -->
<aside id="anularDrawer"
    class="anular-drawer"
    role="dialog"
    aria-modal="true"
    aria-labelledby="anularDrawerTitle"
    aria-hidden="true">

    <header class="anular-drawer__header">
        <div class="d-flex align-items-center">
            <div class="anular-drawer__icon">
                <i class="fas fa-ban" aria-hidden="true"></i>
            </div>
            <div class="ml-2">
                <h5 id="anularDrawerTitle" class="mb-0 font-weight-bold">Anular Contrato</h5>
                <small class="text-white-50">Esta acción es irreversible</small>
            </div>
        </div>
        <button type="button"
            class="btn btn-sm anular-drawer__close"
            data-dismiss="anular"
            aria-label="Cerrar panel">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
    </header>

    <form id="anularForm"
        method="post"
        action="<?= Url::to(['contratos/anular-post']) ?>"
        class="anular-drawer__body">

        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
        <?= Html::hiddenInput('contrato_id', '', ['id' => 'anularContratoId']) ?>
        <?= Html::hiddenInput('return_to_index_list', '0') ?>

        <!-- Contract summary -->
        <div class="anular-summary">
            <div class="anular-summary__row">
                <span class="anular-summary__label">N° Contrato</span>
                <span class="anular-summary__value" id="anularNro">—</span>
            </div>
            <div class="anular-summary__row">
                <span class="anular-summary__label">Plan</span>
                <span class="anular-summary__value" id="anularPlan">—</span>
            </div>
            <div class="anular-summary__row">
                <span class="anular-summary__label">Clínica</span>
                <span class="anular-summary__value" id="anularClinica">—</span>
            </div>
            <div class="anular-summary__row">
                <span class="anular-summary__label">Vigencia</span>
                <span class="anular-summary__value" id="anularVigencia">—</span>
            </div>
            <div class="anular-summary__row">
                <span class="anular-summary__label">Monto</span>
                <span class="anular-summary__value" id="anularMonto">—</span>
            </div>
            <div class="anular-summary__row">
                <span class="anular-summary__label">Cuotas pendientes</span>
                <span class="anular-summary__value">
                    <span class="badge badge-warning" id="anularPendingCuotas">0</span>
                </span>
            </div>
        </div>

        <!-- Reason -->
        <div class="form-group mt-3">
            <label for="anularMotivo" class="font-weight-bold">
                Motivo de la anulación <span class="text-danger">*</span>
            </label>
            <textarea id="anularMotivo"
                name="motivo"
                class="form-control"
                rows="4"
                maxlength="500"
                placeholder="Describa el motivo por el cual se anula este contrato (mínimo 10 caracteres)…"
                required></textarea>
            <small class="form-text text-muted">
                <i class="fas fa-info-circle mr-1"></i>
                Esta información quedará registrada en el historial del contrato.
            </small>
            <div class="invalid-feedback" id="anularMotivoError" style="display:none;"></div>
        </div>

        <!-- Warning banner -->
        <div class="alert alert-danger d-flex align-items-start mt-3 mb-0" role="alert">
            <i class="fas fa-exclamation-triangle mr-2 mt-1" aria-hidden="true"></i>
            <div style="font-size: 13px; line-height: 1.4;">
                <strong>Al confirmar:</strong>
                <ul class="mb-0 pl-3 mt-1">
                    <li>El contrato pasará a estatus <strong>Anulado</strong>.</li>
                    <li>Las cuotas pendientes serán marcadas como <strong>canceladas</strong>.</li>
                    <li>El afiliado perderá la cobertura médica de inmediato.</li>
                    <li>La acción no puede revertirse.</li>
                </ul>
            </div>
        </div>

        <!-- Footer actions -->
        <footer class="anular-drawer__footer">
            <button type="button"
                class="btn btn-secondary"
                data-dismiss="anular">
                <i class="fas fa-times mr-1"></i> Cancelar
            </button>
            <button type="submit"
                class="btn btn-danger"
                id="anularConfirmBtn">
                <i class="fas fa-ban mr-1"></i> Confirmar Anulación
            </button>
        </footer>
    </form>
</aside>

<?php
// ============================================================
// RECEIPTS DRAWER — OFF-CANVAS (Fluent-style)
// Solves the BS4 dropdown-inside-overflow:auto clipping bug
// that occurs when a payment has many receipts (12+).
// ============================================================
?>

<!-- Backdrop -->
<div id="receiptsDrawerBackdrop"
    class="receipts-drawer-backdrop"
    aria-hidden="true"
    tabindex="-1"></div>

<!-- Drawer -->
<aside id="receiptsDrawer"
    class="receipts-drawer"
    role="dialog"
    aria-modal="true"
    aria-labelledby="receiptsDrawerTitle"
    aria-hidden="true">

    <header class="receipts-drawer__header">
        <div class="d-flex align-items-center">
            <div class="receipts-drawer__icon">
                <i class="fas fa-receipt" aria-hidden="true"></i>
            </div>
            <div class="ml-2">
                <h5 id="receiptsDrawerTitle" class="mb-0 font-weight-bold">Recibos del Pago</h5>
                <small class="text-white-50" id="receiptsDrawerSubtitle">—</small>
            </div>
        </div>
        <button type="button"
            class="btn btn-sm receipts-drawer__close"
            data-dismiss="receipts"
            aria-label="Cerrar panel">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
    </header>

    <div class="receipts-drawer__body">
        <div id="receiptsDrawerList" class="receipts-list"></div>
    </div>

    <footer class="receipts-drawer__footer">
        <a href="#"
            id="receiptsPrintAllBtn"
            target="_blank"
            class="btn btn-primary btn-sm">
            <i class="fas fa-print mr-1"></i> Imprimir todos
        </a>
        <button type="button"
            class="btn btn-secondary btn-sm"
            data-dismiss="receipts">
            <i class="fas fa-times mr-1"></i> Cerrar
        </button>
    </footer>
</aside>

<?php
// ============================================================
// ANULAR CONTRACT — DRAWER STYLES
// ============================================================
$this->registerCss(
    <<<CSS
.anular-drawer-backdrop {
    position: fixed;
    top: 0; right: 0; bottom: 0; left: 0;
    background: rgba(0, 0, 0, 0.45);
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.25s ease;
    z-index: 1040;
}
.anular-drawer-backdrop.is-open {
    opacity: 1;
    pointer-events: auto;
}

.anular-drawer {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    width: 440px;
    max-width: 92vw;
    background: #ffffff;
    box-shadow: -8px 0 32px rgba(0, 0, 0, 0.18);
    transform: translateX(100%);
    transition: transform 0.28s cubic-bezier(0.2, 0.9, 0.3, 1);
    z-index: 1050;
    display: flex;
    flex-direction: column;
}
.anular-drawer.is-open {
    transform: translateX(0);
}

.anular-drawer__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    background: linear-gradient(135deg, #b02a37 0%, #7f1d27 100%);
    color: #ffffff;
    flex-shrink: 0;
}
.anular-drawer__icon {
    width: 38px;
    height: 38px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}
.anular-drawer__close {
    background: transparent;
    border: none;
    color: #ffffff;
    font-size: 18px;
    padding: 6px 10px;
    border-radius: 6px;
    transition: background 0.15s ease;
}
.anular-drawer__close:hover,
.anular-drawer__close:focus {
    background: rgba(255, 255, 255, 0.18);
    color: #ffffff;
    outline: none;
}

.anular-drawer__body {
    flex: 1 1 auto;
    overflow-y: auto;
    padding: 20px;
    display: flex;
    flex-direction: column;
}

.anular-summary {
    border: 1px solid #e1e5ea;
    border-radius: 8px;
    overflow: hidden;
    background: #fafbfc;
}
.anular-summary__row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 14px;
    font-size: 13px;
    border-bottom: 1px solid #eef1f4;
}
.anular-summary__row:last-child {
    border-bottom: none;
}
.anular-summary__label {
    color: #605e5c;
    font-weight: 500;
}
.anular-summary__value {
    color: #201f1e;
    font-weight: 600;
    text-align: right;
}

.anular-drawer__footer {
    margin-top: auto;
    padding-top: 16px;
    border-top: 1px solid #eef1f4;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    flex-shrink: 0;
}

body.anular-drawer-open {
    overflow: hidden;
}

/* ============================================================ */
/* RECEIPTS DRAWER — mirrors the Anular drawer for visual        */
/* consistency. Solves the BS4 dropdown clipping bug with 12+    */
/* receipts by rendering each item as a row inside a dedicated   */
/* scrollable container, rendered at position:fixed on <body>.   */
/* ============================================================ */

.receipts-drawer-backdrop {
    position: fixed;
    top: 0; right: 0; bottom: 0; left: 0;
    background: rgba(0, 0, 0, 0.45);
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.25s ease;
    z-index: 1040;
}
.receipts-drawer-backdrop.is-open {
    opacity: 1;
    pointer-events: auto;
}

.receipts-drawer {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    width: 420px;
    max-width: 92vw;
    background: #ffffff;
    box-shadow: -8px 0 32px rgba(0, 0, 0, 0.18);
    transform: translateX(100%);
    transition: transform 0.28s cubic-bezier(0.2, 0.9, 0.3, 1);
    z-index: 1050;
    display: flex;
    flex-direction: column;
}
.receipts-drawer.is-open {
    transform: translateX(0);
}

.receipts-drawer__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    background: linear-gradient(135deg, #1e7e34 0%, #145c24 100%);
    color: #ffffff;
    flex-shrink: 0;
}
.receipts-drawer__icon {
    width: 38px;
    height: 38px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}
.receipts-drawer__close {
    background: transparent;
    border: none;
    color: #ffffff;
    font-size: 18px;
    padding: 6px 10px;
    border-radius: 6px;
    transition: background 0.15s ease;
}
.receipts-drawer__close:hover,
.receipts-drawer__close:focus {
    background: rgba(255, 255, 255, 0.18);
    color: #ffffff;
    outline: none;
}

.receipts-drawer__body {
    flex: 1 1 auto;
    overflow-y: auto;
    padding: 16px 20px;
    -webkit-overflow-scrolling: touch;
}

.receipts-drawer__footer {
    flex-shrink: 0;
    padding: 12px 20px;
    border-top: 1px solid #eef1f4;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    background: #ffffff;
}

.receipts-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.receipt-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    border: 1px solid #e1e5ea;
    border-radius: 8px;
    background: #fafbfc;
    transition: background 0.15s ease, border-color 0.15s ease;
}
.receipt-row:hover {
    background: #f3f6fa;
    border-color: #c8d1db;
}
.receipt-row__num {
    font-weight: 700;
    color: #1e7e34;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 13px;
    letter-spacing: 0.02em;
}
.receipt-row__date {
    font-size: 12px;
    color: #605e5c;
    margin-top: 2px;
}
.receipt-row__actions {
    display: flex;
    gap: 4px;
    flex-shrink: 0;
}

body.receipts-drawer-open {
    overflow: hidden;
}

CSS
);

// ============================================================
// ANULAR CONTRACT — DRAWER CONTROLLER
// ============================================================
$this->registerJs(
    <<<JS
(function () {
    'use strict';

    var drawer     = document.getElementById('anularDrawer');
    var backdrop   = document.getElementById('anularDrawerBackdrop');
    var form       = document.getElementById('anularForm');
    var motivoEl   = document.getElementById('anularMotivo');
    var motivoErr  = document.getElementById('anularMotivoError');

    if (!drawer || !backdrop || !form) return;

    var lastFocusedEl = null;

    function openDrawer(btn) {
        lastFocusedEl = btn;

        // Populate summary from data-attributes
        document.getElementById('anularNro').textContent          = btn.dataset.contratoNro      || '—';
        document.getElementById('anularPlan').textContent         = btn.dataset.contratoPlan     || '—';
        document.getElementById('anularClinica').textContent      = btn.dataset.contratoClinica  || '—';
        document.getElementById('anularMonto').textContent        = '$ ' + (btn.dataset.contratoMonto || '0.00');
        document.getElementById('anularPendingCuotas').textContent = btn.dataset.contratoPendingCuotas || '0';

        var ini = btn.dataset.contratoFechaIni || '—';
        var ven = btn.dataset.contratoFechaVen || 'N/A';
        document.getElementById('anularVigencia').textContent = ini + ' → ' + ven;

        // Set hidden contrato_id — the POST action reads it server-side.
        document.getElementById('anularContratoId').value = btn.dataset.contratoId || '';

        // Reset field state
        motivoEl.value = '';
        motivoEl.classList.remove('is-invalid');
        motivoErr.style.display = 'none';
        motivoErr.textContent = '';
        // Open
        drawer.classList.add('is-open');
        backdrop.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        backdrop.setAttribute('aria-hidden', 'false');
        document.body.classList.add('anular-drawer-open');

        // Focus the textarea after transition
        setTimeout(function () { motivoEl.focus(); }, 280);
    }

    function closeDrawer() {
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        backdrop.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('anular-drawer-open');

        if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
            lastFocusedEl.focus();
        }
        lastFocusedEl = null;
    }

    // Delegate click for all .btn-anular and [data-dismiss="anular"]
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-anular');
        if (btn) {
            e.preventDefault();
            e.stopPropagation();
            openDrawer(btn);
            return;
        }

        var closer = e.target.closest('[data-dismiss="anular"]');
        if (closer) {
            e.preventDefault();
            closeDrawer();
        }
    });

    // Backdrop click
    backdrop.addEventListener('click', closeDrawer);

    // ESC key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
            closeDrawer();
        }
    });

    // Keep the reason minimum explicit and show feedback before native submit.
    form.addEventListener('submit', function (e) {
        var value = (motivoEl.value || '').trim();
        if (value.length < 10) {
            e.preventDefault();
            motivoEl.classList.add('is-invalid');
            motivoErr.textContent = 'El motivo debe tener al menos 10 caracteres.';
            motivoErr.style.display = 'block';
            motivoEl.focus();
            return;
        }
    });

    motivoEl.addEventListener('input', function () {
        if (motivoEl.value.trim().length >= 10) {
            motivoEl.classList.remove('is-invalid');
            motivoErr.style.display = 'none';
            motivoErr.textContent = '';
        }
    });
})();
JS
);

// ============================================================
// RECEIPTS DRAWER — CONTROLLER
// Renders the receipt list from data-attributes on the trigger.
// Because the drawer lives outside the table / collapse / card
// containers, its internal overflow-y:auto scrolls cleanly and is
// never clipped by .table-responsive.
// ============================================================
$this->registerJs(
    <<<JS
(function () {
    'use strict';

    var drawer    = document.getElementById('receiptsDrawer');
    var backdrop  = document.getElementById('receiptsDrawerBackdrop');
    var listEl    = document.getElementById('receiptsDrawerList');
    var subEl     = document.getElementById('receiptsDrawerSubtitle');
    var printAll  = document.getElementById('receiptsPrintAllBtn');

    if (!drawer || !backdrop || !listEl) return;

    var lastFocused = null;

    function openDrawer(btn) {
        lastFocused = btn;

        var receipts = [];
        try {
            receipts = JSON.parse(btn.dataset.receipts || '[]');
        } catch (e) {
            receipts = [];
        }

        var paymentId = btn.dataset.paymentId || '';
        subEl.textContent = receipts.length + ' recibo(s) — Pago #' + paymentId;

        // Rebuild list
        listEl.innerHTML = '';
        receipts.forEach(function (r) {
            var row = document.createElement('div');
            row.className = 'receipt-row';

            var info = document.createElement('div');
            var num  = document.createElement('div');
            num.className = 'receipt-row__num';
            num.textContent = r.number || '—';
            var date = document.createElement('div');
            date.className = 'receipt-row__date';
            date.textContent = r.date || '';
            info.appendChild(num);
            info.appendChild(date);

            var actions = document.createElement('div');
            actions.className = 'receipt-row__actions';
            var link = document.createElement('a');
            link.href = r.printUrl || '#';
            link.target = '_blank';
            link.rel = 'noopener';
            link.className = 'btn btn-sm btn-outline-success';
            link.title = 'Imprimir recibo';
            link.innerHTML = '<i class="fas fa-print"></i>';
            actions.appendChild(link);

            row.appendChild(info);
            row.appendChild(actions);
            listEl.appendChild(row);
        });

        printAll.href = btn.dataset.printAllUrl || '#';

        drawer.classList.add('is-open');
        backdrop.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        backdrop.setAttribute('aria-hidden', 'false');
        document.body.classList.add('receipts-drawer-open');

        // Move focus into the drawer for keyboard users
        setTimeout(function () {
            var first = listEl.querySelector('a, button');
            if (first) {
                first.focus();
            } else {
                drawer.querySelector('[data-dismiss="receipts"]').focus();
            }
        }, 280);
    }

    function closeDrawer() {
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        backdrop.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('receipts-drawer-open');

        if (lastFocused && typeof lastFocused.focus === 'function') {
            lastFocused.focus();
        }
        lastFocused = null;
    }

    // Delegate: open on .btn-receipts-drawer, close on [data-dismiss="receipts"]
    document.addEventListener('click', function (e) {
        var opener = e.target.closest('.btn-receipts-drawer');
        if (opener) {
            e.preventDefault();
            e.stopPropagation();
            openDrawer(opener);
            return;
        }

        var closer = e.target.closest('[data-dismiss="receipts"]');
        if (closer) {
            e.preventDefault();
            closeDrawer();
        }
    });

    backdrop.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
            closeDrawer();
        }
    });
})();
JS
);
