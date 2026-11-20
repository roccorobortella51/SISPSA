<?php

use yii\helpers\Html;
use yii\helpers\Url;
use kartik\grid\GridView;
use kartik\select2\Select2;
use app\components\UserHelper;
use app\components\AppointmentNotificationService;
use app\models\RmClinica;
use app\models\Contratos;
use app\models\Cuotas;
use app\components\ContractHelper;
use yii\web\View;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var app\models\UserDatosSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string|null $clinica_id */

// --- Detección y Carga de Clínica (para contexto) ---
$clinica = null;
$clinica_id_param = Yii::$app->request->get('clinica_id');

if (!empty($clinica_id_param)) {
    $clinica = RmClinica::findOne((int)$clinica_id_param);
    if (!$clinica) {
        $clinica = (object)['id' => (int)$clinica_id_param, 'nombre' => 'Clínica Desconocida'];
    }
}

$rol = UserHelper::getMyRol();
$permisos = ($rol == 'superadmin' || $rol == 'DIRECTOR-COMERCIALIZACIÓN' || $rol == 'Asesor' || $rol == 'Agente' || $rol == "ADMISIÓN" || $rol == "COORDINADOR-CLINICA" || $rol == "OPERACIONES-BOSQUE");

// --- BREADCRUMBS CONDICIONALES ---
if ($permisos) {
    $this->params['breadcrumbs'][] = ['label' => 'CLÍNICAS', 'url' => ['/rm-clinica/index']];
}
if ($clinica && $clinica->id !== null) {
    $this->params['breadcrumbs'][] = ['label' => Html::encode($clinica->nombre), 'url' => ['/rm-clinica/view', 'id' => $clinica->id]];
    $this->params['breadcrumbs'][] = 'AFILIADOS';
    $this->title = 'Gestión de Afiliados de ' . Html::encode($clinica->nombre);
} else {
    $this->params['breadcrumbs'][] = 'AFILIADOS';
    $this->title = 'Gestión de Afiliados';
}

// Define admin roles for clinic search filter
$isAdmin = ($rol == 'superadmin' || $rol == 'DIRECTOR-COMERCIALIZACIÓN');
$rolesSinFiltroClinica = ['GERENTE-CLINICA', 'Administrador-clinica', 'CONTROL DE CITAS', 'ADMISIÓN', 'ATENCIÓN', 'COORDINADOR-CLINICA', 'OPERACIONES-BOSQUE'];
$mostrarFiltroClinica = $isAdmin && !in_array($rol, $rolesSinFiltroClinica);

// Define roles that can access Atención Médica
$rolesAtencionMedica = ['superadmin', 'DIRECTOR-COMERCIALIZACIÓN', 'COORDINADOR-CLINICA', 'CONTROL DE CITAS', 'GERENTE-CLINICA', 'ADMISIÓN', 'ATENCIÓN', 'OPERACIONES-BOSQUE', 'GERENTE-OPERACIONES'];

// --- GET SUMMARY STATISTICS ---
$summaryStats = [];
if (isset($searchModel) && method_exists($searchModel, 'getSummaryStatistics')) {
    try {
        $params = Yii::$app->request->queryParams;
        $summaryStats = $searchModel->getSummaryStatistics($params);
    } catch (\Exception $e) {
        Yii::error("Error getting summary statistics: " . $e->getMessage(), 'affiliates-index');
        $summaryStats = [
            'total_afiliados' => 0,
            'total_contratos_activos' => 0,
            'total_contratos_suspendidos' => 0,
            'total_contratos_registrados' => 0,
            'total_contratos_anulados' => 0,
            'total_contratos_vencidos' => 0,
            'critical_delinquency' => [
                'count' => 0,
                'total_vencidas_cuotas' => 0,
                'average_vencidas' => 0,
            ],
        ];
    }
}

// --- Get clinic name for display ---
$displayClinicName = '';
try {
    if ($clinica && $clinica->id !== null) {
        $displayClinicName = Html::encode($clinica->nombre);
    } else {
        $clinicName = UserHelper::getMyClinicaName();
        if (!empty($clinicName)) {
            $displayClinicName = Html::encode($clinicName);
        } else {
            $displayClinicName = 'Todos los afiliados';
        }
    }
} catch (\Exception $e) {
    Yii::error("Error getting clinic name: " . $e->getMessage(), 'affiliates-index');
    $displayClinicName = 'Todos los afiliados';
}

// --- Build filter URLs for each card ---
$baseUrl = ['index'];
if ($clinica && $clinica->id !== null) {
    $baseUrl['clinica_id'] = $clinica->id;
}

$urlTotalAfiliados = Url::to(array_merge($baseUrl, [
    'UserDatosSearch' => ['contrato_estatus' => '']
]));

$urlActivos = Url::to(array_merge($baseUrl, [
    'UserDatosSearch' => ['contrato_estatus' => 'Activo']
]));

$urlSuspendidos = Url::to(array_merge($baseUrl, [
    'UserDatosSearch' => ['contrato_estatus' => 'Suspendido']
]));

$urlRegistrados = Url::to(array_merge($baseUrl, [
    'UserDatosSearch' => ['contrato_estatus' => 'Registrado']
]));

$urlAnulados = Url::to(array_merge($baseUrl, [
    'UserDatosSearch' => ['contrato_estatus' => 'Anulado']
]));
$urlVencidos = Url::to(array_merge($baseUrl, [
    'UserDatosSearch' => ['contrato_estatus' => 'Vencido']
]));

$urlCriticos = Url::to(array_merge($baseUrl, [
    'UserDatosSearch' => ['critical_filter' => 'true']
]));

// Get current filter for display
$currentFilter = $searchModel->contrato_estatus ?? null;
$isCriticalFilter = Yii::$app->request->get('UserDatosSearch')['critical_filter'] ?? null;

$hasActivos = ($summaryStats['total_contratos_activos'] ?? 0) > 0;
$hasSuspendidos = ($summaryStats['total_contratos_suspendidos'] ?? 0) > 0;
$hasRegistrados = ($summaryStats['total_contratos_registrados'] ?? 0) > 0;
$hasAnulados = ($summaryStats['total_contratos_anulados'] ?? 0) > 0;
$hasVencidos = ($summaryStats['total_contratos_vencidos'] ?? 0) > 0;
$hasCriticos = ($summaryStats['critical_delinquency']['count'] ?? 0) > 0;

?>

<div class="main-container">
    <input type="hidden" id="csrf-token" value="<?= Yii::$app->request->csrfToken; ?>" />

    <div class="ms-panel-header affiliates-panel-header">
        <div class="section-title">
            <span class="section-title-icon">
                <i class="fas fa-users" aria-hidden="true"></i>
            </span>
            <h1 class="section-title-text"><?= Html::encode($this->title) ?></h1>
            <?php
            if ($isCriticalFilter === 'true'):
                echo '<span class="badge badge-critical ml-2">Filtrado: Críticos (3+ cuotas vencidas)</span>';
            elseif ($currentFilter):
                $filterLabels = [
                    'Activo' => '<span class="badge badge-success ml-2">Filtrado: Activos</span>',
                    'Suspendido' => '<span class="badge badge-secondary ml-2">Filtrado: Suspendidos</span>',
                    'Registrado' => '<span class="badge badge-primary ml-2">Filtrado: Registrados</span>',
                    'Anulado' => '<span class="badge badge-danger ml-2">Filtrado: Anulados</span>',
                    'Vencido' => '<span class="badge badge-warning ml-2">Filtrado: Vencidos</span>',
                    'Pendiente' => '<span class="badge badge-info ml-2">Filtrado: Pendientes</span>',
                ];
                echo $filterLabels[$currentFilter] ?? '';
            endif;
            ?>
            <span class="section-title-count" id="affiliates-count-badge"></span>
        </div>
        <div class="affiliates-header-actions">
            <?php if ($permisos) : ?>
                <div class="section-primary-actions">
                    <?= Html::a(
                        '<i class="fas fa-file-excel" aria-hidden="true"></i><span>Cargar masivos</span>',
                        ['corporativo/index'],
                        ['class' => 'affiliate-header-button affiliate-header-button-primary']
                    ) ?>
                    <?= Html::a(
                        '<i class="fas fa-plus" aria-hidden="true"></i><span>Nuevo afiliado</span>',
                        ['create'],
                        ['class' => 'affiliate-header-button affiliate-header-button-primary']
                    ) ?>
                </div>
            <?php endif; ?>
            <?php if ($clinica && $clinica->id !== null) : ?>
                <div class="section-primary-actions">
                    <?= Html::a(
                        '<i class="fas fa-undo" aria-hidden="true"></i><span>Volver a clínica</span>',
                        ['/rm-clinica/view', 'id' => $clinica->id],
                        [
                            'class' => 'affiliate-header-button affiliate-header-button-secondary',
                            'title' => 'Volver a los detalles de la clínica',
                        ]
                    ) ?>
                </div>
            <?php endif; ?>
            <div class="section-actions">
                <button type="button" class="btn-fluent-icon" id="btn-density-toggle"
                    title="Cambiar entre filas cómodas y compactas"
                    aria-label="Cambiar espaciado de filas"
                    data-toggle="tooltip">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                    <span>Espaciado</span>
                </button>
                <div class="column-picker">
                    <button type="button" class="btn-column-picker" id="btn-column-picker"
                        title="Elige qué columnas de información aparecen en la tabla"
                        aria-label="Columnas visibles. Elige qué información aparece en la tabla."
                        aria-haspopup="true" aria-expanded="false" aria-controls="column-picker-menu"
                        data-toggle="tooltip" data-placement="bottom">
                        <i class="fas fa-columns" aria-hidden="true"></i>
                        <span>Columnas</span>
                        <span class="column-picker-count" id="column-picker-count">7 visibles</span>
                    </button>
                    <div class="column-picker-menu" id="column-picker-menu" hidden>
                        <div class="column-picker-heading">
                            <span>Columnas visibles</span>
                            <button type="button" class="column-picker-reset" id="btn-column-picker-reset">Restablecer</button>
                        </div>
                        <p class="column-picker-help">Elige qué información mostrar en la tabla.</p>
                        <label class="column-picker-option">
                            <input type="checkbox" data-grid-column="tipo">
                            <span>Tipo</span>
                        </label>
                        <label class="column-picker-option">
                            <input type="checkbox" data-grid-column="clinica">
                            <span>Clínica</span>
                        </label>
                        <label class="column-picker-option">
                            <input type="checkbox" data-grid-column="telefono">
                            <span>Teléfono</span>
                        </label>
                        <label class="column-picker-option">
                            <input type="checkbox" data-grid-column="email">
                            <span>Correo Electrónico</span>
                        </label>
                        <label class="column-picker-option">
                            <input type="checkbox" data-grid-column="asesor">
                            <span>Asesor</span>
                        </label>
                    </div>
                </div>
                <button type="button" class="btn-fluent-icon affiliate-header-button-primary" id="btn-export-csv"
                    title="Descargar los datos de la vista actual como archivo CSV"
                    aria-label="Exportar vista actual a CSV"
                    data-toggle="tooltip">
                    <i class="fas fa-download" aria-hidden="true"></i>
                    <span>Exportar</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- KPI SUMMARY CARDS — Microsoft Fluent (One Word + Hero Number) -->
    <!-- ============================================================ -->
    <div class="kpi-cards-row">

        <!-- Card 1: Total -->
        <a href="<?= $urlTotalAfiliados ?>" class="kpi-card-link" data-pjax="#affiliates-pjax"
            data-toggle="tooltip"
            data-placement="top"
            data-html="true"
            title="<strong>Total de Afiliados</strong><br>Todos los afiliados registrados en el sistema.<br><small class='text-muted'>Click para ver todos</small>">
            <div class="kpi-card primary">
                <span class="kpi-accent"></span>
                <div class="kpi-card-header">
                    <span class="kpi-icon"><i class="fas fa-users"></i></span>
                    <span class="kpi-title">Total</span>
                    <span class="kpi-arrow"><i class="fas fa-chevron-right"></i></span>
                </div>
                <div class="kpi-card-body">
                    <span class="kpi-number"><?= number_format($summaryStats['total_afiliados'] ?? 0) ?></span>
                    <span class="kpi-label">
                        <i class="fas fa-building mr-1"></i><?= $displayClinicName ?>
                    </span>
                </div>
            </div>
        </a>

        <!-- Card 2: Activos -->
        <?php if ($hasActivos): ?>
            <a href="<?= $urlActivos ?>" class="kpi-card-link" data-pjax="#affiliates-pjax"
                data-toggle="tooltip"
                data-placement="top"
                data-html="true"
                title="<strong>Afiliados Activos</strong><br>Afiliados con al menos un contrato en vigencia.<br><small class='text-muted'>Click para filtrar</small>">
                <div class="kpi-card success">
                    <span class="kpi-accent"></span>
                    <div class="kpi-card-header">
                        <span class="kpi-icon"><i class="fas fa-check-circle"></i></span>
                        <span class="kpi-title">Activos</span>
                        <span class="kpi-arrow"><i class="fas fa-chevron-right"></i></span>
                    </div>
                    <div class="kpi-card-body">
                        <span class="kpi-number"><?= number_format($summaryStats['total_contratos_activos'] ?? 0) ?></span>
                        <span class="kpi-label">
                            <i class="fas fa-calendar-check mr-1"></i>En vigencia
                        </span>
                    </div>
                </div>
            </a>
        <?php endif; ?>

        <!-- Card 3: Suspendidos -->
        <?php if ($hasSuspendidos): ?>
            <a href="<?= $urlSuspendidos ?>" class="kpi-card-link" data-pjax="#affiliates-pjax"
                data-toggle="tooltip"
                data-placement="top"
                data-html="true"
                title="<strong>Afiliados Suspendidos</strong><br>Afiliados con al menos un contrato suspendido por tener cuotas vencidas.<br><small class='text-muted'>Click para filtrar</small>">
                <div class="kpi-card danger">
                    <span class="kpi-accent"></span>
                    <div class="kpi-card-header">
                        <span class="kpi-icon"><i class="fas fa-pause-circle"></i></span>
                        <span class="kpi-title">Suspendidos</span>
                        <span class="kpi-arrow"><i class="fas fa-chevron-right"></i></span>
                    </div>
                    <div class="kpi-card-body">
                        <span class="kpi-number"><?= number_format($summaryStats['total_contratos_suspendidos'] ?? 0) ?></span>
                        <span class="kpi-label">
                            <i class="fas fa-clock mr-1"></i>Con cuotas vencidas
                        </span>
                    </div>
                </div>
            </a>
        <?php endif; ?>

        <!-- Card 4: Registrados -->
        <?php if ($hasRegistrados): ?>
            <a href="<?= $urlRegistrados ?>" class="kpi-card-link" data-pjax="#affiliates-pjax"
                data-toggle="tooltip"
                data-placement="top"
                data-html="true"
                title="<strong>Afiliados Registrados</strong><br>Afiliados con al menos un contrato registrado pendiente de activación.<br><small class='text-muted'>Click para filtrar</small>">
                <div class="kpi-card registrado">
                    <span class="kpi-accent"></span>
                    <div class="kpi-card-header">
                        <span class="kpi-icon"><i class="fas fa-clipboard-list"></i></span>
                        <span class="kpi-title">Registrados</span>
                        <span class="kpi-arrow"><i class="fas fa-chevron-right"></i></span>
                    </div>
                    <div class="kpi-card-body">
                        <span class="kpi-number"><?= number_format($summaryStats['total_contratos_registrados'] ?? 0) ?></span>
                        <span class="kpi-label">
                            <i class="fas fa-clock mr-1"></i>Pendientes
                        </span>
                    </div>
                </div>
            </a>
        <?php endif; ?>

        <!-- Card 5: Anulados -->
        <?php if ($hasAnulados): ?>
            <a href="<?= $urlAnulados ?>" class="kpi-card-link" data-pjax="#affiliates-pjax"
                data-toggle="tooltip"
                data-placement="top"
                data-html="true"
                title="<strong>Afiliados Anulados</strong><br>Afiliados sin ningún contrato vigente (todos sus contratos están anulados).<br><small class='text-muted'>Click para filtrar</small>">
                <div class="kpi-card anulado">
                    <span class="kpi-accent"></span>
                    <div class="kpi-card-header">
                        <span class="kpi-icon"><i class="fas fa-ban"></i></span>
                        <span class="kpi-title">Anulados</span>
                        <span class="kpi-arrow"><i class="fas fa-chevron-right"></i></span>
                    </div>
                    <div class="kpi-card-body">
                        <span class="kpi-number"><?= number_format($summaryStats['total_contratos_anulados'] ?? 0) ?></span>
                        <span class="kpi-label">
                            <i class="fas fa-times-circle mr-1"></i>Sin contrato
                        </span>
                    </div>
                </div>
            </a>
        <?php endif; ?>

        <!-- Card 5.1: Vencidos -->
        <?php if ($hasVencidos): ?>
            <a href="<?= $urlVencidos ?>" class="kpi-card-link" data-pjax="#affiliates-pjax"
                data-toggle="tooltip"
                data-placement="top"
                data-html="true"
                title="<strong>Afiliados Vencidos</strong><br>Afiliados cuyos contratos han superado su fecha de vigencia sin renovación.<br><small class='text-muted'>Click para filtrar</small>">
                <div class="kpi-card vencido">
                    <span class="kpi-accent"></span>
                    <div class="kpi-card-header">
                        <span class="kpi-icon"><i class="fas fa-calendar-times"></i></span>
                        <span class="kpi-title">Vencidos</span>
                        <span class="kpi-arrow"><i class="fas fa-chevron-right"></i></span>
                    </div>
                    <div class="kpi-card-body">
                        <span class="kpi-number"><?= number_format($summaryStats['total_contratos_vencidos'] ?? 0) ?></span>
                        <span class="kpi-label">
                            <i class="fas fa-hourglass-end mr-1"></i>Fuera de vigencia
                        </span>
                    </div>
                </div>
            </a>
        <?php endif; ?>

        <!-- Card 6: Críticos -->
        <?php if ($hasCriticos): ?>
            <a href="<?= $urlCriticos ?>" class="kpi-card-link" data-pjax="#affiliates-pjax"
                data-toggle="tooltip"
                data-placement="top"
                data-html="true"
                title="<strong>Afiliados Críticos</strong><br>Afiliados con 3 o más cuotas vencidas. <span class='text-warning'>¡Requieren atención inmediata!</span><br><small class='text-muted'>Click para filtrar</small>">
                <div class="kpi-card critical">
                    <span class="kpi-accent"></span>
                    <div class="kpi-card-header">
                        <span class="kpi-icon"><i class="fas fa-exclamation-triangle"></i></span>
                        <span class="kpi-title">Críticos</span>
                        <span class="kpi-arrow"><i class="fas fa-chevron-right"></i></span>
                    </div>
                    <div class="kpi-card-body">
                        <span class="kpi-number">
                            <?= number_format($summaryStats['critical_delinquency']['count'] ?? 0) ?>
                            <?php if (($summaryStats['critical_delinquency']['count'] ?? 0) > 0): ?>
                                <small class="kpi-percent">
                                    <?= round(($summaryStats['critical_delinquency']['count'] / max($summaryStats['total_contratos_suspendidos'] ?? 1, 1)) * 100) ?>%
                                </small>
                            <?php endif; ?>
                        </span>
                        <span class="kpi-label">
                            <i class="fas fa-exclamation-circle mr-1"></i>3+ cuotas vencidas
                        </span>
                    </div>
                </div>
            </a>
        <?php endif; ?>
    </div>

    <!-- ============================================================ -->
    <!-- GRID VIEW - Main Affiliates Table                            -->
    <!-- ============================================================ -->
    <div class="ms-panel ms-panel-fh border-indigo affiliates-panel">
        <div class="ms-panel-body">

            <!-- EYE-CATCHING TOP SCROLLBAR -->
            <div class="top-scrollbar-shell">
                <span class="top-scrollbar-hint">
                    <i class="fas fa-arrows-alt-h"></i> Deslizar
                </span>

                <button type="button"
                    class="top-scrollbar-arrow top-scrollbar-arrow-left"
                    aria-label="Desplazar a la izquierda"
                    title="Desplazar a la izquierda">
                    <i class="fas fa-chevron-left"></i>
                </button>

                <div class="top-native-scrollbar">
                    <div class="top-native-dummy"></div>
                </div>

                <button type="button"
                    class="top-scrollbar-arrow top-scrollbar-arrow-right"
                    aria-label="Desplazar a la derecha"
                    title="Desplazar a la derecha">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>

            <!-- PJAX CONTAINER -->
            <?php Pjax::begin([
                'id'                 => 'affiliates-pjax',
                'timeout'            => 5000,
                'enablePushState'    => false,
                'enableReplaceState' => false,
                'linkSelector'       => 'a[data-pjax="#affiliates-pjax"]',
                'clientOptions'      => [
                    'cache' => false,
                    'scrollTo' => false,
                ],
            ]); ?>

            <div class="table-responsive table-responsive-scroll" id="grid-scroll-container">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'resizableColumns' => false,
                    'bordered' => false,
                    'responsiveWrap' => false,
                    'persistResize' => false,
                    'filterModel' => $searchModel,
                    'rowOptions' => function ($model, $key, $index, $grid) {
                        $classes = 'affiliate-row ' . ($index % 2 === 0 ? 'affiliate-row-even' : 'affiliate-row-odd');
                        return ['class' => $classes];
                    },
                    'columns' => [
                        [
                            'class' => 'yii\grid\SerialColumn',
                            'header' => '#',
                            'headerOptions' => ['class' => 'col-serial-header'],
                            'contentOptions' => ['class' => 'col-serial-cell'],
                        ],
                        [
                            'class' => 'yii\grid\DataColumn',
                            'header' => 'Acciones',
                            'options' => ['class' => 'col-acciones-header'],
                            'headerOptions' => ['class' => 'col-acciones-header'],
                            'contentOptions' => ['class' => 'col-acciones-cell'],
                            'format' => 'raw',
                            'value' => function ($model) use ($clinica, $rol, $rolesAtencionMedica) {
                                $profileParams = ['view', 'id' => $model->id];
                                $contractParams = ['update', 'id' => $model->id];
                                if ($clinica && $clinica->id !== null) {
                                    $profileParams['clinica_id'] = $clinica->id;
                                    $contractParams['clinica_id'] = $clinica->id;
                                }

                                $items = [
                                    Html::a(
                                        '<i class="fas fa-eye" aria-hidden="true"></i>',
                                        Url::to($profileParams),
                                        [
                                            'class' => 'grid-action-item action-view',
                                            'title' => 'Ver Perfil',
                                            'aria-label' => 'Ver Perfil',
                                            'data-pjax' => '0',
                                        ]
                                    ),
                                ];

                                if ($rol === 'superadmin' || $rol === 'DIRECTOR-COMERCIALIZACIÓN') {
                                    $items[] = Html::a(
                                        '<i class="fas fa-pencil-alt" aria-hidden="true"></i>',
                                        Url::to($contractParams),
                                        [
                                            'class' => 'grid-action-item action-update',
                                            'title' => 'Editar Afiliado',
                                            'aria-label' => 'Editar Afiliado',
                                            'data-pjax' => '0',
                                        ]
                                    );
                                }

                                if (!empty($model->telefono) && preg_match('/\d/', $model->telefono)) {
                                    $affiliateName = trim(($model->nombres ?? '') . ' ' . ($model->apellidos ?? ''));
                                    $pendingInstallments = Cuotas::getPendingCuotasForUser($model->id);
                                    $nextInstallment = $pendingInstallments[0] ?? null;

                                    if ($nextInstallment) {
                                        $installmentAmount = $nextInstallment->monto_usd !== null
                                            ? (float)$nextInstallment->monto_usd
                                            : (float)$nextInstallment->monto;
                                        $dueDate = !empty($nextInstallment->fecha_vencimiento)
                                            ? Yii::$app->formatter->asDate($nextInstallment->fecha_vencimiento, 'php:d/m/Y')
                                            : 'No disponible';
                                        $installmentContract = $nextInstallment->contrato;
                                        $planName = $installmentContract && $installmentContract->plan
                                            ? $installmentContract->plan->nombre
                                            : null;
                                        $message = "Hola {$affiliateName}, le recordamos que tiene pendiente el pago de una cuota de su plan de salud SISPSA.\n\n";
                                        $message .= "• Cuota: #" . (int)$nextInstallment->numero_cuota . "\n";
                                        $message .= "• Monto a pagar: " . Yii::$app->formatter->asCurrency($installmentAmount, 'USD') . "\n";
                                        $message .= "• Fecha de vencimiento: {$dueDate}\n";
                                        if ($planName) {
                                            $message .= "• Plan: {$planName}\n";
                                        }
                                        if ($installmentContract && $installmentContract->nrocontrato) {
                                            $message .= "• Contrato: {$installmentContract->nrocontrato}\n";
                                        }
                                        $message .= "\nSi ya realizó el pago, puede ignorar este recordatorio. Para consultar opciones de pago, comuníquese con SISPSA.";
                                        $whatsAppLink = AppointmentNotificationService::generateWhatsAppLink($model->telefono, $message);

                                        if ($whatsAppLink) {
                                            $items[] = Html::a(
                                                '<i class="fab fa-whatsapp" aria-hidden="true"></i>',
                                                $whatsAppLink,
                                                [
                                                    'class' => 'grid-action-item action-whatsapp',
                                                    'target' => '_blank',
                                                    'rel' => 'noopener noreferrer',
                                                    'title' => 'Abrir WhatsApp con el monto y vencimiento de la próxima cuota pendiente',
                                                    'aria-label' => 'Recordatorio de Pago',
                                                ]
                                            );
                                        }
                                    }
                                }

                                $items[] = Html::a(
                                    '<i class="fas fa-file-contract" aria-hidden="true"></i>',
                                    ['/contratos/index-list', 'user_id' => $model->id],
                                    [
                                        'class' => 'grid-action-item action-contracts',
                                        'title' => 'Ver Contratos',
                                        'aria-label' => 'Ver Contratos',
                                        'data-pjax' => '0',
                                    ]
                                );

                                if ($model->user_datos_type_id == 1 || $model->user_datos_type_id == 2) {
                                    $items[] = Html::a(
                                        '<i class="fas fa-file-invoice-dollar" aria-hidden="true"></i>',
                                        ['/contratos/index', 'user_id' => $model->id],
                                        [
                                            'class' => 'grid-action-item action-pagos',
                                            'title' => 'Ver Pagos',
                                            'aria-label' => 'Ver Pagos',
                                            'data-pjax' => '0',
                                        ]
                                    );
                                }

                                if (in_array($rol, $rolesAtencionMedica, true) && $model->clinica_id) {
                                    $hasActiveContract = \app\models\Contratos::find()
                                        ->where(['user_id' => $model->id, 'estatus' => 'Activo'])
                                        ->exists();

                                    if ($hasActiveContract) {
                                        $items[] = Html::a(
                                            '<i class="fas fa-heartbeat" aria-hidden="true"></i>',
                                            '#',
                                            [
                                                'class' => 'grid-action-item action-atencion atencion-btn',
                                                'title' => 'Atención Médica',
                                                'aria-label' => 'Atención Médica',
                                                'data-pjax' => '0',
                                                'data' => [
                                                    'url-siniestro' => Url::to(['/sis-siniestro/index', 'user_id' => $model->id, 'modo' => 'siniestro', 'clinica_id' => $clinica ? $clinica->id : null]),
                                                    'url-cita' => Url::to(['/sis-siniestro/index', 'user_id' => $model->id, 'modo' => 'cita', 'clinica_id' => $clinica ? $clinica->id : null]),
                                                ],
                                            ]
                                        );
                                    }
                                }

                                return Html::tag(
                                    'div',
                                    implode('', $items),
                                    ['class' => 'grid-row-actions']
                                );
                            },
                        ],
                        [
                            'label' => 'Afiliado',
                            'attribute' => 'nombre_completo',
                            'value' => function ($model) {
                                $nombres = Html::encode($model->nombres ?? '');
                                $apellidos = Html::encode($model->apellidos ?? '');
                                return trim($nombres . ' ' . $apellidos);
                            },
                            'format' => 'ntext',
                            'headerOptions' => ['class' => 'col-afiliado-header'],
                            'contentOptions' => ['class' => 'col-afiliado-cell'],
                            'filterInputOptions' => [
                                'placeholder'  => 'Buscar por nombre o apellido…',
                                'class'        => 'form-control text-center',
                                'autocomplete' => 'off',
                            ],
                        ],
                        [
                            'label' => 'Cédula / Pasaporte',
                            'attribute' => 'cedula',
                            'value' => function ($model) {
                                $tipoCedula = $model->tipo_cedula ?? '';
                                $numeroCedula = $model->cedula ?? '';
                                $consecutivo = '';

                                if (isset($model->consecutivo_menor) && $model->consecutivo_menor !== null && $model->consecutivo_menor !== '') {
                                    $consecutivo = str_pad((int)$model->consecutivo_menor, 2, '0', STR_PAD_LEFT);
                                }

                                if ($tipoCedula === 'P') {
                                    return '<div class="cedula-grande-container cedula-passport">
                                        <div class="cedula-grande-text">
                                            <i class="fas fa-passport" style="font-size: 1.32rem; margin-right: 8px; color: #0078d4;"></i>
                                            PASAPORTE: ' . $tipoCedula . '-' . $numeroCedula . '
                                        </div>
                                    </div>';
                                }

                                if ($tipoCedula === 'Menor Sin Cédula') {
                                    if (!empty($consecutivo)) {
                                        return '<div class="cedula-grande-container menor-sin-cedula"><div class="cedula-grande-text">SIN CÉDULA-' . $numeroCedula . '-<span class="consecutivo-grande">' . $consecutivo . '</span></div></div>';
                                    } else {
                                        return '<div class="cedula-grande-container menor-sin-cedula"><div class="cedula-grande-text">SIN CÉDULA-' . $numeroCedula . '</div></div>';
                                    }
                                }

                                if (!empty($numeroCedula) && !empty($tipoCedula) && $tipoCedula !== 'Menor Sin Cédula' && $tipoCedula !== 'P') {
                                    $esMenorEdad = false;
                                    $edad = null;
                                    if (!empty($model->fechanac)) {
                                        try {
                                            $fechaNac = new DateTime($model->fechanac);
                                            $hoy = new DateTime();
                                            $edad = $fechaNac->diff($hoy)->y;
                                            $esMenorEdad = ($edad < 18);
                                        } catch (\Exception $e) {
                                        }
                                    }
                                    return '<div class="cedula-grande-container cedula-normal"><div class="cedula-grande-text">' . $tipoCedula . '-' . $numeroCedula . '</div>' . ($esMenorEdad ? '<div class="edad-etiqueta">MENOR (' . $edad . ' años)</div>' : '') . '</div>';
                                }

                                if (!empty($tipoCedula) && empty($numeroCedula) && $tipoCedula !== 'Menor Sin Cédula' && $tipoCedula !== 'P') {
                                    return '<div class="cedula-grande-container cedula-pendiente"><div class="cedula-grande-text">' . $tipoCedula . '</div><div class="estado-etiqueta">PENDIENTE DE NÚMERO</div></div>';
                                }

                                return '<div class="cedula-grande-container sin-cedula"><div class="cedula-grande-text">SIN REGISTRO</div></div>';
                            },
                            'format' => 'raw',
                            'headerOptions' => ['class' => 'col-cedula-header'],
                            'contentOptions' => function ($model) {
                                $classes = 'col-cedula-cell text-center';
                                $tipo = $model->tipo_cedula ?? '';
                                if ($tipo === 'Menor Sin Cédula') {
                                    $classes .= ' bg-menor-sin-cedula';
                                } elseif ($tipo === 'P') {
                                    $classes .= ' bg-passport';
                                } elseif (!empty($model->cedula)) {
                                    $classes .= ' bg-cedula-normal';
                                }
                                return ['class' => $classes];
                            },
                            'filterInputOptions' => [
                                'placeholder' => 'Buscar cédula/pasaporte',
                                'class' => 'form-control text-center',
                            ],
                        ],
                        [
                            'label' => 'Estatus',
                            'format' => 'raw',
                            'value' => function ($model) {
                                $badge = ContractHelper::generateContractStatusBadge($model);
                                $url = \yii\helpers\Url::to(['estatus-detalle', 'id' => $model->id]);
                                return \yii\helpers\Html::a(
                                    $badge . \yii\helpers\Html::tag(
                                        'span',
                                        \yii\helpers\Html::tag('i', '', ['class' => 'fas fa-chevron-right', 'aria-hidden' => 'true']),
                                        ['class' => 'estatus-trigger-indicator', 'aria-hidden' => 'true']
                                    ),
                                    '#',
                                    [
                                        'class' => 'estatus-trigger',
                                        'data-estatus-id' => $model->id,
                                        'data-estatus-url' => $url,
                                        'title' => 'Haz clic para ver más información sobre este estatus',
                                        'aria-label' => 'Ver más información sobre el estatus del afiliado',
                                    ]
                                );
                            },
                            'attribute' => 'contrato_estatus',
                            'filter' => \kartik\select2\Select2::widget([
                                'model' => $searchModel,
                                'attribute' => 'contrato_estatus',
                                'data' => array_merge(
                                    Contratos::getStatusOptions(),
                                    ['sin_contrato' => 'Sin Contrato']
                                ),
                                'options' => [
                                    'placeholder' => 'Filtrar por estatus',
                                    'class' => 'form-control'
                                ],
                                'pluginOptions' => [
                                    'allowClear' => true,
                                ],
                            ]),
                            'contentOptions' => function ($model) {
                                $classes = ContractHelper::getContractStatusCellClasses($model);
                                if (is_array($classes)) {
                                    $classes['class'] = ($classes['class'] ?? '') . ' col-estatus-cell';
                                } else {
                                    $classes = ['class' => 'col-estatus-cell'];
                                }
                                return $classes;
                            },
                            'headerOptions' => [
                                'class' => 'col-estatus-header',
                                'title' => 'Estado actual del contrato. Clic para ver detalle completo.',
                            ],
                        ],
                        [
                            'attribute' => 'user_datos_type_id',
                            'hAlign' => 'center',
                            'label' => 'Tipo',
                            'value' => function ($model) {
                                return $model->userDatosType ? $model->userDatosType->nombre : null;
                            },
                            'filter' => Select2::widget([
                                'model' => $searchModel,
                                'attribute' => 'user_datos_type_id',
                                'data' => app\models\UserDatosType::getList(),
                                'options' => ['placeholder' => 'Filtrar'],
                                'pluginOptions' => [
                                    'allowClear' => true
                                ],
                            ]),
                            'headerOptions' => ['class' => 'col-tipo-header'],
                            'contentOptions' => ['class' => 'col-tipo-cell'],
                        ],
                        [
                            'attribute' => 'clinica_id',
                            'label' => 'Clínica',
                            'value' => function ($model) {
                                return $model->clinica ? Html::encode($model->clinica->nombre) : 'No asignada';
                            },
                            'format' => 'raw',
                            'filter' => $mostrarFiltroClinica ? Select2::widget([
                                'model' => $searchModel,
                                'attribute' => 'clinica_id',
                                'data' => \yii\helpers\ArrayHelper::map(
                                    \app\models\RmClinica::find()->orderBy('nombre')->all(),
                                    'id',
                                    'nombre'
                                ),
                                'options' => ['placeholder' => 'Filtrar Clínica'],
                                'pluginOptions' => [
                                    'allowClear' => true
                                ],
                            ]) : false,
                            'headerOptions' => ['class' => 'col-clinica-header'],
                            'contentOptions' => ['class' => 'col-clinica-cell'],
                        ],
                        [
                            'attribute' => 'afiliado_corporativo_id',
                            'label' => 'Corporativo',
                            'value' => function ($model) {
                                if ($model->user_datos_type_id == 2 && $model->corporativo) {
                                    $name = Html::encode($model->corporativo->nombre);

                                    $colorPalettes = [
                                        ['#dbeafe', '#93c5fd', '#3b82f6', '#1e40af', '#2563eb'],
                                        ['#d1fae5', '#6ee7b7', '#10b981', '#065f46', '#059669'],
                                        ['#ede9fe', '#c4b5fd', '#8b5cf6', '#5b21b6', '#7c3aed'],
                                        ['#fef3c7', '#fcd34d', '#f59e0b', '#92400e', '#d97706'],
                                        ['#fce7f3', '#f9a8d4', '#ec4899', '#9d174d', '#db2777'],
                                        ['#ccfbf1', '#5eead4', '#14b8a6', '#115e59', '#0d9488'],
                                        ['#fecaca', '#f87171', '#ef4444', '#991b1b', '#dc2626'],
                                        ['#e0e7ff', '#818cf8', '#4f46e5', '#312e81', '#4338ca'],
                                        ['#cffafe', '#67e8f9', '#06b6d4', '#164e63', '#0891b2'],
                                        ['#fce4ec', '#f48fb1', '#e91e63', '#880e4f', '#c2185b'],
                                        ['#e8f5e9', '#81c784', '#4caf50', '#1b5e20', '#388e3c'],
                                        ['#fff3e0', '#ffb74d', '#ff9800', '#e65100', '#f57c00'],
                                        ['#f3e5f5', '#ce93d8', '#9c27b0', '#4a148c', '#7b1fa2'],
                                        ['#e0f7fa', '#80deea', '#00bcd4', '#006064', '#00838f'],
                                        ['#fff8e1', '#ffd54f', '#ffc107', '#f57f17', '#f9a825'],
                                        ['#efebe9', '#a1887f', '#795548', '#3e2723', '#5d4037'],
                                    ];

                                    $hash = abs(crc32($name));
                                    $colorIndex = $hash % count($colorPalettes);
                                    $palette = $colorPalettes[$colorIndex];
                                    list($bg1, $bg2, $border, $text, $icon) = $palette;

                                    $style = sprintf(
                                        'background: linear-gradient(135deg, %s 0%%, %s 100%%); border-color: %s; color: %s;',
                                        $bg1,
                                        $bg2,
                                        $border,
                                        $text
                                    );
                                    $iconStyle = sprintf('color: %s;', $icon);

                                    return sprintf(
                                        '<span class="corporativo-badge" style="%s"><i class="fas fa-building mr-2" style="%s"></i> %s</span>',
                                        $style,
                                        $iconStyle,
                                        $name
                                    );
                                }
                                return '<span class="no-corporativo-badge"><i class="fas fa-user mr-2"></i> No aplica</span>';
                            },
                            'filter' => \kartik\select2\Select2::widget([
                                'model' => $searchModel,
                                'attribute' => 'afiliado_corporativo_id',
                                'data' => \yii\helpers\ArrayHelper::map(
                                    \app\models\Corporativo::find()
                                        ->where(['estatus' => 'Activo'])
                                        ->orderBy('nombre')
                                        ->all(),
                                    'id',
                                    'nombre'
                                ),
                                'options' => [
                                    'placeholder' => 'Filtrar corporativo',
                                    'class' => 'form-control'
                                ],
                                'pluginOptions' => [
                                    'allowClear' => true
                                ],
                            ]),
                            'headerOptions' => ['class' => 'col-corporativo-header'],
                            'contentOptions' => ['class' => 'col-corporativo-cell text-center'],
                            'format' => 'raw',
                        ],
                        [
                            'attribute' => 'created_at',
                            'hAlign' => 'center',
                            'vAlign' => 'middle',
                            'label' => 'Fecha Alta',
                            'value' => function ($model, $key, $index, $widget) {
                                return !empty($model->created_at) ? Yii::$app->formatter->asDate($model->created_at, 'd/M/Y') : '';
                            },
                            'width' => '10%',
                            'filterType' => \kartik\grid\GridView::FILTER_DATE_RANGE,
                            'format' => 'raw',
                            'headerOptions' => ['class' => 'col-fecha-header'],
                            'contentOptions' => ['class' => 'col-fecha-cell'],
                            'filterInputOptions' => ['placeholder' => 'Seleccione un rango de fechas', 'class' => 'form-control'],
                            'filterWidgetOptions' => [
                                'presetDropdown' => true,
                                'pluginOptions' => [
                                    'locale' => [
                                        'format' => 'DD/MM/YYYY',
                                        'separator' => ' a ',
                                    ],
                                    'placeholder' => 'Fecha de creación',
                                ],
                                'pluginEvents' => [
                                    "apply.daterangepicker" => "function() { $('.grid-view').yiiGridView('applyFilter') }",
                                ]
                            ],
                        ],
                        [
                            'attribute' => 'telefono',
                            'label' => 'Teléfono',
                            'format' => 'raw',
                            'value' => function ($model) {
                                if (!empty($model->telefono)) {
                                    return Html::encode($model->telefono);
                                }
                                return '';
                            },
                            'headerOptions' => ['class' => 'col-telefono-header'],
                            'contentOptions' => ['class' => 'col-telefono-cell text-center'],
                            'filterInputOptions' => [
                                'placeholder' => 'Buscar teléfono',
                                'class' => 'form-control text-center',
                            ],
                        ],
                        [
                            'attribute' => 'email',
                            'label' => 'Correo Electrónico',
                            'format' => 'raw',
                            'value' => function ($model) {
                                if (!empty($model->email)) {
                                    return Html::encode($model->email);
                                }
                                return '';
                            },
                            'headerOptions' => ['class' => 'col-email-header'],
                            'contentOptions' => ['class' => 'col-email-cell text-center'],
                            'filterInputOptions' => [
                                'placeholder' => 'Buscar por correo',
                                'class' => 'form-control text-center',
                            ],
                        ],
                        [
                            'label' => 'Asesor',
                            'format' => 'raw',
                            'value' => function ($model) {
                                if ($model->asesor && $model->asesor->userDatos) {
                                    $ud = $model->asesor->userDatos;
                                    $fullName = trim(($ud->nombres ?? '') . ' ' . ($ud->apellidos ?? ''));
                                    if (!empty($fullName)) {
                                        return Html::encode($fullName);
                                    }
                                }
                                return '';
                            },
                            'headerOptions' => ['class' => 'col-asesor-header'],
                            'contentOptions' => ['class' => 'col-asesor-cell text-center'],
                        ],
                    ],
                ]); ?>
            </div>

            <?php Pjax::end(); ?>

        </div>

    </div>

    <!-- ============================================================ -->
    <!-- FLUENT DRAWER — Estatus Detalle                             -->
    <!-- ============================================================ -->
    <div class="fluent-drawer-backdrop" id="estatus-drawer-backdrop" aria-hidden="true"></div>

    <aside class="fluent-drawer"
        id="estatus-drawer"
        role="dialog"
        aria-modal="true"
        aria-labelledby="estatus-drawer-title"
        aria-hidden="true">

        <header class="fluent-drawer-header">
            <div class="fluent-drawer-title-wrap">
                <span class="fluent-drawer-eyebrow">Detalle</span>
                <h2 class="fluent-drawer-title" id="estatus-drawer-title">
                    Estatus del contrato
                </h2>
            </div>
            <button type="button"
                class="fluent-drawer-close"
                id="estatus-drawer-close"
                aria-label="Cerrar panel"
                title="Cerrar (ESC)">
                <i class="fas fa-times"></i>
            </button>
        </header>

        <div class="fluent-drawer-content" id="estatus-drawer-content">
            <div class="fluent-drawer-loading">
                <div class="fluent-drawer-spinner"></div>
                <span>Cargando detalle…</span>
            </div>
        </div>

        <footer class="fluent-drawer-footer">
            <button type="button"
                class="btn-drawer btn-drawer-ghost"
                id="estatus-drawer-dismiss">
                Cerrar
            </button>
        </footer>
    </aside>

</div>

<?php
$js = <<<'JS'
// 1. EVENTO PARA ABRIR EL MODAL
$(document).on('click', '.atencion-btn', function(e) {
    e.preventDefault(); 
    
    var urlSiniestro = $(this).data('url-siniestro');
    var urlCita = $(this).data('url-cita');

    var contentHtml = 
        '<p class="text-xl mt-4 mb-5 font-weight-bold">¿Desea registrar una Atención o programar una Cita?</p>' +
        '<div class="d-flex justify-content-center w-100 mt-5">' +
            '<a href="' + urlSiniestro + '" class="btn-base btn-danger btn-lg mx-4 px-5 py-4" style="color: white; text-decoration: none; font-size: 1.5rem; min-width: 250px;">' +
                '<i class="fas fa-hand-holding-medical me-3"></i> ATENCION' +
            '</a>' +
            '<a href="' + urlCita + '" class="btn-base btn-success btn-lg mx-4 px-5 py-4" style="color: white; text-decoration: none; font-size: 1.5rem; min-width: 250px;">' +
                '<i class="fas fa-calendar-check me-3"></i> CITA' +
            '</a>' +
        '</div>';

    var footerHtml = 
        '<button type="button" class="btn-base btn-gray btn-lg mt-4 btn-cerrar-swal">' +
            'CERRAR' +
        '</button>';

    Swal.fire({
        title: 'Selecciona una Opción',
        icon: 'question',
        showCloseButton: true,
        width: '50%',       
        padding: '2em',     
        showConfirmButton: false, 
        showDenyButton: false,     
        showCancelButton: false,    
        buttonsStyling: false, 
        html: contentHtml,
        footer: footerHtml 
    });
});

// 2. EVENTO GLOBAL PARA CERRAR EL MODAL
$(document).on('click', '.btn-cerrar-swal', function(e) {
    e.preventDefault();
    Swal.close();
});

// 3. ROBUST TOOLTIP MANAGEMENT SYSTEM
$(document).ready(function() {
    function initAllTooltips() {
        $('.kpi-card-link').tooltip('dispose');
        $('[data-toggle="tooltip"]').tooltip('dispose');
        
        try {
            $('.kpi-card-link').tooltip({
                trigger: 'hover',
                delay: { "show": 200, "hide": 100 },
                container: 'body',
                boundary: 'window',
                html: true,
                template: '<div class="tooltip kpi-tooltip" role="tooltip"><div class="arrow"></div><div class="tooltip-inner"></div></div>'
            });
            
            $('[data-toggle="tooltip"]').tooltip({
                trigger: 'hover',
                delay: { "show": 100, "hide": 100 },
                container: 'body',
                boundary: 'window',
                html: true
            });
        } catch (error) {
            console.error('Error initializing tooltips:', error);
        }
    }
    
    initAllTooltips();
    
    $(document).on('pjax:complete yiiGridViewUpdated', function() {
        setTimeout(initAllTooltips, 100);
    });
    
    $(document).on('click', '.contract-tooltip strong', function(e) {
        e.stopPropagation();
        var text = $(this).text();
        if (text.includes('Contrato #') || text.includes('Número:')) {
            var contractNum = text.replace('Contrato #', '').replace('Número: ', '').trim();
            navigator.clipboard.writeText(contractNum).then(function() {
                var badgeElement = $(e.target).closest('[data-toggle="tooltip"]');
                var originalText = badgeElement.text();
                var originalTitle = badgeElement.attr('title');
                badgeElement.text('✓ Copiado!');
                badgeElement.attr('title', 'Número de contrato copiado: ' + contractNum);
                badgeElement.tooltip('update').tooltip('show');
                setTimeout(function() {
                    badgeElement.text(originalText);
                    badgeElement.attr('title', originalTitle);
                    badgeElement.tooltip('update');
                }, 1500);
            });
        }
    });
    
    function highlightImportantStatuses() {
        $('.badge-danger, .badge-warning, .badge-secondary').each(function() {
            if (!$(this).hasClass('highlighted')) {
                $(this).addClass('highlighted');
                $(this).css({
                    'animation': 'pulse 2s infinite',
                    'border': '2px solid rgba(255,255,255,0.3)'
                });
            }
        });
    }
    
    highlightImportantStatuses();
    $(document).on('pjax:complete yiiGridViewUpdated', function() {
        setTimeout(highlightImportantStatuses, 150);
    });
});

// 4. LIVE SEARCH — Debounced PJAX via event delegation
$(document).ready(function () {
    var debounceMs = 400;
    var timer      = null;
    var lastQuery  = '';

    var INPUT_NAME     = 'UserDatosSearch[nombre_completo]';
    var INPUT_SELECTOR = 'input[name="' + INPUT_NAME + '"]';
    var PJAX_CONTAINER = '#affiliates-pjax';

    function getInput() {
        return $(INPUT_SELECTOR);
    }

    function buildUrl() {
        var params = new URLSearchParams(window.location.search);
        var val = $.trim(getInput().val() || '');
        if (val === '') {
            params.delete(INPUT_NAME);
        } else {
            params.set(INPUT_NAME, val);
        }
        params.delete('page');
        var action = window.location.pathname || window.location.href.split('?')[0];
        var qs = params.toString();
        return action + (qs ? '?' + qs : '');
    }

    function triggerSearch(force) {
        var $inp  = getInput();
        var $pjax = $(PJAX_CONTAINER);
        if (!$inp.length || !$pjax.length) return;

        var currentQuery = $.trim($inp.val() || '');
        if (!force && currentQuery === lastQuery) return;
        lastQuery = currentQuery;

        var url = buildUrl();

        if (window.history && window.history.pushState) {
            window.history.pushState({ gridFilter: true }, '', url);
        }

        $pjax.addClass('pjax-loading');

        $.pjax({
            url: url,
            container: PJAX_CONTAINER,
            push: false,
            replace: false,
            timeout: 5000,
            scrollTo: false,
            cache: false,
            fragment: PJAX_CONTAINER,
        });
    }

    $(document).off('input.liveSearch').on('input.liveSearch', INPUT_SELECTOR, function () {
        clearTimeout(timer);
        timer = setTimeout(function () { triggerSearch(false); }, debounceMs);
    });

    $(document).off('keydown.liveSearch').on('keydown.liveSearch', INPUT_SELECTOR, function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            clearTimeout(timer);
            triggerSearch(true);
        }
    });

    $(document).off('blur.liveSearch').on('blur.liveSearch', INPUT_SELECTOR, function () {
        var $self = $(this);
        setTimeout(function () {
            if (!$self.closest('body').length) return;
            if (timer) {
                clearTimeout(timer);
                timer = null;
                triggerSearch(false);
            }
        }, 0);
    });

    $(document).off('focus.yiiKill').on('focus.yiiKill', INPUT_SELECTOR, function () {
        $(this).off('change.yiiGridView keydown.yiiGridView');
    });

    $(document).off('submit.liveSearch').on('submit.liveSearch', 'form', function (e) {
        var $form = $(this);
        if (!$form.find(INPUT_SELECTOR).length) return;
        var activeEl = document.activeElement;
        var fromNombreInput = activeEl && $(activeEl).is(INPUT_SELECTOR);
        if (!fromNombreInput) return;
        e.preventDefault();
        clearTimeout(timer);
        triggerSearch(true);
    });

    var initParams = new URLSearchParams(window.location.search);
    lastQuery = $.trim(initParams.get(INPUT_NAME) || '');

    $(document)
        .off('pjax:end.liveSearch pjax:error.liveSearch pjax:timeout.liveSearch')
        .on('pjax:end.liveSearch pjax:error.liveSearch pjax:timeout.liveSearch', function (e) {
            if (e.target && e.target.id !== 'affiliates-pjax') return;
            $(PJAX_CONTAINER).removeClass('pjax-loading');
        });

    $(window).off('popstate.liveSearch').on('popstate.liveSearch', function () {
        var url = window.location.href;
        var $pjax = $(PJAX_CONTAINER);
        $pjax.addClass('pjax-loading');
        $.pjax({
            url: url,
            container: PJAX_CONTAINER,
            push: false,
            replace: true,
            timeout: 5000,
            scrollTo: false,
            cache: false,
            fragment: PJAX_CONTAINER,
        });
        setTimeout(function () {
            var params = new URLSearchParams(window.location.search);
            var newVal = params.get(INPUT_NAME) || '';
            var $fresh = getInput();
            if ($fresh.length && $fresh.val() !== newVal) {
                $fresh.val(newVal);
                lastQuery = $.trim(newVal);
            }
        }, 0);
    });
});

// 5. EYE-CATCHING DUAL SCROLLBAR SYSTEM
$(document).ready(function () {
    var $gridWrapper = $('#grid-scroll-container');
    var $shell       = $('.top-scrollbar-shell');
    var $top         = $('.top-native-scrollbar');
    var $dummy       = $('.top-native-dummy');
    var $arrowLeft   = $('.top-scrollbar-arrow-left');
    var $arrowRight  = $('.top-scrollbar-arrow-right');

    var $activeScroller = $();
    var syncingFrom     = null;

    if (!$gridWrapper.length || !$shell.length || !$top.length) return;

    function getActiveGridScroller() {
        var $candidates = $gridWrapper.find('*').addBack();
        var best = null;
        var bestWidth = 0;
        $candidates.each(function () {
            var el = this;
            if (!el || !el.clientWidth) return;
            if (el.scrollWidth > el.clientWidth + 1 && el.scrollWidth > bestWidth) {
                best = el;
                bestWidth = el.scrollWidth;
            }
        });
        return best ? $(best) : $gridWrapper;
    }

    function syncBars(source) {
        var gridEl = $activeScroller.get(0);
        var topEl  = $top.get(0);
        if (!gridEl || !topEl) return;
        if (source === 'top') {
            if (syncingFrom === 'grid') return;
            syncingFrom = 'top';
            gridEl.scrollLeft = topEl.scrollLeft;
            syncingFrom = null;
            return;
        }
        if (source === 'grid') {
            if (syncingFrom === 'top') return;
            syncingFrom = 'grid';
            topEl.scrollLeft = gridEl.scrollLeft;
            syncingFrom = null;
        }
    }

    function getMaxScrollWidth() {
        var maxWidth = 0;
        $gridWrapper.find('table').each(function () {
            if (this.scrollWidth > maxWidth) maxWidth = this.scrollWidth;
        });
        if ($gridWrapper[0] && $gridWrapper[0].scrollWidth > maxWidth) {
            maxWidth = $gridWrapper[0].scrollWidth;
        }
        if ($activeScroller[0] && $activeScroller[0].scrollWidth > maxWidth) {
            maxWidth = $activeScroller[0].scrollWidth;
        }
        return maxWidth;
    }

    function refreshTopBar() {
        $activeScroller = getActiveGridScroller();
        var gridEl = $activeScroller.get(0);
        if (!gridEl || !$top.length || !$dummy.length) return;
        var scrollWidth   = getMaxScrollWidth();
        var viewportWidth = gridEl.clientWidth;
        var hasHorizontalScroll = scrollWidth > (viewportWidth + 1);
        if (hasHorizontalScroll) {
            $dummy.css('width', (scrollWidth + 20) + 'px');
            $shell.css('display', 'flex');
            setTimeout(function () {
                var maxScroll = scrollWidth - $top[0].clientWidth;
                if ($top[0].scrollLeft > maxScroll) {
                    $top[0].scrollLeft = maxScroll;
                }
            }, 20);
            syncBars('grid');
        } else {
            $shell.hide();
        }
    }

    $top.off('scroll.dual').on('scroll.dual', function () { syncBars('top'); });

    function scrollByStep(direction) {
        var gridEl = $activeScroller.get(0);
        if (!gridEl) return;
        var step = Math.max(240, Math.floor(gridEl.clientWidth * 0.6));
        var target = gridEl.scrollLeft + (direction * step);
        var maxScroll = gridEl.scrollWidth - gridEl.clientWidth;
        if (target < 0) target = 0;
        if (target > maxScroll) target = maxScroll;
        if ('scrollBehavior' in document.documentElement.style) {
            gridEl.scrollTo({ left: target, behavior: 'smooth' });
        } else {
            gridEl.scrollLeft = target;
        }
    }

    $arrowLeft.off('click.dual').on('click.dual', function (e) { e.preventDefault(); scrollByStep(-1); });
    $arrowRight.off('click.dual').on('click.dual', function (e) { e.preventDefault(); scrollByStep(1); });

    function bindGridScroll() {
        $gridWrapper.find('*').off('scroll.dual-grid');
        $gridWrapper.off('scroll.dual-grid');
        $activeScroller = getActiveGridScroller();
        $activeScroller.off('scroll.dual-grid').on('scroll.dual-grid', function () { syncBars('grid'); });
    }

    bindGridScroll();
    refreshTopBar();
    setTimeout(refreshTopBar, 120);
    setTimeout(refreshTopBar, 320);

    $(window).off('resize.dual').on('resize.dual', refreshTopBar);
    $(document).off('gridColumnsChanged.dual').on('gridColumnsChanged.dual', function () {
        window.requestAnimationFrame(function () {
            bindGridScroll();
            refreshTopBar();
        });
    });

    $(document).on('pjax:complete yiiGridViewUpdated ajaxComplete', function () {
        setTimeout(function () {
            bindGridScroll();
            refreshTopBar();
        }, 150);
    });
});

// 6. ROW DENSITY TOGGLE
$(document).ready(function () {
    var DENSITY_KEY = 'affiliates.grid.density';
    var $grid = $('#grid-scroll-container');

    function applyDensity(mode) {
        $grid.removeClass('density-cozy density-compact');
        if (mode === 'compact') {
            $grid.addClass('density-compact');
        } else {
            $grid.addClass('density-cozy');
        }
        try { localStorage.setItem(DENSITY_KEY, mode); } catch (e) {}
    }

    var saved = 'cozy';
    try { saved = localStorage.getItem(DENSITY_KEY) || 'cozy'; } catch (e) {}
    applyDensity(saved);

    $(document).off('click.density').on('click.density', '#btn-density-toggle', function () {
        var isCompact = $grid.hasClass('density-compact');
        applyDensity(isCompact ? 'cozy' : 'compact');
    });

    $(document).on('pjax:complete', function () {
        applyDensity(saved);
    });
});

// 7. ROW COUNT BADGE
$(document).ready(function () {
    function updateRowCount() {
        var $badge = $('#affiliates-count-badge');
        if (!$badge.length) return;
        var count = $('#grid-scroll-container tbody tr').length;
        if (count > 0) {
            $badge.html('<i class="fas fa-list-ul mr-1"></i>' + count + ' visibles');
            $badge.show();
        } else {
            $badge.hide();
        }
    }
    updateRowCount();
    $(document).on('pjax:complete yiiGridViewUpdated', function () {
        setTimeout(updateRowCount, 120);
    });
});

// 8. FLUENT DRAWER — Estatus detalle (robust reopen)
// ============================================================
$(document).ready(function () {
    var $drawer    = $('#estatus-drawer');
    var $backdrop  = $('#estatus-drawer-backdrop');
    var $content   = $('#estatus-drawer-content');
    var $closeBtn  = $('#estatus-drawer-close');
    var $dismiss   = $('#estatus-drawer-dismiss');
    var lastFocus  = null;
    var isLoading  = false;

    if (!$drawer.length) return;

    function openDrawer() {
        lastFocus = document.activeElement;

        // Reset any stale state from a previous open/close cycle
        $drawer.removeClass('is-open');
        $backdrop.removeClass('is-visible');

        // Force a reflow so the browser registers the reset before we
        // re-apply the open classes. Without this, the transition can
        // silently skip on the 2nd+ open (the classic "won't reopen" bug).
        void $drawer[0].offsetWidth;
        void $backdrop[0].offsetWidth;

        // Apply open state
        $backdrop.addClass('is-visible').attr('aria-hidden', 'false');
        $drawer.addClass('is-open').attr('aria-hidden', 'false');
        $('body').addClass('drawer-open');

        // Focus close button after the slide-in finishes
        setTimeout(function () { $closeBtn.trigger('focus'); }, 60);
    }

    function closeDrawer() {
        $drawer.removeClass('is-open').attr('aria-hidden', 'true');
        $backdrop.removeClass('is-visible').attr('aria-hidden', 'true');
        $('body').removeClass('drawer-open');
        if (lastFocus && typeof lastFocus.focus === 'function') {
            try { lastFocus.focus(); } catch (e) {}
        }
    }

    function showLoading() {
        $content.html(
            '<div class="fluent-drawer-loading">' +
                '<div class="fluent-drawer-spinner"></div>' +
                '<span>Cargando detalle…</span>' +
            '</div>'
        );
    }

    function showError(msg) {
        $content.html(
            '<div class="fluent-drawer-error">' +
                '<i class="fas fa-exclamation-circle"></i>' +
                '<p>' + (msg || 'No se pudo cargar el detalle.') + '</p>' +
            '</div>'
        );
    }

    // Delegate click on estatus badges (survives PJAX)
    $(document).off('click.estatusDrawer').on('click.estatusDrawer', '.estatus-trigger', function (e) {
        e.preventDefault();
        e.stopPropagation();

        var url = $(this).data('estatus-url');
        if (!url) return;

        if (isLoading) return;
        isLoading = true;

        showLoading();
        openDrawer();

        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'html',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            cache: false,
        })
        .done(function (html) {
            $content.html(html);
        })
        .fail(function (xhr) {
            if (xhr.status === 404) {
                showError('Error 404: la ruta <code>estatus-detalle</code> no fue encontrada.');
            } else if (xhr.status === 403) {
                showError('Error 403: no tienes permiso para ver este afiliado.');
            } else {
                var errorMsg = xhr.responseText ? xhr.responseText.substring(0, 500) : 'Error desconocido';
                showError('<strong>Error ' + xhr.status + '</strong><br><pre style="text-align:left;font-size:11px;white-space:pre-wrap;">' + errorMsg + '</pre>');
            }
        })
        .always(function () {
            isLoading = false;
        });
    });

    // Close handlers
    $(document).off('click.drawerClose').on('click.drawerClose', '#estatus-drawer-close, #estatus-drawer-dismiss', function (e) {
        e.preventDefault();
        closeDrawer();
    });

    $backdrop.off('click.drawerClose').on('click.drawerClose', function () {
        closeDrawer();
    });

    $(document).off('keydown.drawerClose').on('keydown.drawerClose', function (e) {
        if (e.key === 'Escape' && $drawer.hasClass('is-open')) {
            closeDrawer();
        }
    });
});
JS;

$this->registerJs($js, View::POS_READY);

$gridExportJs = <<<'JS'
$(function () {
    function csvCell(value) {
        return '"' + String(value).replace(/"/g, '""').replace(/\s+/g, ' ').trim() + '"';
    }

    function cellText(cell) {
        var clone = cell.cloneNode(true);
        clone.querySelectorAll('.estatus-trigger-indicator, button, script, style, i').forEach(function (element) {
            element.remove();
        });
        return clone.textContent || '';
    }

    $(document).off('click.gridExport', '#btn-export-csv').on('click.gridExport', '#btn-export-csv', function () {
        var table = document.querySelector('#grid-scroll-container table');
        if (!table) {
            window.alert('No se encontró la tabla de afiliados para exportar.');
            return;
        }

        var headerRow = table.querySelector('thead tr:first-child');
        var bodyRows = Array.prototype.slice.call(table.querySelectorAll('tbody tr.affiliate-row'));
        if (!headerRow || !bodyRows.length) {
            window.alert('No hay afiliados visibles para exportar.');
            return;
        }

        var columns = Array.prototype.slice.call(headerRow.children)
            .map(function (cell, index) {
                return { cell: cell, index: index };
            })
            .filter(function (column) {
                return !column.cell.classList.contains('col-acciones-header')
                    && !column.cell.classList.contains('grid-column-hidden')
                    && window.getComputedStyle(column.cell).display !== 'none';
            });

        var rows = [columns.map(function (column) {
            return csvCell(cellText(column.cell));
        })];

        bodyRows.forEach(function (row) {
            var cells = row.children;
            rows.push(columns.map(function (column) {
                var cell = cells[column.index];
                return csvCell(cell ? cellText(cell) : '');
            }));
        });

        var csv = '\uFEFF' + rows.map(function (row) {
            return row.join(',');
        }).join('\r\n');
        var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        var downloadUrl = window.URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = downloadUrl;
        link.download = 'afiliados-' + new Date().toISOString().slice(0, 10) + '.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(function () {
            window.URL.revokeObjectURL(downloadUrl);
        }, 1000);
    });
});
JS;

$this->registerJs($gridExportJs, View::POS_READY);

$gridColumnsJs = <<<'JS'
$(function () {
    var storageKey = 'affiliates.grid.visible-columns';
    var columnHeaderClasses = {
        tipo: 'col-tipo-header',
        clinica: 'col-clinica-header',
        telefono: 'col-telefono-header',
        email: 'col-email-header',
        asesor: 'col-asesor-header'
    };
    var defaultVisible = [];
    var savedVisible = defaultVisible.slice();
    var $picker = $('#column-picker-menu');
    var $pickerButton = $('#btn-column-picker');

    try {
        var storedValue = localStorage.getItem(storageKey);
        if (storedValue !== null) {
            var parsedValue = JSON.parse(storedValue);
            if (Array.isArray(parsedValue)) {
                savedVisible = parsedValue.filter(function (key) {
                    return Object.prototype.hasOwnProperty.call(columnHeaderClasses, key);
                });
            }
        }
    } catch (error) {
        console.warn('Could not load saved grid column preferences.', error);
    }

    function setColumnVisibility(key, isVisible) {
        var headerClass = columnHeaderClasses[key];
        if (!headerClass) return;

        $('#grid-scroll-container table').each(function () {
            var $table = $(this);
            var $header = $table.find('thead th.' + headerClass).first();
            if (!$header.length) return;

            var columnIndex = $header.index();
            $table.find('tr').each(function () {
                var $cell = $(this).children().eq(columnIndex);
                $cell.toggleClass('grid-column-hidden', !isVisible);
            });
        });
    }

    function applyColumnPreferences() {
        var visibleCount = 7;

        Object.keys(columnHeaderClasses).forEach(function (key) {
            var isVisible = savedVisible.indexOf(key) !== -1;
            setColumnVisibility(key, isVisible);
            $('#column-picker-menu [data-grid-column="' + key + '"]').prop('checked', isVisible);
            if (isVisible) visibleCount++;
        });

        var gridViewport = document.getElementById('grid-scroll-container');
        if (gridViewport) {
            var minimumTableWidth = gridViewport.clientWidth + (savedVisible.length * 180);
            $('#grid-scroll-container table').css(
                'min-width',
                savedVisible.length ? minimumTableWidth + 'px' : ''
            );
        }

        $('#column-picker-count').text(visibleCount + (visibleCount === 1 ? ' visible' : ' visibles'));
        $(document).trigger('gridColumnsChanged');
    }

    function saveColumnPreferences() {
        try {
            localStorage.setItem(storageKey, JSON.stringify(savedVisible));
        } catch (error) {
            console.warn('Could not save grid column preferences.', error);
        }
    }

    function closePicker(returnFocus) {
        $picker.prop('hidden', true);
        $pickerButton.attr('aria-expanded', 'false');
        $picker.css({ left: '', top: '' });
        if (returnFocus) $pickerButton.trigger('focus');
    }

    $pickerButton.off('click.gridColumns').on('click.gridColumns', function (event) {
        event.preventDefault();
        event.stopPropagation();
        var isOpen = !$picker.prop('hidden');
        $picker.prop('hidden', isOpen);
        $pickerButton.attr('aria-expanded', String(!isOpen));
        if (!isOpen) {
            $picker.css({ left: '0px', top: '0px' });
            var buttonRect = this.getBoundingClientRect();
            var menuRect = $picker[0].getBoundingClientRect();
            var left = Math.min(buttonRect.right - menuRect.width, window.innerWidth - menuRect.width - 12);
            var top = buttonRect.bottom + 8;
            if (top + menuRect.height > window.innerHeight - 12) {
                top = buttonRect.top - menuRect.height - 8;
            }
            left = Math.max(12, left);
            top = Math.max(12, Math.min(top, window.innerHeight - menuRect.height - 12));
            $picker.css({ left: left + 'px', top: top + 'px' });
        }
    });

    $picker.off('change.gridColumns').on('change.gridColumns', '[data-grid-column]', function () {
        var key = $(this).data('grid-column');
        if (this.checked && savedVisible.indexOf(key) === -1) {
            savedVisible.push(key);
        } else if (!this.checked) {
            savedVisible = savedVisible.filter(function (visibleKey) {
                return visibleKey !== key;
            });
        }
        saveColumnPreferences();
        applyColumnPreferences();
    });

    $('#btn-column-picker-reset').off('click.gridColumns').on('click.gridColumns', function () {
        savedVisible = defaultVisible.slice();
        saveColumnPreferences();
        applyColumnPreferences();
    });

    $(document).off('click.gridColumnsOutside').on('click.gridColumnsOutside', function (event) {
        if (!$(event.target).closest('.column-picker').length) closePicker(false);
    });

    $(document).off('keydown.gridColumns').on('keydown.gridColumns', function (event) {
        if (event.key === 'Escape' && !$picker.prop('hidden')) {
            event.preventDefault();
            closePicker(true);
        }
    });

    $(window).off('resize.gridColumns scroll.gridColumns').on('resize.gridColumns scroll.gridColumns', function () {
        closePicker(false);
    });

    $(window).off('resize.gridColumnsWidth').on('resize.gridColumnsWidth', applyColumnPreferences);

    $(document)
        .off('pjax:complete.gridColumns yiiGridViewUpdated.gridColumns')
        .on('pjax:complete.gridColumns yiiGridViewUpdated.gridColumns', function (event) {
            if (event.target && event.target.id !== 'affiliates-pjax' && event.type === 'pjax:complete') return;
            applyColumnPreferences();
        });

    applyColumnPreferences();
});
JS;

$this->registerJs($gridColumnsJs, View::POS_READY);
?>

<style>
    /* ============================================ */
    /* TOP SCROLLBAR                                */
    /* ============================================ */
    .table-responsive-scroll {
        overflow-x: auto;
        overflow-y: visible;
        -webkit-overflow-scrolling: touch;
    }

    .top-scrollbar-shell {
        display: none;
        align-items: center;
        gap: 10px;
        margin: 0 12px 12px 12px;
        padding: 8px 12px;
        border-radius: 10px;
        background: linear-gradient(135deg, #f8f9ff 0%, #eef2ff 100%);
        border: 1px solid rgba(99, 102, 241, 0.15);
        box-shadow:
            inset 0 1px 0 rgba(255, 255, 255, 0.9),
            0 1px 3px rgba(15, 23, 42, 0.04);
        position: relative;
        overflow: hidden;
        transition: box-shadow 0.25s ease, border-color 0.25s ease;
    }

    .top-scrollbar-shell::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, #0078d4 0%, #00b7c3 35%, #6b69d6 70%, #0078d4 100%);
        background-size: 200% 100%;
        animation: scrollbarAccentSlide 6s linear infinite;
        opacity: 0.85;
    }

    @keyframes scrollbarAccentSlide {
        0% {
            background-position: 0% 50%;
        }

        100% {
            background-position: 200% 50%;
        }
    }

    .top-scrollbar-shell:hover {
        border-color: rgba(99, 102, 241, 0.35);
        box-shadow:
            inset 0 1px 0 rgba(255, 255, 255, 0.9),
            0 4px 14px rgba(99, 102, 241, 0.15);
    }

    .top-scrollbar-hint {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: #4f46e5;
        white-space: nowrap;
        user-select: none;
        flex: 0 0 auto;
        padding-right: 6px;
        border-right: 1px solid rgba(99, 102, 241, 0.2);
    }

    .top-scrollbar-hint i {
        font-size: 12px;
        animation: scrollbarHintPulse 2.4s ease-in-out infinite;
    }

    @keyframes scrollbarHintPulse {

        0%,
        100% {
            transform: translateX(0);
            opacity: 1;
        }

        50% {
            transform: translateX(3px);
            opacity: 0.7;
        }
    }

    .top-scrollbar-arrow {
        flex: 0 0 auto;
        width: 28px;
        height: 28px;
        border: none;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.9);
        color: #4f46e5;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        box-shadow:
            inset 0 0 0 1px rgba(99, 102, 241, 0.15),
            0 1px 2px rgba(15, 23, 42, 0.05);
        transition: all 0.2s ease;
    }

    .top-scrollbar-arrow:hover {
        background: linear-gradient(135deg, #6366f1, #4f46e5);
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(79, 70, 229, 0.35);
    }

    .top-scrollbar-arrow i {
        font-size: 12px;
    }

    .top-native-scrollbar {
        flex: 1 1 auto;
        height: 14px;
        overflow-x: scroll;
        overflow-y: hidden;
        cursor: pointer;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: #6366f1 #e0e7ff;
    }

    .top-native-scrollbar .top-native-dummy {
        display: inline-block;
        width: 100%;
        min-height: 1px;
        height: 1px;
    }

    .top-native-scrollbar::-webkit-scrollbar,
    .table-responsive-scroll::-webkit-scrollbar {
        height: 12px;
    }

    .top-native-scrollbar::-webkit-scrollbar-track {
        background: linear-gradient(90deg, #e0e7ff 0%, #ede9fe 100%);
        border-radius: 6px;
        box-shadow: inset 0 1px 2px rgba(79, 70, 229, 0.08);
    }

    .table-responsive-scroll::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 6px;
    }

    .top-native-scrollbar::-webkit-scrollbar-thumb {
        background: linear-gradient(90deg, #6366f1 0%, #8b5cf6 50%, #06b6d4 100%);
        background-size: 200% 100%;
        border-radius: 6px;
        border: 2px solid transparent;
        background-clip: padding-box;
    }

    .table-responsive-scroll::-webkit-scrollbar-thumb {
        background: linear-gradient(90deg, #c7d2fe 0%, #ddd6fe 100%);
        border-radius: 6px;
    }

    @media (prefers-reduced-motion: reduce) {

        .top-scrollbar-shell::before,
        .top-scrollbar-hint i {
            animation: none !important;
        }
    }

    /* ============================================ */
    /* AFFILIATES PANEL HEADER                      */
    /* ============================================ */
    .affiliates-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
        padding: 18px 22px;
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    }

    .affiliates-header-actions,
    .section-primary-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
    }

    .affiliate-header-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 8px 13px;
        border: 1px solid #c8c6c4;
        border-radius: 9px;
        background: #ffffff;
        color: #323130 !important;
        font-size: 0.95rem;
        font-weight: 700;
        line-height: 1.25;
        text-decoration: none !important;
        white-space: nowrap;
        transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .affiliate-header-button i {
        font-size: 1.05rem;
    }

    .affiliate-header-button-primary {
        border-color: #003b65;
        background: #005a9e;
        color: #ffffff !important;
    }

    .affiliate-header-button-primary,
    .affiliate-header-button-primary span,
    .affiliate-header-button-primary i {
        color: #ffffff !important;
    }

    .affiliate-header-button-primary:hover,
    .affiliate-header-button-primary:focus-visible {
        border-color: #002b4a;
        background: #004578;
        color: #ffffff !important;
        box-shadow: 0 3px 8px rgba(0, 90, 158, 0.24);
    }

    .affiliate-header-button-secondary:hover {
        border-color: #8a8886;
        background: #f3f6fc;
        color: #201f1e !important;
    }

    .affiliate-header-button:focus-visible {
        outline: 2px solid #0078d4;
        outline-offset: 2px;
    }

    .section-title {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 0;
        font-size: 1.2rem;
        font-weight: 700;
        color: #323130;
    }

    .section-title-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
        color: #ffffff;
        font-size: 1.2rem;
        box-shadow: 0 2px 8px rgba(79, 70, 229, 0.25);
    }

    .section-title-icon i {
        color: #ffffff !important;
    }

    .section-title-text {
        margin: 0;
        font-size: 1.45rem;
        font-weight: 700;
        color: #201f1e;
        letter-spacing: -0.02em;
    }

    .section-title-count {
        display: none;
        font-size: 0.92rem;
        font-weight: 700;
        color: #3730a3;
        background: #eef2ff;
        padding: 6px 12px;
        border: 1px solid #c7d2fe;
        border-radius: 999px;
        margin-left: 4px;
    }

    .section-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    @media (max-width: 768px) {
        .section-title {
            width: 100%;
        }

        .affiliates-header-actions {
            width: 100%;
            justify-content: flex-start;
        }

        .section-actions {
            margin-left: 0;
        }
    }

    @media (max-width: 480px) {
        .affiliates-panel-header {
            padding: 14px;
        }

        .affiliates-header-actions,
        .section-primary-actions {
            justify-content: flex-start;
            width: 100%;
        }

        .section-actions {
            margin-left: 0;
        }

        .section-title-text {
            font-size: 1.3rem;
        }

        .affiliate-header-button {
            min-height: 42px;
            padding: 7px 10px;
            font-size: 0.88rem;
        }

        .btn-fluent-icon,
        .btn-column-picker {
            min-height: 42px;
            padding: 7px 10px;
            font-size: 0.92rem;
        }
    }

    .column-picker {
        position: relative;
    }

    .btn-column-picker {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 44px;
        padding: 8px 13px;
        border: 1px solid #a5b4fc;
        border-radius: 9px;
        background: #e0e7ff;
        color: #1e1b4b;
        font: inherit;
        font-size: 1rem;
        font-weight: 700;
        white-space: nowrap;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .btn-column-picker:hover,
    .btn-column-picker[aria-expanded="true"] {
        background: #c7d2fe;
        border-color: #6366f1;
        color: #1e1b4b;
        box-shadow: 0 2px 6px rgba(67, 56, 202, 0.14);
    }

    .btn-column-picker,
    .btn-column-picker span:not(.column-picker-count),
    .btn-column-picker i {
        color: #1e1b4b !important;
    }

    .btn-column-picker:focus-visible,
    .column-picker-menu button:focus-visible,
    .column-picker-option input:focus-visible {
        outline: 2px solid #0078d4;
        outline-offset: 2px;
    }

    .column-picker-count {
        padding: 2px 7px;
        border-radius: 10px;
        background: #eef2ff;
        color: #4338ca;
        font-size: 0.75rem;
        font-weight: 700;
    }

    .column-picker-menu[hidden] {
        display: none !important;
    }

    .column-picker-menu {
        position: fixed;
        z-index: 2050;
        width: 292px;
        max-width: calc(100vw - 24px);
        max-height: calc(100vh - 24px);
        max-height: calc(100dvh - 24px);
        overflow-y: auto;
        padding: 12px;
        border: 1px solid #e1dfdd;
        border-radius: 10px;
        background: #ffffff;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.18), 0 2px 6px rgba(15, 23, 42, 0.08);
    }

    .column-picker-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 2px 2px 8px;
        color: #323130;
        font-size: 0.95rem;
        font-weight: 700;
    }

    .column-picker-reset {
        padding: 4px 6px;
        border: 0;
        border-radius: 5px;
        background: transparent;
        color: #0078d4;
        font: inherit;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
    }

    .column-picker-reset:hover {
        background: #f3f6fc;
        color: #005a9e;
    }

    .column-picker-help {
        margin: 0 2px 10px;
        color: #605e5c;
        font-size: 0.8rem;
        line-height: 1.4;
    }

    .column-picker-option {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 40px;
        margin: 0;
        padding: 7px 8px;
        border-radius: 6px;
        color: #323130;
        font-size: 0.9rem;
        font-weight: 500;
        cursor: pointer;
        transition: background 0.12s ease;
    }

    .column-picker-option:hover {
        background: #f3f6fc;
    }

    .column-picker-option input {
        width: 16px;
        height: 16px;
        flex: 0 0 16px;
        margin: 0;
        accent-color: #5b5fc7;
    }

    .grid-column-hidden {
        display: none !important;
    }

    .btn-fluent-icon {
        min-height: 44px;
        padding: 8px 13px;
        border: 1px solid #a5b4fc;
        border-radius: 9px;
        background: #e0e7ff;
        color: #1e1b4b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        font: inherit;
        font-size: 1rem;
        font-weight: 700;
        white-space: nowrap;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }

    .btn-fluent-icon:hover {
        background: #c7d2fe;
        border-color: #6366f1;
        color: #1e1b4b;
        box-shadow: 0 2px 6px rgba(67, 56, 202, 0.14);
    }

    .btn-fluent-icon:not(.affiliate-header-button-primary),
    .btn-fluent-icon:not(.affiliate-header-button-primary) span,
    .btn-fluent-icon:not(.affiliate-header-button-primary) i {
        color: #1e1b4b !important;
    }

    .btn-fluent-icon.affiliate-header-button-primary {
        border-color: #003b65;
        background: #005a9e;
        color: #ffffff !important;
    }

    .btn-fluent-icon.affiliate-header-button-primary,
    .btn-fluent-icon.affiliate-header-button-primary span,
    .btn-fluent-icon.affiliate-header-button-primary i {
        color: #ffffff !important;
    }

    .btn-fluent-icon.affiliate-header-button-primary:hover,
    .btn-fluent-icon.affiliate-header-button-primary:focus-visible {
        border-color: #002b4a;
        background: #004578;
        color: #ffffff !important;
        box-shadow: 0 3px 8px rgba(0, 90, 158, 0.24);
    }

    .btn-fluent-icon i {
        font-size: 1.15rem;
    }

    .btn-fluent-icon:focus-visible {
        outline: 2px solid #0078d4;
        outline-offset: 2px;
    }

    /* ============================================ */
    /* TOOLTIPS                                     */
    /* ============================================ */
    .kpi-tooltip .tooltip-inner {
        background: #2c3e50;
        color: #ffffff;
        border-radius: 8px;
        padding: 12px 16px;
        font-size: 0.85rem;
        max-width: 300px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.25);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .kpi-tooltip .tooltip-inner strong {
        color: #ffffff;
        font-size: 0.95rem;
    }

    .kpi-tooltip .tooltip-inner .text-muted {
        color: #aab8c5 !important;
        font-size: 0.75rem;
        display: block;
        margin-top: 4px;
    }

    .kpi-tooltip .tooltip-inner .text-warning {
        color: #ffc107 !important;
        font-weight: 600;
    }

    .kpi-tooltip .arrow::before {
        border-top-color: #2c3e50 !important;
    }

    #affiliates-pjax.pjax-loading {
        opacity: 0.55;
        transition: opacity 0.15s ease;
        pointer-events: none;
    }

    /* ============================================ */
    /* KPI CARDS                                    */
    /* ============================================ */
    .kpi-cards-row {
        display: flex;
        flex-wrap: nowrap;
        gap: 12px;
        margin-bottom: 20px;
        overflow-x: auto;
        padding: 6px 2px 14px 2px;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
    }

    .kpi-cards-row::-webkit-scrollbar {
        height: 5px;
    }

    .kpi-cards-row::-webkit-scrollbar-thumb {
        background: #c7cbd1;
        border-radius: 3px;
    }

    .kpi-card-link {
        flex: 1 1 0;
        min-width: 0;
        text-decoration: none !important;
        display: block;
        transition: transform 0.22s cubic-bezier(0.2, 0, 0, 1);
        cursor: pointer;
        outline: none;
    }

    .kpi-card-link:hover {
        transform: translateY(-4px);
        text-decoration: none !important;
    }

    .kpi-card {
        position: relative;
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06), 0 2px 8px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        transition: box-shadow 0.22s cubic-bezier(0.2, 0, 0, 1), transform 0.22s cubic-bezier(0.2, 0, 0, 1);
        border: 1px solid rgba(15, 23, 42, 0.06);
        min-height: 92px;
        height: 100%;
        width: 100%;
        display: flex;
        flex-direction: column;
    }

    .kpi-card-link:hover .kpi-card {
        box-shadow: 0 4px 8px rgba(15, 23, 42, 0.08), 0 12px 28px rgba(15, 23, 42, 0.14);
    }

    .kpi-card .kpi-accent {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: rgba(255, 255, 255, 0.35);
        pointer-events: none;
    }

    .kpi-card-header {
        padding: 11px 13px 5px 13px;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    .kpi-card-header .kpi-icon {
        font-size: 0.98rem;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        width: 25px;
        height: 25px;
        border-radius: 7px;
        background: rgba(255, 255, 255, 0.18);
    }

    .kpi-card-header .kpi-title {
        font-size: 0.73rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        opacity: 0.95;
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .kpi-card-header .kpi-arrow {
        font-size: 0.7rem;
        opacity: 0.45;
        margin-left: auto;
        flex-shrink: 0;
    }

    .kpi-card-body {
        padding: 0 13px 12px 13px;
        display: flex;
        flex-direction: column;
        flex: 1;
        justify-content: flex-end;
    }

    .kpi-card-body .kpi-number {
        font-size: 1.9rem;
        font-weight: 700;
        line-height: 1;
        margin: 0;
        letter-spacing: -0.8px;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .kpi-card-body .kpi-percent {
        font-size: 0.82rem;
        font-weight: 600;
        opacity: 0.7;
        margin-left: 4px;
    }

    .kpi-card-body .kpi-label {
        font-size: 0.68rem;
        opacity: 0.8;
        margin-top: 8px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .kpi-card.primary {
        background: linear-gradient(135deg, #0f6cbd 0%, #0078d4 55%, #106ebe 100%);
        color: #ffffff;
    }

    .kpi-card.success {
        background: linear-gradient(135deg, #0e7a0d 0%, #107c10 55%, #0c6b0c 100%);
        color: #ffffff;
    }

    .kpi-card.registrado {
        background: linear-gradient(135deg, #4f46e5 0%, #5b5fc7 55%, #4338ca 100%);
        color: #ffffff;
    }

    .kpi-card.danger {
        background: linear-gradient(135deg, #5c5c5c 0%, #6b6b6b 55%, #4f4f4f 100%);
        color: #ffffff;
    }

    .kpi-card.anulado {
        background: linear-gradient(135deg, #c50f1f 0%, #d13438 55%, #a4262c 100%);
        color: #ffffff;
    }

    .kpi-card.vencido {
        background: linear-gradient(135deg, #c85a00 0%, #da3b01 55%, #ad4e00 100%);
        color: #ffffff;
    }

    .kpi-card.critical {
        background: linear-gradient(135deg, #c19c00 0%, #eaa300 55%, #b88f00 100%);
        color: #1a1a1a;
    }

    .kpi-card.primary .kpi-number,
    .kpi-card.primary .kpi-label,
    .kpi-card.primary .kpi-title,
    .kpi-card.primary .kpi-icon,
    .kpi-card.primary .kpi-arrow,
    .kpi-card.primary .kpi-percent,
    .kpi-card.success .kpi-number,
    .kpi-card.success .kpi-label,
    .kpi-card.success .kpi-title,
    .kpi-card.success .kpi-icon,
    .kpi-card.success .kpi-arrow,
    .kpi-card.success .kpi-percent,
    .kpi-card.registrado .kpi-number,
    .kpi-card.registrado .kpi-label,
    .kpi-card.registrado .kpi-title,
    .kpi-card.registrado .kpi-icon,
    .kpi-card.registrado .kpi-arrow,
    .kpi-card.registrado .kpi-percent,
    .kpi-card.danger .kpi-number,
    .kpi-card.danger .kpi-label,
    .kpi-card.danger .kpi-title,
    .kpi-card.danger .kpi-icon,
    .kpi-card.danger .kpi-arrow,
    .kpi-card.danger .kpi-percent,
    .kpi-card.anulado .kpi-number,
    .kpi-card.anulado .kpi-label,
    .kpi-card.anulado .kpi-title,
    .kpi-card.anulado .kpi-icon,
    .kpi-card.anulado .kpi-arrow,
    .kpi-card.anulado .kpi-percent,
    .kpi-card.vencido .kpi-number,
    .kpi-card.vencido .kpi-label,
    .kpi-card.vencido .kpi-title,
    .kpi-card.vencido .kpi-icon,
    .kpi-card.vencido .kpi-arrow,
    .kpi-card.vencido .kpi-percent {
        color: #ffffff !important;
    }

    .kpi-card.critical .kpi-number,
    .kpi-card.critical .kpi-label,
    .kpi-card.critical .kpi-title,
    .kpi-card.critical .kpi-icon,
    .kpi-card.critical .kpi-arrow {
        color: #1a1a1a !important;
    }

    .kpi-card.critical .kpi-percent {
        color: #5a4a00 !important;
        font-weight: 700;
    }

    @media (max-width: 992px) {
        .kpi-cards-row {
            gap: 9px;
            overflow-x: auto;
            padding-bottom: 12px;
        }

        .kpi-card-link {
            flex: 0 0 156px;
            min-width: 148px;
        }

        .kpi-card {
            min-height: 86px;
        }

        .kpi-card-body .kpi-number {
            font-size: 1.45rem;
        }
    }

    @media (max-width: 576px) {
        .kpi-cards-row {
            gap: 8px;
        }

        .kpi-card-link {
            flex: 0 0 132px;
            min-width: 124px;
        }

        .kpi-card-body .kpi-number {
            font-size: 1.25rem;
        }
    }

    .badge-critical {
        background: linear-gradient(135deg, #ffc107, #e0a800);
        color: #212529 !important;
        font-weight: 600;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
    }

    .section-title .badge {
        font-size: 0.9rem;
        padding: 0.45rem 0.85rem;
        vertical-align: middle;
    }

    /* ============================================ */
    /* CONTRACT STATUS BADGES                       */
    /* ============================================ */
    .badge {
        display: inline-block;
        padding: 0.35em 0.65em;
        font-size: 0.85em;
        font-weight: 700;
        line-height: 1;
        text-align: center;
        white-space: nowrap;
        vertical-align: baseline;
        border-radius: 0.375rem;
        min-width: 80px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        border: 1px solid transparent;
    }

    .badge-primary {
        background: #007bff;
        color: #fff;
        border-color: #007bff;
    }

    .badge-success {
        background: #28a745;
        color: #fff;
        border-color: #28a745;
    }

    .badge-danger {
        background: #dc3545;
        color: #fff;
        border-color: #dc3545;
    }

    .badge-warning {
        background: #ffc107;
        color: #212529;
        border-color: #ffc107;
    }

    .badge-secondary {
        background: #6c757d;
        color: #fff;
        border-color: #6c757d;
    }

    .badge-info {
        background: #17a2b8;
        color: #fff;
        border-color: #17a2b8;
    }

    .badge-light {
        color: #212529;
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
    }

    .contract-status-cell {
        font-weight: 600;
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* ============================================ */
    /* CORPORATIVO BADGE                            */
    /* ============================================ */
    .corporativo-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.6rem 1.2rem;
        font-size: 1rem;
        font-weight: 600;
        border: 2px solid;
        border-radius: 25px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        letter-spacing: 0.4px;
        max-width: 100%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        min-height: 40px;
    }

    .corporativo-badge i {
        font-size: 1.1rem;
        margin-right: 10px;
    }

    .no-corporativo-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.6rem 1.2rem;
        font-size: 0.95rem;
        font-weight: 500;
        color: #6c757d;
        background: #f1f2f6;
        border: 2px dashed #ced4da;
        border-radius: 25px;
        min-height: 40px;
    }

    .no-corporativo-badge i {
        font-size: 1rem;
        margin-right: 10px;
        color: #adb5bd;
    }

    @media (max-width: 768px) {

        .corporativo-badge,
        .no-corporativo-badge {
            font-size: 0.85rem;
            padding: 0.4rem 0.9rem;
            min-height: 34px;
            white-space: normal;
            word-break: break-word;
        }

        .badge {
            font-size: 0.75em;
            padding: 0.25em 0.5em;
        }
    }

    /* ============================================ */
    /* GRID FLUENT RESTYLE                          */
    /* ============================================ */

    /* ── HEADER — DARK INDIGO with WHITE text ── */
    .grid-view {
        border-collapse: separate !important;
        border-spacing: 0 !important;
        width: 100%;
    }

    .grid-view thead th {
        background: linear-gradient(180deg, #3730a3 0%, #4f46e5 100%) !important;
        color: #ffffff !important;
        font-size: 1.2rem !important;
        font-weight: 600 !important;
        letter-spacing: 0.3px !important;
        border-bottom: 2px solid #312e81 !important;
        border-top: 1px solid #4338ca !important;
        padding: 12px 10px !important;
        vertical-align: middle !important;
        white-space: nowrap !important;
        position: relative;
    }

    .grid-view thead th a {
        color: #ffffff !important;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .grid-view thead th a:hover {
        color: #c7d2fe !important;
    }

    /* ── FILTER ROW ── */
    .grid-view thead tr.filters td {
        background: #f3f4f6 !important;
        border-bottom: 1px solid #e5e7eb !important;
        padding: 8px !important;
    }

    .grid-view thead tr.filters .form-control,
    .grid-view thead tr.filters .select2-selection {
        border-radius: 6px !important;
        border: 1px solid #d1d5db !important;
        font-size: 1.2rem !important;
        min-height: 46px !important;
    }

    .grid-view thead tr.filters .form-control:focus,
    .grid-view thead tr.filters .select2-selection--focus {
        border-color: #4f46e5 !important;
        box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.15) !important;
    }

    /* ── ZEBRA ── */
    .grid-view tbody tr.affiliate-row-even>td {
        background-color: #ffffff !important;
    }

    .grid-view tbody tr.affiliate-row-odd>td {
        background-color: #f9fafb !important;
    }

    .grid-view tbody tr.affiliate-row-even:hover>td,
    .grid-view tbody tr.affiliate-row-odd:hover>td {
        background-color: #eef2ff !important;
    }

    /* ── ROW CELLS — original font size ── */
    .grid-view tbody td {
        border-bottom: 1px solid #f3f4f6 !important;
        border-top: none !important;
        font-size: 1.2rem !important;
        color: #323130 !important;
        vertical-align: middle !important;
        padding: 12px 8px !important;
    }

    .grid-view tbody tr:last-child td {
        border-bottom: none !important;
    }

    /* ── DENSITY ── */
    #grid-scroll-container.density-cozy .grid-view tbody td {
        padding: 14px 8px !important;
    }

    #grid-scroll-container.density-compact .grid-view tbody td {
        padding: 7px 8px !important;
    }

    /* ── SERIAL ── */
    .col-serial-header {
        text-align: center !important;
        width: 48px;
    }

    .col-serial-cell {
        text-align: center !important;
        color: #6b7280 !important;
        font-weight: 600 !important;
        font-size: 1.2rem !important;
    }

    /* ── AFILIADO ── */
    .grid-view tbody td.col-afiliado-cell {
        min-width: 220px;
        text-align: left;
        font-size: 1.4rem !important;
        color: #111827 !important;
        font-weight: 500;
        white-space: normal;
        word-break: break-word;
    }

    /* ── FECHA ── */
    .col-fecha-cell {
        text-align: center !important;
        white-space: nowrap;
        color: #4b5563 !important;
        font-size: 1.2rem !important;
    }

    /* ── ESTATUS ── */
    .col-estatus-cell {
        text-align: center !important;
    }

    /* ── ACCIONES ── */
    .col-acciones-header {
        text-align: center !important;
        width: 220px;
        min-width: 220px;
    }

    .col-acciones-cell {
        text-align: center !important;
        white-space: nowrap;
    }

    .grid-row-actions {
        display: inline-flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: center;
        gap: 4px;
        white-space: nowrap;
    }

    .grid-action-item:focus-visible {
        outline: 2px solid #0078d4;
        outline-offset: 2px;
    }

    .grid-action-item {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        padding: 3px;
        border: 0;
        background: transparent;
        text-decoration: none !important;
        transition: color 0.15s ease, transform 0.15s ease;
    }

    .grid-action-item i {
        color: #17a2b8;
        font-size: 2rem;
        text-align: center;
    }

    .grid-action-item:hover {
        transform: scale(1.15);
    }

    .grid-action-item.action-update i {
        color: #007bff;
    }

    .grid-action-item.action-whatsapp i {
        color: #25d366;
    }

    .grid-action-item.action-pagos i {
        color: #28a745;
    }

    .grid-action-item.action-atencion i {
        color: #dc3545;
    }

    /* ── TIPO / CLÍNICA / etc ── */
    .col-tipo-cell,
    .col-clinica-cell,
    .col-telefono-cell,
    .col-email-cell,
    .col-asesor-cell {
        text-align: center !important;
        color: #323130 !important;
        font-size: 1.2rem !important;
    }

    .col-corporativo-cell {
        text-align: center !important;
    }

    .grid-view .badge,
    .grid-view .corporativo-badge,
    .grid-view .no-corporativo-badge,
    .grid-view .edad-etiqueta,
    .grid-view .estado-etiqueta {
        font-size: 1.2rem !important;
    }

    /* ============================================ */
    /* CÉDULA COLUMN — next to Afiliado             */
    /* ============================================ */
    .col-cedula-header {
        text-align: center !important;
        width: 190px;
        min-width: 170px;
    }

    .col-cedula-cell {
        text-align: center !important;
        font-size: 1.2rem !important;
        vertical-align: middle !important;
        padding: 10px 6px !important;
    }

    /* ── Container ── */
    .cedula-grande-container {
        text-align: center;
        padding: 6px 4px;
        margin: 0;
    }

    .cedula-grande-text {
        font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        font-size: 1.2rem !important;
        font-weight: 600;
        line-height: 1.3;
        margin-bottom: 4px;
        letter-spacing: 0.3px;
    }

    /* ── Pasaporte ── */
    .cedula-grande-container.cedula-passport .cedula-grande-text {
        font-weight: 700;
        color: #005a9e;
        background: linear-gradient(135deg, rgba(0, 120, 212, 0.08) 0%, rgba(0, 120, 212, 0.02) 100%);
        border: 2px solid rgba(0, 120, 212, 0.25);
        border-radius: 8px;
        padding: 8px 14px;
        display: inline-block;
        box-shadow: 0 2px 8px rgba(0, 120, 212, 0.08);
    }

    .cedula-grande-container.cedula-passport .cedula-grande-text i {
        color: #0078d4;
    }

    /* ── Menor sin cédula ── */
    .menor-sin-cedula .cedula-grande-text {
        font-weight: 700;
        color: #e67e22;
        font-family: 'Courier New', Consolas, monospace;
        background-color: rgba(255, 152, 0, 0.1);
        border: 2px solid rgba(255, 152, 0, 0.2);
        border-radius: 8px;
        padding: 8px 12px;
        display: inline-block;
    }

    .menor-sin-cedula .consecutivo-grande {
        font-size: 1.32rem !important;
        font-weight: 900;
        color: #e74c3c;
        background-color: rgba(231, 76, 60, 0.15);
        padding: 0 6px;
        border-radius: 5px;
        margin: 0 3px;
    }

    /* ── Cédula normal ── */
    .cedula-normal .cedula-grande-text {
        color: #2c3e50;
        background-color: rgba(52, 152, 219, 0.1);
        border: 2px solid rgba(52, 152, 219, 0.2);
        border-radius: 6px;
        padding: 8px 12px;
        display: inline-block;
    }

    /* ── Pendiente de número ── */
    .cedula-pendiente .cedula-grande-text {
        color: #7f8c8d;
        background-color: rgba(127, 140, 141, 0.1);
        border: 2px dashed rgba(127, 140, 141, 0.3);
        border-radius: 6px;
        padding: 8px 12px;
        display: inline-block;
    }

    /* ── Sin registro ── */
    .sin-cedula .cedula-grande-text {
        color: #e74c3c;
        background-color: rgba(231, 76, 60, 0.1);
        border: 2px solid rgba(231, 76, 60, 0.2);
        border-radius: 6px;
        padding: 8px 12px;
        display: inline-block;
    }

    .edad-etiqueta,
    .estado-etiqueta {
        font-size: 1.2rem;
        color: #7f8c8d;
        background-color: rgba(127, 140, 141, 0.1);
        padding: 3px 8px;
        border-radius: 12px;
        display: inline-block;
        margin-top: 4px;
        font-style: italic;
    }

    /* ── Cell tinting ── */
    .bg-menor-sin-cedula {
        background-color: rgba(255, 193, 7, 0.06) !important;
    }

    .bg-cedula-normal {
        background-color: rgba(52, 152, 219, 0.03) !important;
    }

    .bg-passport {
        background-color: rgba(0, 120, 212, 0.04) !important;
    }

    .grid-view tbody tr:hover .bg-menor-sin-cedula {
        background-color: rgba(255, 193, 7, 0.12) !important;
    }

    .grid-view tbody tr:hover .bg-cedula-normal {
        background-color: rgba(52, 152, 219, 0.07) !important;
    }

    .grid-view tbody tr:hover .bg-passport {
        background-color: rgba(0, 120, 212, 0.08) !important;
    }

    .cedula-grande-text {
        text-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);
    }

    @media (max-width: 768px) {
        .col-cedula-header {
            width: 150px;
            min-width: 140px;
        }

        .cedula-grande-text {
            font-size: 1.2rem !important;
        }

        .menor-sin-cedula .consecutivo-grande {
            font-size: 1.32rem !important;
        }
    }

    /* ── Print ── */
    @media print {
        .cedula-grande-text {
            font-size: 10pt !important;
            color: #000 !important;
            background-color: transparent !important;
            border: 1px solid #ccc !important;
        }
    }

    @media (max-width: 768px) {
        .grid-view thead th {
            font-size: 1.2rem !important;
            padding: 10px 6px !important;
        }

        .grid-view tbody td {
            font-size: 1.2rem !important;
            padding: 10px 4px !important;
        }
    }

    /* ── PRINT ── */
    @media print {

        .kpi-cards-row,
        .top-scrollbar-shell,
        .section-actions,
        .btn-action,
        .grid-row-actions,
        .atencion-btn,
        .fluent-drawer,
        .fluent-drawer-backdrop {
            display: none !important;
        }

        .affiliates-panel {
            box-shadow: none !important;
            border: none !important;
        }

        .grid-view thead th {
            background: #3730a3 !important;
            color: #ffffff !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .affiliate-row-even>td {
            background: #ffffff !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .affiliate-row-odd>td {
            background: #f7f7f7 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }

    /* ============================================ */
    /* FLUENT DRAWER — off-canvas right panel       */
    /* Microsoft 365 / Azure Portal inspired        */
    /* ============================================ */
    body.drawer-open {
        overflow: hidden;
    }

    .fluent-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.35);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        z-index: 1040;
        transition: opacity 0.2s ease, visibility 0s linear 0.2s;
    }

    .fluent-drawer-backdrop.is-visible {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transition: opacity 0.2s ease, visibility 0s linear 0s;
    }

    .fluent-drawer {
        position: fixed;
        top: 0;
        right: 0;
        height: 100vh;
        height: 100dvh;
        width: min(620px, 96vw);
        background: #ffffff;
        box-shadow:
            -4px 0 8px rgba(15, 23, 42, 0.06),
            -16px 0 40px rgba(15, 23, 42, 0.12);
        z-index: 1050;
        display: flex;
        flex-direction: column;
        transform: translateX(100%);
        transition: transform 0.34s cubic-bezier(0.16, 1, 0.3, 1);
        will-change: transform;
        border-left: 1px solid rgba(15, 23, 42, 0.06);
        box-sizing: border-box;
    }

    .fluent-drawer.is-open {
        transform: translateX(0);
    }

    @media (max-width: 768px) {
        .fluent-drawer {
            width: 100vw;
            border-left: none;
        }
    }

    /* ── Header ── */
    .fluent-drawer-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 20px 14px 20px;
        border-bottom: 1px solid #edebe9;
        background: linear-gradient(180deg, #faf9f8 0%, #ffffff 100%);
        flex-shrink: 0;
    }

    .fluent-drawer-title-wrap {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }

    .fluent-drawer-eyebrow {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #5b5fc7;
    }

    .fluent-drawer-title {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 600;
        color: #201f1e;
        line-height: 1.3;
    }

    .fluent-drawer-close {
        flex: 0 0 auto;
        width: 32px;
        height: 32px;
        border: none;
        border-radius: 6px;
        background: transparent;
        color: #605e5c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .fluent-drawer-close:hover {
        background: rgba(0, 0, 0, 0.06);
        color: #201f1e;
    }

    .fluent-drawer-close i {
        font-size: 1rem;
    }

    /* ── Content ── */
    .fluent-drawer-content {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 0;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior: contain;
    }

    .fluent-drawer-content::-webkit-scrollbar {
        width: 10px;
    }

    .fluent-drawer-content::-webkit-scrollbar-track {
        background: transparent;
    }

    .fluent-drawer-content::-webkit-scrollbar-thumb {
        background: #d2d0ce;
        border-radius: 5px;
        border: 2px solid transparent;
        background-clip: padding-box;
    }

    .fluent-drawer-content::-webkit-scrollbar-thumb:hover {
        background: #a19f9d;
        background-clip: padding-box;
    }

    /* ── Footer ── */
    .fluent-drawer-footer {
        flex-shrink: 0;
        padding: 12px 20px max(12px, env(safe-area-inset-bottom));
        border-top: 1px solid #edebe9;
        background: #faf9f8;
        display: flex;
        justify-content: flex-end;
    }

    /* ── Loading / Error ── */
    .fluent-drawer-loading {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 12px;
        padding: 48px 20px;
        color: #605e5c;
        font-size: 1rem;
    }

    .fluent-drawer-spinner {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 3px solid #e1dfdd;
        border-top-color: #5b5fc7;
        animation: fluentSpin 0.8s linear infinite;
    }

    @keyframes fluentSpin {
        to {
            transform: rotate(360deg);
        }
    }

    .fluent-drawer-error {
        padding: 40px 20px;
        text-align: center;
        color: #a4262c;
        font-size: 1rem;
    }

    .fluent-drawer-error i {
        font-size: 1.6rem;
        margin-bottom: 8px;
        display: block;
    }

    /* ── Body partial ── */
    .estatus-drawer-body {
        padding: 16px 20px 20px 20px;
    }

    /* Make estatus badge clickable */
    .estatus-trigger {
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: transform 0.15s ease, filter 0.15s ease, color 0.15s ease;
        border-radius: 6px;
    }

    .estatus-trigger:hover {
        transform: translateY(-1px);
        filter: brightness(1.05);
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.12);
    }

    .estatus-trigger:focus-visible {
        outline: 2px solid #0078d4;
        outline-offset: 2px;
    }

    .estatus-trigger .badge {
        pointer-events: none;
    }

    .estatus-trigger-indicator {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        flex: 0 0 20px;
        border-radius: 50%;
        background: #f3f2f1;
        color: #605e5c;
        font-size: 0.65rem;
        transition: background-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
    }

    .estatus-trigger:hover .estatus-trigger-indicator,
    .estatus-trigger:focus-visible .estatus-trigger-indicator {
        background: #deecf9;
        color: #005a9e;
        transform: translateX(2px);
    }

    .btn-drawer {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 10px 18px;
        border-radius: 6px;
        font-size: 1rem;
        font-weight: 600;
        text-decoration: none !important;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.15s ease;
        text-align: center;
    }

    .btn-drawer-ghost {
        background: transparent;
        color: #605e5c !important;
        border-color: transparent;
    }

    .btn-drawer-ghost:hover {
        background: rgba(0, 0, 0, 0.05);
        color: #201f1e !important;
    }

    @media (max-width: 576px) {
        .fluent-drawer {
            width: 100vw;
            border-left: none;
        }

        .fluent-drawer-header {
            padding: 14px 16px 12px 16px;
        }

        .estatus-drawer-body {
            padding: 14px 16px 16px 16px;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .fluent-drawer,
        .fluent-drawer-backdrop,
        .estatus-trigger {
            transition: none !important;
            animation: none !important;
        }

        .fluent-drawer-spinner {
            animation: none !important;
        }
    }

    /* ============================================ */
    /* DRAWER OVERRIDES FOR SCRAPED TOOLTIP HTML    */
    /* ============================================ */
    .estatus-drawer-body .contract-tooltip,
    .estatus-drawer-body .tooltip-inner {
        color: #323130 !important;
        background: transparent !important;
        border: none !important;
        padding: 0 !important;
        max-width: 100% !important;
        text-align: center;
    }

    .estatus-drawer-body strong {
        color: #201f1e !important;
        font-size: 1.2rem;
        display: block;
        margin-top: 10px;
        margin-bottom: 5px;
    }

    .estatus-drawer-body p,
    .estatus-drawer-body div {
        font-size: 1rem;
        line-height: 1.6;
        margin-bottom: 4px;
        color: #323130;
    }

    .estatus-drawer-body i.fas {
        font-size: 1.2rem;
        vertical-align: middle;
        margin-right: 6px;
    }

    .estatus-drawer-body .text-success {
        color: #107c10 !important;
        font-weight: 600;
    }

    .estatus-drawer-body .text-danger {
        color: #a4262c !important;
        font-weight: 600;
    }

    .estatus-drawer-body .badge {
        margin-top: 10px;
        margin-bottom: 15px;
        font-size: 1rem;
        padding: 9px 18px;
    }

    .estatus-drawer-body {
        padding: 16px 18px 0 !important;
        font-size: 1.1rem !important;
        line-height: 1.55 !important;
    }

    .estatus-drawer-body [style*="font-size"] {
        font-size: 1.1rem !important;
    }

    .estatus-drawer-body .estatus-drawer-hero-label {
        font-size: 1.4rem !important;
    }

    .estatus-drawer-body .estatus-drawer-section-title {
        font-size: 1.2rem !important;
    }

    .estatus-drawer-body .estatus-drawer-hero-icon,
    .estatus-drawer-body .estatus-drawer-section-title i,
    .estatus-drawer-body .estatus-drawer-alert>div:first-child {
        font-size: 1.4rem !important;
    }

    .estatus-drawer-body>.estatus-drawer-hero {
        gap: 14px !important;
        padding: 18px !important;
        margin-bottom: 16px !important;
        border-radius: 12px !important;
    }

    .estatus-drawer-body .estatus-drawer-hero-icon {
        width: 48px !important;
        height: 48px !important;
        border-radius: 12px !important;
    }

    .estatus-drawer-body>.estatus-drawer-section {
        padding: 16px 18px !important;
        margin-bottom: 16px !important;
        border-radius: 12px !important;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.06) !important;
    }

    .estatus-drawer-body .estatus-drawer-section-title {
        gap: 8px !important;
        padding-bottom: 8px !important;
        margin-bottom: 8px !important;
    }

    .estatus-drawer-body .estatus-drawer-alert {
        gap: 12px !important;
        padding: 12px 14px !important;
        margin-bottom: 14px !important;
        border-radius: 12px !important;
    }

    .estatus-drawer-body .estatus-drawer-pending-payments {
        margin: 0 0 14px;
        padding: 14px 16px;
        border: 1px solid #f3d48a;
        border-left: 4px solid #ca8a04;
        border-radius: 12px;
        background: linear-gradient(135deg, #fffaf0 0%, #fff4d6 100%);
        color: #49320b;
        box-shadow: 0 3px 12px rgba(138, 87, 0, 0.08);
    }

    .estatus-drawer-body .estatus-drawer-pending-heading {
        display: flex;
        align-items: center;
        gap: 11px;
        margin-bottom: 12px;
    }

    .estatus-drawer-body .estatus-drawer-pending-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        border-radius: 10px;
        background: #fff0c2;
        color: #9a6700;
        font-size: 1.1rem;
    }

    .estatus-drawer-body .estatus-drawer-pending-heading div {
        display: flex;
        flex-direction: column;
        gap: 2px;
        margin: 0;
    }

    .estatus-drawer-body .estatus-drawer-pending-heading strong {
        margin: 0;
        color: #49320b !important;
        font-size: 1.1rem !important;
    }

    .estatus-drawer-body .estatus-drawer-pending-heading span:last-child {
        color: #76520c;
        font-size: 1rem;
    }

    .estatus-drawer-body .estatus-drawer-pending-total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 8px;
        padding: 10px 0;
        border-top: 1px solid rgba(154, 103, 0, 0.18);
        border-bottom: 1px solid rgba(154, 103, 0, 0.18);
        color: #60450f;
        font-size: 1rem;
    }

    .estatus-drawer-body .estatus-drawer-pending-total strong {
        flex: 0 0 auto;
        margin: 0;
        color: #49320b !important;
        font-size: 1.15rem !important;
    }

    .estatus-drawer-body .estatus-drawer-payment {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 0;
        border-bottom: 1px solid rgba(154, 103, 0, 0.12);
    }

    .estatus-drawer-body .estatus-drawer-payment:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .estatus-drawer-body .estatus-drawer-payment-main,
    .estatus-drawer-body .estatus-drawer-payment-meta {
        display: flex;
        flex-direction: column;
        gap: 2px;
        margin: 0;
    }

    .estatus-drawer-body .estatus-drawer-payment-main strong {
        margin: 0;
        color: #49320b !important;
        font-size: 1.05rem !important;
    }

    .estatus-drawer-body .estatus-drawer-payment-main span,
    .estatus-drawer-body .estatus-drawer-payment-meta span {
        color: #76520c;
        font-size: 0.95rem;
        line-height: 1.45;
    }

    .estatus-drawer-body .estatus-drawer-payment-meta {
        text-align: right;
        overflow-wrap: anywhere;
    }

    .estatus-drawer-body .estatus-drawer-actions {
        position: sticky;
        bottom: 0;
        z-index: 3;
        margin: 14px -18px 0 !important;
        padding: 12px 18px max(10px, env(safe-area-inset-bottom)) !important;
        border-top: 1px solid #e5e7eb !important;
        background: rgba(255, 255, 255, 0.96);
        box-shadow: 0 -8px 18px rgba(15, 23, 42, 0.07);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
    }

    .estatus-drawer-body .estatus-drawer-actions>div:last-child {
        gap: 8px !important;
    }

    .estatus-drawer-body .estatus-drawer-actions a {
        min-width: 0;
        padding: 12px 10px !important;
        gap: 5px !important;
        border-radius: 10px !important;
        font-size: 1.05rem !important;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.12) !important;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .estatus-drawer-body .estatus-drawer-actions a:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(15, 23, 42, 0.16) !important;
    }

    .estatus-drawer-body .estatus-drawer-actions a i {
        font-size: 1.15rem !important;
    }

    .estatus-drawer-body .drawer-action-contracts {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%) !important;
        color: #ffffff !important;
        border-color: #4338ca !important;
    }

    .estatus-drawer-body .drawer-action-contracts,
    .estatus-drawer-body .drawer-action-contracts span,
    .estatus-drawer-body .drawer-action-contracts i {
        color: #ffffff !important;
    }

    .estatus-drawer-body .drawer-action-payments {
        background: #ecfdf5 !important;
        color: #047857 !important;
        border-color: #a7f3d0 !important;
    }

    .estatus-drawer-body .drawer-action-affiliate {
        background: #dd7916 !important;
        color: #ffffff !important;
        border-color: #c5650d !important;
    }

    .estatus-drawer-body .drawer-action-affiliate,
    .estatus-drawer-body .drawer-action-affiliate span,
    .estatus-drawer-body .drawer-action-affiliate i {
        color: #ffffff !important;
    }

    @media (max-width: 576px) {
        .estatus-drawer-body {
            padding: 12px 14px 0 !important;
        }

        .estatus-drawer-body .estatus-drawer-actions {
            margin: 12px -14px 0 !important;
            padding: 10px 14px max(8px, env(safe-area-inset-bottom)) !important;
        }

        .estatus-drawer-body .estatus-drawer-actions>div:last-child {
            gap: 6px !important;
        }
    }
</style>