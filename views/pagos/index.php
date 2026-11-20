<?php

use app\models\Pagos;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use kartik\grid\GridView;
use kartik\switchinput\SwitchInput;
use yii\helpers\ArrayHelper;

/** @var yii\web\View $this */
/** @var app\models\PagosSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'GESTIÓN DE PAGOS';
$this->params['breadcrumbs'][] = $this->title;

// List of statuses for the 'estatus' filter
$estatusList = [
    'Conciliado' => 'Conciliado',
    'Por Conciliar' => 'Por Conciliar',
];

// List of payment methods for the filter
$metodoPagoList = [
    'Efectivo' => 'Efectivo',
    'Pago Móvil' => 'Pago Móvil',
    'Paypal' => 'Paypal',
    'Punto de Venta' => 'Punto de Venta',
    'Transferencia' => 'Transferencia',
    'Zelle' => 'Zelle',
];

$css = <<<CSS
/* ============================================================
   MICROSOFT FLUENT DESIGN SYSTEM - PROFESSIONAL STYLES
   ============================================================ */

:root {
    --ms-blue: #0078d4;
    --ms-dark-blue: #106ebe;
    --ms-green: #107c10;
    --ms-red: #d13438;
    --ms-purple: #6b69d6;
    --ms-teal: #00b7c3;
    --ms-gold: #ffaa44;
    --ms-gray-100: #f3f2f1;
    --ms-gray-200: #e1dfdd;
    --ms-gray-300: #c8c6c4;
    --ms-gray-600: #605e5c;
    --ms-gray-800: #323130;
}

/* ============================================================
   PAGE HEADER — two-row layout: title block + stats panel
   ============================================================ */
.pagos-index .page-header-modern {
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
    border-radius: 0px;
    padding: 28px 32px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.pagos-index .page-header-modern::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--ms-blue), var(--ms-teal), var(--ms-purple));
}

.pagos-index .page-header-modern::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 1px;
    background: rgba(255, 255, 255, 0.1);
}

/* Row 1: title + breadcrumb */
.pagos-index .page-title-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    position: relative;
    z-index: 1;
}

.pagos-index .page-title-modern {
    font-size: 28px;
    font-weight: 600;
    color: white;
    margin: 0;
    letter-spacing: -0.2px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.pagos-index .page-title-modern i {
    font-size: 32px;
    background: linear-gradient(135deg, var(--ms-blue), #00b7c3);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.pagos-index .page-title-modern small {
    font-size: 14px;
    font-weight: 400;
    opacity: 0.8;
    margin-left: 10px;
}

/* Breadcrumb sits beneath the title */
.pagos-index .page-breadcrumb-row {
    margin-top: 10px;
    position: relative;
    z-index: 1;
}

.pagos-index .page-breadcrumb-row .breadcrumb {
    background: transparent !important;
    margin: 0;
    padding: 0;
    font-size: 13px;
}

.pagos-index .page-breadcrumb-row .breadcrumb-item a {
    color: rgba(255, 255, 255, 0.55);
    text-decoration: none;
    transition: color 0.15s ease;
}

.pagos-index .page-breadcrumb-row .breadcrumb-item a:hover {
    color: rgba(255, 255, 255, 0.95);
}

.pagos-index .page-breadcrumb-row .breadcrumb-item.active {
    color: rgba(255, 255, 255, 0.85);
}

.pagos-index .page-breadcrumb-row .breadcrumb-item + .breadcrumb-item::before {
    color: rgba(255, 255, 255, 0.35);
}

/* Row 2: stats panel — glass card with dividers */
.pagos-index .stats-panel {
    display: grid;
    grid-template-columns: repeat(4, minmax(150px, 1fr));
    gap: 0;
    background: rgba(255, 255, 255, 0.06);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 12px;
    padding: 4px;
    margin-top: 20px;
    position: relative;
    z-index: 1;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08);
}

.pagos-index .stat-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 18px;
    color: white;
    border-radius: 8px;
    transition: background 0.2s ease, transform 0.2s ease;
    position: relative;
    min-width: 0;
}

.pagos-index .stat-item:hover {
    background: rgba(255, 255, 255, 0.08);
}

/* Vertical divider between stats */
.pagos-index .stat-item + .stat-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 20%;
    bottom: 20%;
    width: 1px;
    background: rgba(255, 255, 255, 0.14);
}

.pagos-index .stat-icon {
    flex: 0 0 auto;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.12);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: #ffffff;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.18);
}

.pagos-index .stat-body {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 1px;
}

.pagos-index .stat-number {
    font-size: 22px;
    font-weight: 700;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
    color: #ffffff;
}

.pagos-index .stat-label {
    font-size: 11px;
    font-weight: 500;
    opacity: 0.75;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    color: #ffffff;
}

/* Color accents per stat, subtle and readable */
.pagos-index .stat-item.is-total    .stat-icon { color: #c7b8ff; }
.pagos-index .stat-item.is-corp     .stat-icon { color: #b18cff; }
.pagos-index .stat-item.is-done     .stat-icon { color: #a8e6a3; }
.pagos-index .stat-item.is-pending  .stat-icon { color: #ffcf80; }

@media (max-width: 992px) {
    .pagos-index .stats-panel {
        grid-template-columns: repeat(2, minmax(150px, 1fr));
    }
    .pagos-index .stat-item + .stat-item::before {
        display: none;
    }
    .pagos-index .stat-item {
        padding: 12px 16px;
    }
}

@media (max-width: 576px) {
    .pagos-index .stats-panel {
        grid-template-columns: 1fr;
    }
    .pagos-index .page-title-modern {
        font-size: 22px;
    }
    .pagos-index .page-title-modern i {
        font-size: 26px;
    }
    .pagos-index .page-title-modern small {
        display: block;
        margin-left: 0;
        font-size: 12px;
    }
}

/* Card Styles - Microsoft Fluent */
.pagos-index .ms-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08), 0 1px 2px rgba(0, 0, 0, 0.04);
    overflow: hidden;
    transition: box-shadow 0.2s ease;
}

.pagos-index .ms-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
}

/* ============================================================
   MAIN CARD HEADER — proper toolbar strip
   ============================================================ */
.pagos-index .ms-card-header {
    padding: 14px 20px;
    background: linear-gradient(180deg, #f9fafb 0%, var(--ms-gray-100) 100%);
    border-bottom: 1px solid var(--ms-gray-200);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.pagos-index .ms-card-header .section-title {
    font-size: 1.15rem;
    font-weight: 700;
    color: #343a40;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    line-height: 1.3;
    min-width: 0;
}

.pagos-index .ms-card-header .section-title i {
    font-size: 1.05rem;
    color: #4f46e5;
    flex: 0 0 auto;
}

.pagos-index .ms-card-header .records-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    background: rgba(79, 70, 229, 0.08);
    border: 1px solid rgba(79, 70, 229, 0.20);
    color: #4f46e5;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.2px;
    white-space: nowrap;
}

.pagos-index .ms-card-header .records-badge i {
    font-size: 0.75rem;
}

.pagos-index .ms-card-header .header-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 0 0 auto;
}

.pagos-index .btn-refresh {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    font-size: 0.82rem;
    font-weight: 600;
    border-radius: 8px;
    background: #ffffff;
    color: #4f46e5;
    border: 1px solid rgba(79, 70, 229, 0.25);
    transition: all 0.15s ease;
    white-space: nowrap;
}

.pagos-index .btn-refresh:hover {
    background: #4f46e5;
    color: #ffffff;
    border-color: #4f46e5;
    text-decoration: none;
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(79, 70, 229, 0.25);
}

.pagos-index .btn-refresh i {
    font-size: 0.85rem;
}

/* ============================================================
   LEGEND — Fancy card-based design with tooltips
   ============================================================ */
.pagos-index .legend-shell {
    background: linear-gradient(135deg, #f8f9ff 0%, #f3f2f1 100%);
    border-radius: 14px;
    border: 1px solid var(--ms-gray-200);
    padding: 28px 30px;
    position: relative;
    overflow: hidden;
}

.pagos-index .legend-shell::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--ms-blue), var(--ms-teal), var(--ms-purple));
    opacity: 0.9;
}

.pagos-index .legend-shell-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 24px;
    padding-bottom: 18px;
    border-bottom: 1px dashed var(--ms-gray-300);
}

.pagos-index .legend-shell-header i {
    font-size: 1.5rem;
    color: #4f46e5;
}

.pagos-index .legend-shell-header h4 {
    font-size: 1.35rem;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    color: var(--ms-gray-800);
    margin: 0;
}

.pagos-index .legend-section {
    margin-bottom: 28px;
}

.pagos-index .legend-section:last-child { margin-bottom: 0; }

.pagos-index .legend-section-title {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 1.08rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--ms-gray-600);
    margin-bottom: 16px;
}

.pagos-index .legend-section-title .legend-section-dot {
    display: inline-block;
    width: 10px; height: 10px;
    border-radius: 50%;
    background: #4f46e5;
    box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.15);
}

.pagos-index .legend-cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 14px;
}

.pagos-index .legend-card {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 16px 20px;
    background: #ffffff;
    border: 1px solid var(--ms-gray-200);
    border-radius: 12px;
    cursor: help;
    transition: all 0.2s ease;
    outline: none;
    position: relative;
}

.pagos-index .legend-card:hover,
.pagos-index .legend-card:focus-visible {
    border-color: rgba(79, 70, 229, 0.4);
    background: #fafbff;
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.10);
}

.pagos-index .legend-card-swatch {
    flex: 0 0 auto;
    width: 50px;
    height: 50px;
    border-radius: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    color: #ffffff;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.25), 0 2px 6px rgba(15, 23, 42, 0.10);
}

.pagos-index .legend-card-swatch.is-corporate { background: linear-gradient(135deg, #6610f2, #593196); }
.pagos-index .legend-card-swatch.is-covered   { background: linear-gradient(135deg, #20c997, #12a87a); }
.pagos-index .legend-card-swatch.is-affiliate { background: linear-gradient(135deg, #ffc107, #e0a800); color: #212529; }
.pagos-index .legend-card-swatch.is-individual{ background: linear-gradient(135deg, #17a2b8, #138496); }

.pagos-index .legend-card-swatch.is-pending {
    background: #fff4d6;
    border: 3px solid #ffaa44;
    color: #8a6500;
}
.pagos-index .legend-card-swatch.is-done {
    background: #e8f5e9;
    border: 3px solid #107c10;
    color: #0b5e0b;
}

.pagos-index .legend-card-text {
    display: flex;
    flex-direction: column;
    min-width: 0;
    gap: 2px;
}

.pagos-index .legend-card-title {
    font-size: 1.17rem;
    font-weight: 700;
    color: var(--ms-gray-800);
    text-transform: uppercase;
    letter-spacing: 0.4px;
    line-height: 1.25;
}

.pagos-index .legend-card-subtitle {
    font-size: 1.08rem;
    color: var(--ms-gray-600);
    line-height: 1.4;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

@media (max-width: 1200px) {
    .pagos-index .legend-card-subtitle {
        white-space: normal;
    }
}

.pagos-index .tooltip.bs-tooltip-top .arrow::before,
.pagos-index .tooltip.bs-tooltip-bottom .arrow::before,
.pagos-index .tooltip.bs-tooltip-left .arrow::before,
.pagos-index .tooltip.bs-tooltip-right .arrow::before {
    border-top-color: var(--ms-gray-800);
    border-bottom-color: var(--ms-gray-800);
    border-left-color: var(--ms-gray-800);
    border-right-color: var(--ms-gray-800);
}

.pagos-index .tooltip .tooltip-inner {
    background: var(--ms-gray-800);
    color: #ffffff;
    font-size: 1.1rem;
    line-height: 1.5;
    padding: 12px 16px;
    border-radius: 8px;
    max-width: 380px;
    text-align: left;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.25);
}

/* ============================================================
   PAYMENT TYPE BADGES
   ============================================================ */
.corporate-type-badge {
    background: linear-gradient(135deg, #6610f2, #593196);
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 8px 12px;
    border-radius: 6px;
    font-weight: 600;
    box-shadow: 0 2px 4px rgba(102, 16, 242, 0.2);
    transition: transform 0.2s ease;
}

.corporate-type-badge:hover { transform: translateY(-1px); }
.corporate-type-badge i { font-size: 1.2em; margin-bottom: 4px; }
.corporate-type-badge div { font-size: 0.85em; letter-spacing: 0.5px; }
.corporate-type-badge small { font-size: 0.7em; opacity: 0.9; margin-top: 2px; }

.company-covered-badge {
    background: linear-gradient(135deg, #20c997, #12a87a);
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 8px 12px;
    border-radius: 6px;
    font-weight: 600;
    box-shadow: 0 2px 4px rgba(32, 201, 151, 0.2);
    transition: transform 0.2s ease;
}

.company-covered-badge:hover { transform: translateY(-1px); }
.company-covered-badge i { font-size: 1.2em; margin-bottom: 4px; }
.company-covered-badge div { font-size: 0.85em; letter-spacing: 0.5px; }
.company-covered-badge small { font-size: 0.7em; opacity: 0.9; margin-top: 2px; }

.affiliate-type-badge {
    background: linear-gradient(135deg, #ffc107, #e0a800);
    color: #212529;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 8px 12px;
    border-radius: 6px;
    font-weight: 600;
    box-shadow: 0 2px 4px rgba(255, 193, 7, 0.2);
    transition: transform 0.2s ease;
}

.affiliate-type-badge:hover { transform: translateY(-1px); }
.affiliate-type-badge i { font-size: 1.2em; margin-bottom: 4px; }
.affiliate-type-badge div { font-size: 0.85em; letter-spacing: 0.5px; }
.affiliate-type-badge small { font-size: 0.7em; opacity: 0.9; margin-top: 2px; }

.individual-type-badge {
    background: linear-gradient(135deg, #17a2b8, #138496);
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 8px 12px;
    border-radius: 6px;
    font-weight: 600;
    box-shadow: 0 2px 4px rgba(23, 162, 184, 0.2);
    transition: transform 0.2s ease;
}

.individual-type-badge:hover { transform: translateY(-1px); }
.individual-type-badge i { font-size: 1.2em; margin-bottom: 4px; }
.individual-type-badge div { font-size: 0.85em; letter-spacing: 0.5px; }
.individual-type-badge small { font-size: 0.7em; opacity: 0.9; margin-top: 2px; }

.payment-method-badge {
    display: inline-block;
    background: rgba(0, 0, 0, 0.05);
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.7em;
    margin-top: 6px;
    font-weight: normal;
}

/* ============================================================
   HIERARCHY VISUAL CONNECTORS
   ============================================================ */
.corporate-main-cell {
    border-top: 2px solid #6610f2 !important;
    border-bottom: 2px solid #6610f2 !important;
}

.corporate-group-start { border-left: 4px solid #6610f2 !important; }

.corporate-group-header-cell {
    background: linear-gradient(to right, rgba(102, 16, 242, 0.1), rgba(102, 16, 242, 0.05)) !important;
    border-bottom: 1px solid rgba(102, 16, 242, 0.2) !important;
}

.affiliate-cell { border-left: 3px solid rgba(255, 193, 7, 0.5) !important; }

.affiliate-in-group-cell { position: relative; }

.affiliate-in-group-cell::before {
    content: "";
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 15px;
    background: linear-gradient(to right, rgba(255, 193, 7, 0.1), transparent);
}

.corporate-group-header-cell + .affiliate-in-group-cell { border-top: none !important; }
.affiliate-in-group-cell:last-of-type { border-bottom: 2px dashed #dee2e6 !important; }
.individual-single-cell { border-top: 1px solid #f8f9fa !important; }

.payment-connection { padding: 5px; }

.connection-line {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 3px;
    padding-top: 3px;
    border-top: 1px dashed #dee2e6;
}

.parent-payment-ref {
    padding: 5px;
    background-color: rgba(102, 16, 242, 0.05);
    border-radius: 4px;
}

.corporate-tipo-cell {
    background-color: rgba(102, 16, 242, 0.05);
    border: 1px solid rgba(102, 16, 242, 0.1);
    border-radius: 4px;
}

.company-covered-tipo-cell {
    background-color: rgba(32, 201, 151, 0.05);
    border: 1px solid rgba(32, 201, 151, 0.1);
    border-radius: 4px;
}

.affiliate-tipo-cell {
    background-color: rgba(255, 193, 7, 0.05);
    border: 1px solid rgba(255, 193, 7, 0.1);
    border-radius: 4px;
}

.individual-tipo-cell {
    background-color: rgba(23, 162, 184, 0.05);
    border: 1px solid rgba(23, 162, 184, 0.1);
    border-radius: 4px;
}

/* ============================================================
   CONCILIATION STATE — ROW BACKGROUND COLOR CODING
   ============================================================ */
.pagos-index table.kv-grid-table > tbody > tr,
.pagos-index .table-responsive-scroll table > tbody > tr {
    transition: background-color 0.2s ease, box-shadow 0.2s ease;
}

.pagos-index .table-responsive-scroll table > tbody > tr.pagos-row-pending > td,
.pagos-index table.kv-grid-table > tbody > tr.pagos-row-pending > td {
    background-color: #fff4d6 !important;
    border-top:    1px solid rgba(255, 170, 68, 0.28) !important;
    border-bottom: 1px solid rgba(255, 170, 68, 0.28) !important;
}

.pagos-index .table-responsive-scroll table > tbody > tr.pagos-row-pending > td:first-child,
.pagos-index table.kv-grid-table > tbody > tr.pagos-row-pending > td:first-child {
    border-left: 4px solid #ffaa44 !important;
    box-shadow: inset 6px 0 12px -8px rgba(255, 170, 68, 0.6);
}

.pagos-index .table-responsive-scroll table > tbody > tr.pagos-row-pending:hover > td,
.pagos-index table.kv-grid-table > tbody > tr.pagos-row-pending:hover > td {
    background-color: #ffedb8 !important;
}

.pagos-index .table-responsive-scroll table > tbody > tr.pagos-row-done > td,
.pagos-index table.kv-grid-table > tbody > tr.pagos-row-done > td {
    background-color: #e8f5e9 !important;
    border-top:    1px solid rgba(16, 124, 16, 0.20) !important;
    border-bottom: 1px solid rgba(16, 124, 16, 0.20) !important;
}

.pagos-index .table-responsive-scroll table > tbody > tr.pagos-row-done > td:first-child,
.pagos-index table.kv-grid-table > tbody > tr.pagos-row-done > td:first-child {
    border-left: 4px solid #107c10 !important;
    box-shadow: inset 6px 0 12px -8px rgba(16, 124, 16, 0.35);
}

.pagos-index .table-responsive-scroll table > tbody > tr.pagos-row-done:hover > td,
.pagos-index table.kv-grid-table > tbody > tr.pagos-row-done:hover > td {
    background-color: #d4ebd4 !important;
}

@media (prefers-reduced-motion: reduce) {
    .pagos-index table > tbody > tr { transition: none !important; }
}

/* ============================================================
   ACTIONS COLUMN FIXES
   ============================================================ */
.kv-grid-table .kv-action-column {
    white-space: nowrap;
    min-width: 100px;
    width: 100px;
}

.kv-grid-table .kv-action-column a {
    display: inline-block;
    margin: 0 4px;
    padding: 6px 8px;
    border-radius: 4px;
    transition: all 0.2s ease;
    text-decoration: none;
}

.kv-grid-table .kv-action-column a:hover {
    background-color: rgba(0, 0, 0, 0.05);
    transform: translateY(-1px);
}

.kv-grid-table .kv-action-column a i { font-size: 18px; }

.action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px; height: 32px;
    border-radius: 6px;
    transition: all 0.2s ease;
    text-decoration: none;
}

.action-btn:hover { transform: translateY(-2px); text-decoration: none; }
.action-btn-view { color: #17a2b8; background-color: rgba(23, 162, 184, 0.1); }
.action-btn-view:hover { color: #0f6674; background-color: rgba(23, 162, 184, 0.2); }
.action-btn-update { color: #ffc107; background-color: rgba(255, 193, 7, 0.1); }
.action-btn-update:hover { color: #e0a800; background-color: rgba(255, 193, 7, 0.2); }
.action-btn-delete { color: #dc3545; background-color: rgba(220, 53, 69, 0.1); }
.action-btn-delete:hover { color: #bd2130; background-color: rgba(220, 53, 69, 0.2); }

/* ============================================================
   DUAL SCROLLBAR — reorganized "Scroller" pill
   ============================================================ */
.pagos-index .table-responsive-scroll {
    overflow-x: auto;
    overflow-y: visible;
    -webkit-overflow-scrolling: touch;
}

.pagos-index .top-scrollbar-shell {
    display: none;
    align-items: center;
    gap: 10px;
    margin: 0 12px 12px 12px;
    padding: 6px 10px 6px 6px;
    border-radius: 999px;
    background: linear-gradient(135deg, #f8f9ff 0%, #eef2ff 100%);
    border: 1px solid rgba(99, 102, 241, 0.18);
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.9),
        0 2px 6px rgba(15, 23, 42, 0.06);
    position: relative;
    overflow: hidden;
    transition: box-shadow 0.25s ease, border-color 0.25s ease;
}

.pagos-index .top-scrollbar-shell::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ms-blue) 0%, var(--ms-teal) 35%, var(--ms-purple) 70%, var(--ms-blue) 100%);
    background-size: 200% 100%;
    animation: scrollbarAccentSlide 6s linear infinite;
    opacity: 0.85;
}

@keyframes scrollbarAccentSlide {
    0%   { background-position:   0% 50%; }
    100% { background-position: 200% 50%; }
}

.pagos-index .top-scrollbar-shell:hover {
    border-color: rgba(99, 102, 241, 0.4);
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.9),
        0 4px 14px rgba(99, 102, 241, 0.15);
}

/* "Scroller" pill — replaces flat text hint */
.pagos-index .top-scrollbar-hint {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    background: linear-gradient(135deg, #4f46e5, #6366f1);
    color: #ffffff;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.7px;
    text-transform: uppercase;
    white-space: nowrap;
    user-select: none;
    flex: 0 0 auto;
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.25),
        0 2px 6px rgba(79, 70, 229, 0.35);
}

.pagos-index .top-scrollbar-hint i {
    font-size: 11px;
    animation: scrollbarHintPulse 2.4s ease-in-out infinite;
}

@keyframes scrollbarHintPulse {
    0%, 100% { transform: translateX(0);   opacity: 1;   }
    50%      { transform: translateX(3px); opacity: 0.7; }
}

.pagos-index .top-scrollbar-arrow {
    flex: 0 0 auto;
    width: 28px; height: 28px;
    border: none;
    border-radius: 50%;
    background: #ffffff;
    color: #4f46e5;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    padding: 0;
    box-shadow:
        inset 0 0 0 1px rgba(99, 102, 241, 0.18),
        0 1px 3px rgba(15, 23, 42, 0.08);
    transition: all 0.2s ease;
}

.pagos-index .top-scrollbar-arrow:hover {
    background: linear-gradient(135deg, #6366f1, #4f46e5);
    color: #ffffff;
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(79, 70, 229, 0.35);
}

.pagos-index .top-scrollbar-arrow:active {
    transform: translateY(0);
    box-shadow: 0 1px 2px rgba(79, 70, 229, 0.3);
}

.pagos-index .top-scrollbar-arrow i { font-size: 11px; }

.pagos-index .top-native-scrollbar {
    flex: 1 1 auto;
    height: 14px;
    overflow-x: scroll;
    overflow-y: hidden;
    cursor: pointer;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
    scrollbar-color: #6366f1 #e0e7ff;
    border-radius: 999px;
}

.pagos-index .top-native-scrollbar .top-native-dummy {
    display: inline-block;
    width: 100%;
    min-height: 1px;
    height: 1px;
}

.pagos-index .top-native-scrollbar::-webkit-scrollbar,
.pagos-index .table-responsive-scroll::-webkit-scrollbar { height: 12px; }

.pagos-index .top-native-scrollbar::-webkit-scrollbar-track {
    background: linear-gradient(90deg, #e0e7ff 0%, #ede9fe 100%);
    border-radius: 999px;
    box-shadow: inset 0 1px 2px rgba(79, 70, 229, 0.08);
}

.pagos-index .table-responsive-scroll::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 6px;
}

.pagos-index .top-native-scrollbar::-webkit-scrollbar-thumb {
    background: linear-gradient(90deg, #6366f1 0%, #8b5cf6 50%, #06b6d4 100%);
    background-size: 200% 100%;
    border-radius: 999px;
    border: 2px solid transparent;
    background-clip: padding-box;
    transition: all 0.2s ease;
}

.pagos-index .top-native-scrollbar:hover::-webkit-scrollbar-thumb {
    background: linear-gradient(90deg, #4f46e5 0%, #7c3aed 50%, #0891b2 100%);
    background-size: 200% 100%;
    box-shadow: 0 0 8px rgba(99, 102, 241, 0.55);
}

.pagos-index .table-responsive-scroll::-webkit-scrollbar-thumb {
    background: linear-gradient(90deg, #c7d2fe 0%, #ddd6fe 100%);
    border-radius: 6px;
    transition: background 0.2s ease;
}

.pagos-index .table-responsive-scroll::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(90deg, #a5b4fc 0%, #c4b5fd 100%);
}

@media (prefers-reduced-motion: reduce) {
    .pagos-index .top-scrollbar-shell::before,
    .pagos-index .top-scrollbar-hint i { animation: none !important; }
}

@media (max-width: 768px) {
    .pagos-index .top-scrollbar-shell {
        margin: 0 8px 10px 8px;
        padding: 4px 8px 4px 4px;
        gap: 6px;
    }
    .pagos-index .top-scrollbar-hint {
        font-size: 9px;
        padding: 3px 10px;
        letter-spacing: 0.4px;
    }
    .pagos-index .top-scrollbar-hint i { font-size: 10px; }
    .pagos-index .top-scrollbar-arrow { width: 24px; height: 24px; }
}

/* ============================================================
   CONTRATANTE + AFILIADO — two-column payer/beneficiary layout
   ============================================================ */
.pagos-index .contratante-cell,
.pagos-index .afiliado-cell {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    gap: 3px;
    padding: 0;
    margin: 0 auto;
    line-height: 1.35;
    min-width: 0;
    width: 100%;
    font-size: inherit;
}

.pagos-index .contratante-name,
.pagos-index .afiliado-name {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    font-size: inherit;
    color: #1a1a1a;
    word-break: break-word;
    text-align: center;
    width: 100%;
}

.pagos-index .contratante-name strong,
.pagos-index .afiliado-name strong {
    font-weight: 600;
    color: #1a1a1a;
}

.pagos-index .contratante-icon {
    flex: 0 0 auto;
    font-size: 1em;
    line-height: 1;
}

.pagos-index .contratante-corporate .contratante-icon { color: #6610f2; }
.pagos-index .contratante-covered  .contratante-icon { color: #20c997; }
.pagos-index .contratante-individual .contratante-icon { color: #17a2b8; }

.pagos-index .contratante-id,
.pagos-index .afiliado-id {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 4px;
    width: 100%;
}

.pagos-index .contratante-id-badge,
.pagos-index .afiliado-id-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 1px 8px;
    border-radius: 999px;
    font-size: 0.75em;
    font-weight: 600;
    font-family: 'Segoe UI Mono', 'Consolas', monospace;
    letter-spacing: 0.2px;
    line-height: 1.5;
    white-space: nowrap;
    border: 1px solid transparent;
}

.pagos-index .contratante-id-badge i,
.pagos-index .afiliado-id-badge i {
    font-size: 0.9em;
    opacity: 0.85;
}

.pagos-index .contratante-id-corporate {
    background-color: rgba(102, 16, 242, 0.10);
    color: #4b0fa8;
    border-color: rgba(102, 16, 242, 0.25);
}

.pagos-index .contratante-id-covered,
.pagos-index .afiliado-id-covered {
    background-color: rgba(32, 201, 151, 0.10);
    color: #0f7a5a;
    border-color: rgba(32, 201, 151, 0.30);
}

.pagos-index .afiliado-id-affiliate {
    background-color: rgba(255, 193, 7, 0.12);
    color: #8a6500;
    border-color: rgba(255, 193, 7, 0.35);
}

.pagos-index .contratante-id-individual,
.pagos-index .afiliado-id-individual {
    background-color: rgba(23, 162, 184, 0.10);
    color: #0e5f6e;
    border-color: rgba(23, 162, 184, 0.30);
}

.pagos-index .contratante-subtitle {
    font-size: 0.75em;
    color: #605e5c;
    line-height: 1.3;
    text-align: center;
    width: 100%;
}

.pagos-index .contratante-subtitle i {
    font-size: 0.95em;
    margin-right: 3px;
    opacity: 0.8;
}

.pagos-index .afiliado-icon-covered   { color: #20c997; }
.pagos-index .afiliado-icon-affiliate { color: #e0a800; }
.pagos-index .afiliado-icon-individual { color: #17a2b8; }

.pagos-index .afiliado-master {
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 10px 14px;
    background: linear-gradient(135deg, rgba(102, 16, 242, 0.06), rgba(102, 16, 242, 0.02));
    border: 1px dashed rgba(102, 16, 242, 0.30);
    border-radius: 8px;
    transition: all 0.2s ease;
    width: 100%;
    margin: 0 auto;
}

.pagos-index button.afiliado-master {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    width: 100%;
    cursor: pointer;
    font-family: inherit;
    font-size: inherit;
    color: inherit;
    text-align: center;
    outline: none;
}

.pagos-index button.afiliado-master:hover {
    background: linear-gradient(135deg, rgba(102, 16, 242, 0.12), rgba(102, 16, 242, 0.05));
    border-color: rgba(102, 16, 242, 0.55);
    box-shadow: 0 2px 8px rgba(102, 16, 242, 0.15);
    transform: translateY(-1px);
}

.pagos-index button.afiliado-master:focus-visible {
    border-color: #6610f2;
    box-shadow: 0 0 0 3px rgba(102, 16, 242, 0.25);
}

.pagos-index .afiliado-master-count {
    display: inline-flex;
    align-items: baseline;
    justify-content: center;
    gap: 6px;
    font-size: 1em;
    color: #4b0fa8;
    line-height: 1.1;
}

.pagos-index .afiliado-master-count strong {
    font-size: 1.4em;
    font-weight: 700;
    color: #6610f2;
    letter-spacing: -0.2px;
    font-variant-numeric: tabular-nums;
    line-height: 1;
}

.pagos-index .afiliado-icon-master {
    color: #6610f2;
    font-size: 1.1em;
}

.pagos-index .afiliado-master-hint {
    font-size: 1.05em;
    color: #6610f2;
    opacity: 0.9;
    font-weight: 600;
    letter-spacing: 0.3px;
    line-height: 1.3;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
}

.pagos-index .afiliado-master-hint i {
    font-size: 0.9em;
    transition: transform 0.25s ease;
    animation: afiliadoHintPulse 2.4s ease-in-out infinite;
}

.pagos-index .afiliado-master-hint i.is-open,
.pagos-index button.afiliado-master[aria-expanded="true"] .afiliado-master-hint i {
    transform: rotate(180deg);
    animation: none;
}

@keyframes afiliadoHintPulse {
    0%, 100% { transform: translateY(0);   opacity: 0.9; }
    50%      { transform: translateY(2px); opacity: 1;   }
}

.pagos-index .afiliado-empty {
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 4px 6px;
    font-size: 0.8em;
    font-style: italic;
    color: #a4262c;
    background-color: rgba(209, 52, 56, 0.05);
    border: 1px dashed rgba(209, 52, 56, 0.30);
    border-radius: 6px;
    line-height: 1.3;
    width: 100%;
    margin: 0 auto;
}

.pagos-index .afiliado-empty i { margin-right: 4px; color: #d13438; font-size: 0.95em; }

.pagos-index .afiliado-group-connector {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 1px 6px;
    margin-bottom: 2px;
    border-radius: 4px;
    background-color: rgba(102, 16, 242, 0.04);
    color: #605e5c;
    font-size: 0.7em;
    line-height: 1.3;
    text-align: center;
    width: 100%;
}

.pagos-index .afiliado-group-connector i { color: #6610f2; font-size: 0.95em; }

@media (prefers-reduced-motion: reduce) {
    .pagos-index .afiliado-master-hint i { animation: none !important; }
    .pagos-index button.afiliado-master { transition: none !important; }
}

@media (max-width: 768px) {
    .pagos-index .contratante-id-badge,
    .pagos-index .afiliado-id-badge {
        font-size: 0.72em;
        padding: 1px 6px;
    }
    .pagos-index .contratante-subtitle { font-size: 0.72em; }
}

/* ============================================================
   OFF-CANVAS DRAWER — Corporate affiliates list
   ============================================================ */

.pagos-drawer-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(2px);
    z-index: 1040;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.25s ease, visibility 0.25s ease;
}

.pagos-drawer-backdrop.is-open {
    opacity: 1;
    visibility: visible;
}

.pagos-drawer {
    position: fixed;
    top: 0; right: 0; bottom: 0;
    width: min(560px, 96vw);
    background: #ffffff;
    box-shadow: -12px 0 32px rgba(15, 23, 42, 0.18);
    z-index: 1041;
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    visibility: hidden;
    font-size: 22.5px;
    color: #1a1a1a;
    line-height: 1.5;
}

.pagos-drawer.is-open {
    transform: translateX(0);
    visibility: visible;
}

@media (prefers-reduced-motion: reduce) {
    .pagos-drawer,
    .pagos-drawer-backdrop { transition: none !important; }
}

.pagos-drawer-header {
    padding: 32px 36px 26px 36px;
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 60%, #0f3460 100%);
    color: #ffffff;
    position: relative;
    overflow: hidden;
    flex: 0 0 auto;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.pagos-drawer-header::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, #6610f2, #00b7c3, #0078d4);
}

.pagos-drawer-header::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 1px;
    background: rgba(255, 255, 255, 0.10);
}

.pagos-drawer-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.pagos-drawer-header-info {
    flex: 1 1 auto;
    min-width: 0;
}

.pagos-drawer-title {
    font-size: 1.875rem;
    font-weight: 700;
    line-height: 1.3;
    margin: 0 0 8px 0;
    padding-right: 60px;
    color: #ffffff;
    display: flex;
    align-items: center;
    gap: 14px;
    letter-spacing: -0.1px;
}

.pagos-drawer-title i {
    font-size: 1.65rem;
    color: #c7b8ff;
    flex: 0 0 auto;
}

.pagos-drawer-title span {
    color: #ffffff;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.pagos-drawer-subtitle {
    font-size: 1.3125rem;
    font-weight: 400;
    line-height: 1.4;
    margin: 0;
    color: rgba(255, 255, 255, 0.85);
    display: flex;
    align-items: center;
    gap: 8px;
}

.pagos-drawer-subtitle i {
    font-size: 1.15rem;
    color: rgba(255, 255, 255, 0.7);
    flex: 0 0 auto;
}

.pagos-drawer-subtitle span {
    color: inherit;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.pagos-drawer-count-badge {
    flex: 0 0 auto;
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    padding: 14px 22px;
    border-radius: 16px;
    background: linear-gradient(135deg, #ffffff 0%, #eef2ff 100%);
    color: #4b0fa8;
    box-shadow:
        0 6px 18px rgba(102, 16, 242, 0.35),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);
    border: 1px solid rgba(255, 255, 255, 0.6);
    text-align: center;
    min-width: 130px;
    position: relative;
    overflow: hidden;
    animation: countBadgeGlow 3.6s ease-in-out infinite;
}

.pagos-drawer-count-badge::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, #6610f2, #00b7c3, #0078d4);
}

.pagos-drawer-count-badge .count-number {
    font-size: 2.6rem;
    font-weight: 800;
    line-height: 1;
    color: #6610f2;
    letter-spacing: -1px;
    font-variant-numeric: tabular-nums;
    text-shadow: 0 1px 2px rgba(102, 16, 242, 0.18);
}

.pagos-drawer-count-badge .count-label {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: #4b0fa8;
    opacity: 0.85;
    line-height: 1;
    margin-top: 2px;
}

@keyframes countBadgeGlow {
    0%, 100% {
        box-shadow:
            0 6px 18px rgba(102, 16, 242, 0.35),
            inset 0 1px 0 rgba(255, 255, 255, 0.9);
    }
    50% {
        box-shadow:
            0 8px 26px rgba(102, 16, 242, 0.55),
            inset 0 1px 0 rgba(255, 255, 255, 0.9);
    }
}

@media (prefers-reduced-motion: reduce) {
    .pagos-drawer-count-badge { animation: none !important; }
}

.pagos-drawer-close {
    position: absolute;
    top: 26px;
    right: 26px;
    width: 48px; height: 48px;
    border: none;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    transition: background 0.15s ease, transform 0.15s ease;
    z-index: 2;
}

.pagos-drawer-close:hover {
    background: rgba(255, 255, 255, 0.28);
    transform: scale(1.05);
    color: #ffffff;
}

.pagos-drawer-close:focus-visible {
    outline: 2px solid #ffffff;
    outline-offset: 2px;
}

.pagos-drawer-body {
    flex: 1 1 auto;
    overflow-y: auto;
    padding: 26px 30px 34px 30px;
    background: #ffffff;
    font-size: 22.5px;
    color: #1a1a1a;
    line-height: 1.55;
}

.pagos-drawer-body::-webkit-scrollbar { width: 14px; }
.pagos-drawer-body::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 6px; }
.pagos-drawer-body::-webkit-scrollbar-thumb {
    background: linear-gradient(180deg, #c7d2fe 0%, #a5b4fc 100%);
    border-radius: 6px;
    border: 3px solid transparent;
    background-clip: padding-box;
}
.pagos-drawer-body::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(180deg, #a5b4fc 0%, #818cf8 100%);
    background-clip: padding-box;
}

.pagos-drawer-footer {
    padding: 22px 30px;
    border-top: 1px solid #e1dfdd;
    background: #fafbfc;
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex: 0 0 auto;
}

.pagos-index .pagos-drawer-footer .total-line {
    background: none;
    padding: 0;
    margin: 0;
    display: block;
    flex: 1 1 auto;
    min-width: 0;
}

.pagos-index .drawer-footer-ref {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 18px;
    border-radius: 10px;
    background: rgba(102, 16, 242, 0.06);
    border: 1px solid rgba(102, 16, 242, 0.20);
    color: #4b0fa8;
    font-size: 1.03125rem;
}

.pagos-index .drawer-footer-ref i {
    flex: 0 0 auto;
    font-size: 1.15rem;
    color: #6610f2;
}

.pagos-index .drawer-footer-ref .ref-label {
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    font-size: 0.85rem;
    color: #4b0fa8;
    opacity: 0.8;
    white-space: nowrap;
}

.pagos-index .drawer-footer-ref .ref-value {
    font-family: 'Segoe UI Mono', 'Consolas', monospace;
    font-weight: 700;
    font-size: 1.15rem;
    color: #6610f2;
    letter-spacing: 0.3px;
    word-break: break-all;
    flex: 1 1 auto;
    min-width: 0;
}

.pagos-index .drawer-total-card {
    position: relative;
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 18px 22px 18px 28px;
    border-radius: 14px;
    background:
        linear-gradient(135deg, rgba(16, 124, 16, 0.08) 0%, rgba(16, 124, 16, 0.03) 60%, rgba(16, 124, 16, 0.08) 100%);
    border: 1px solid rgba(16, 124, 16, 0.22);
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.7),
        0 2px 10px rgba(16, 124, 16, 0.10);
    overflow: hidden;
    transition: box-shadow 0.25s ease, transform 0.25s ease;
}

.pagos-index .drawer-total-card::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 6px;
    background: linear-gradient(180deg, #107c10 0%, #0b5e0b 100%);
    border-top-left-radius: 14px;
    border-bottom-left-radius: 14px;
}

.pagos-index .drawer-total-card:hover {
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.7),
        0 6px 20px rgba(16, 124, 16, 0.18);
    transform: translateY(-1px);
}

.pagos-index .drawer-total-card.is-empty {
    background: linear-gradient(135deg, #f3f2f1 0%, #ecebea 100%);
    border-color: #d2d0ce;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.7);
}
.pagos-index .drawer-total-card.is-empty::before { background: #c8c6c4; }
.pagos-index .drawer-total-card.is-empty .drawer-total-number { color: #605e5c; animation: none; }
.pagos-index .drawer-total-card.is-empty .drawer-total-number-bs { color: #8a8886; }

.pagos-index .drawer-total-icon {
    flex: 0 0 auto;
    width: 60px;
    height: 60px;
    border-radius: 14px;
    background: linear-gradient(135deg, #107c10 0%, #0b5e0b 100%);
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.65rem;
    box-shadow:
        0 3px 8px rgba(16, 124, 16, 0.28),
        inset 0 1px 0 rgba(255, 255, 255, 0.25);
}

.pagos-index .drawer-total-card.is-empty .drawer-total-icon {
    background: linear-gradient(135deg, #a19f9d 0%, #8a8886 100%);
    box-shadow:
        0 3px 8px rgba(96, 94, 92, 0.20),
        inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.pagos-index .drawer-total-body {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.pagos-index .drawer-total-label {
    font-size: 1.03125rem;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: #0b5e0b;
    line-height: 1.2;
}

.pagos-index .drawer-total-card.is-empty .drawer-total-label { color: #605e5c; }

.pagos-index .drawer-total-amount {
    display: flex;
    align-items: baseline;
    gap: 8px;
    line-height: 1.1;
}

.pagos-index .drawer-total-number {
    font-size: 2.0625rem;
    font-weight: 800;
    color: #107c10;
    letter-spacing: -0.4px;
    font-variant-numeric: tabular-nums;
    animation: totalPulseGlow 4s ease-in-out infinite;
}

.pagos-index .drawer-total-currency {
    font-size: 1.21875rem;
    font-weight: 700;
    color: #0b5e0b;
    opacity: 0.75;
    letter-spacing: 0.4px;
}

.pagos-index .drawer-total-amount-bs {
    display: flex;
    align-items: baseline;
    gap: 8px;
    line-height: 1.15;
}

.pagos-index .drawer-total-number-bs {
    font-size: 1.40625rem;
    font-weight: 700;
    color: #0e7a3e;
    letter-spacing: -0.1px;
    font-variant-numeric: tabular-nums;
}

.pagos-index .drawer-total-currency-bs {
    font-size: 1.125rem;
    font-weight: 600;
    color: #0e7a3e;
    opacity: 0.8;
    letter-spacing: 0.3px;
}

.pagos-index .drawer-total-card.is-empty .drawer-total-currency,
.pagos-index .drawer-total-card.is-empty .drawer-total-currency-bs {
    color: #605e5c;
}

@keyframes totalPulseGlow {
    0%, 100% { text-shadow: 0 0 0 rgba(16, 124, 16, 0); }
    50%      { text-shadow: 0 0 12px rgba(16, 124, 16, 0.45); }
}

@media (prefers-reduced-motion: reduce) {
    .pagos-index .drawer-total-number { animation: none !important; }
    .pagos-index .drawer-total-card  { transition: none !important; }
}

@media (max-width: 480px) {
    .pagos-index .drawer-total-card { padding: 16px 18px 16px 24px; gap: 14px; }
    .pagos-index .drawer-total-icon { width: 52px; height: 52px; font-size: 1.4rem; }
    .pagos-index .drawer-total-number    { font-size: 1.75rem; }
    .pagos-index .drawer-total-number-bs { font-size: 1.2rem; }
}

.drawer-affiliate {
    position: relative;
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 22px 24px 22px 24px;
    border: 1px solid #e1dfdd;
    border-radius: 12px;
    margin-bottom: 16px;
    background: #ffffff;
    transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
}

.drawer-affiliate:hover {
    border-color: #6610f2;
    background: #faf7ff;
    box-shadow: 0 4px 12px rgba(102, 16, 242, 0.10);
    transform: translateY(-1px);
}

.drawer-affiliate-index {
    flex: 0 0 auto;
    width: 54px;
    height: 54px;
    border-radius: 12px;
    background: linear-gradient(135deg, #0078d4, #106ebe);
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 2.1rem;
    font-weight: 800;
    letter-spacing: -0.5px;
    box-shadow: 0 2px 8px rgba(0, 120, 212, 0.30);
    font-variant-numeric: tabular-nums;
}

.drawer-affiliate-body {
    flex: 1 1 auto;
    min-width: 0;
}

.drawer-affiliate-name {
    font-size: 1.5rem;
    font-weight: 600;
    color: #1a1a1a;
    margin: 0 0 8px 0;
    line-height: 1.35;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.drawer-affiliate-meta {
    font-size: 1.21875rem;
    color: #605e5c;
    line-height: 1.4;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

.drawer-affiliate-meta code {
    font-size: 1.21875rem;
    font-family: 'Segoe UI Mono', 'Consolas', monospace;
    background: rgba(23, 162, 184, 0.10);
    color: #0e5f6e;
    padding: 3px 12px;
    border-radius: 999px;
    font-weight: 600;
    letter-spacing: 0.2px;
}

.drawer-affiliate-meta .badge {
    font-size: 1.125rem;
    font-weight: 600;
    padding: 4px 12px;
    border-radius: 999px;
}

.drawer-affiliate-amount {
    flex: 0 0 auto;
    text-align: right;
    font-size: 1.5rem;
    font-weight: 700;
    color: #107c10;
    white-space: nowrap;
    line-height: 1.2;
}

.drawer-affiliate-amount small {
    display: block;
    font-size: 1.125rem;
    font-weight: 500;
    color: #605e5c;
    margin-top: 3px;
    letter-spacing: 0.3px;
}

.drawer-actions { display: flex; gap: 10px; justify-content: flex-end; }

.drawer-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 22px;
    border-radius: 8px;
    font-size: 1.3125rem;
    font-weight: 600;
    line-height: 1.4;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
}

.drawer-btn-primary {
    background: #6610f2;
    color: #ffffff;
}

.drawer-btn-primary:hover {
    background: #4b0fa8;
    color: #ffffff;
    text-decoration: none;
}

.drawer-btn-secondary {
    background: #f3f2f1;
    color: #323130;
    border-color: #d2d0ce;
}

.drawer-btn-secondary:hover {
    background: #e1dfdd;
    color: #1a1a1a;
    text-decoration: none;
}

.drawer-empty {
    text-align: center;
    padding: 60px 24px;
    color: #605e5c;
    font-size: 1.40625rem;
}

.drawer-empty i {
    font-size: 3.4rem;
    color: #c8c6c4;
    margin-bottom: 18px;
    display: block;
}

.drawer-empty p {
    margin: 0;
    font-size: 1.40625rem;
    line-height: 1.5;
}

.drawer-loading {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 16px;
    padding: 60px 24px;
    color: #6610f2;
    font-size: 1.40625rem;
    font-weight: 500;
}

.drawer-loading .spinner-border {
    width: 3rem;
    height: 3rem;
}
CSS;

$this->registerCss($css);

// Get accurate totals from the entire database (not just current page)
$totalPayments = Pagos::find()->count();
$totalCorporate = Pagos::find()
    ->where(['tipo_pago' => 'corporativo'])
    ->andWhere(['is not', 'corporativo_id', null])
    ->andWhere(['user_id' => null])
    ->count();
$totalConciliated = Pagos::find()
    ->where(['estatus' => 'Conciliado'])
    ->orWhere(['estatus' => '1'])
    ->count();
$totalPending = Pagos::find()
    ->where(['estatus' => 'Por Conciliar'])
    ->orWhere(['estatus' => '0'])
    ->orWhere(['estatus' => 'Inactivo'])
    ->count();
?>

<div class="pagos-index">

    <!-- ============================================================
         PAGE HEADER — title row + stats panel
         ============================================================ -->
    <div class="page-header-modern">
        <div class="page-title-row">
            <div>
                <div class="page-title-modern">
                    <i class="fas fa-credit-card"></i>
                    <?= Html::encode($this->title) ?>
                    <small>Gestión y conciliación de pagos</small>
                </div>
            </div>
        </div>
        <!-- Stats panel — glass card with dividers -->
        <div class="stats-panel">
            <div class="stat-item is-total">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-body">
                    <span class="stat-number"><?= number_format($totalPayments) ?></span>
                    <span class="stat-label">Total Pagos</span>
                </div>
            </div>

            <div class="stat-item is-corp">
                <div class="stat-icon">
                    <i class="fas fa-building"></i>
                </div>
                <div class="stat-body">
                    <span class="stat-number"><?= number_format($totalCorporate) ?></span>
                    <span class="stat-label">Corporativos</span>
                </div>
            </div>

            <div class="stat-item is-done">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-body">
                    <span class="stat-number"><?= number_format($totalConciliated) ?></span>
                    <span class="stat-label">Conciliados</span>
                </div>
            </div>

            <div class="stat-item is-pending">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-body">
                    <span class="stat-number"><?= number_format($totalPending) ?></span>
                    <span class="stat-label">Pendientes</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         MAIN CARD — clean toolbar strip
         ============================================================ -->
    <div class="ms-card">

        <div class="p-0">

            <!-- ============================================================
                 EYE-CATCHING TOP SCROLLBAR — "Scroller" pill
                 ============================================================ -->
            <div class="top-scrollbar-shell">
                <span class="top-scrollbar-hint">
                    <i class="fas fa-arrows-alt-h"></i>
                    Scroller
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

            <!-- Grid wrapper -->
            <div class="table-responsive table-responsive-scroll" id="grid-scroll-container">

                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'filterModel' => $searchModel,
                    'responsiveWrap'   => false,
                    'resizableColumns' => false,
                    'persistResize'    => false,
                    'bordered' => true,
                    'striped' => true,
                    'condensed' => false,
                    'hover' => true,
                    'panel' => false,

                    'rowOptions' => function ($model, $key, $index, $grid) {
                        $isConciliated =
                            $model->estatus == 'Conciliado' ||
                            $model->estatus == '1' ||
                            $model->estatus == 'Activo';

                        $options = [
                            'data-conciliado' => $isConciliated ? '1' : '0',
                            'class' => $isConciliated ? 'pagos-row-done' : 'pagos-row-pending',
                        ];

                        $options['data-payment-id'] = (string) $model->id;

                        $parentId = (int) ($model->pago_corporativo_id ?? 0);
                        if ($parentId > 0) {
                            $options['data-parent-corporativo-id'] = (string) $parentId;
                        }

                        if (
                            $model->tipo_pago === 'corporativo'
                            && !empty($model->corporativo_id)
                            && empty($model->user_id)
                        ) {
                            $options['data-corporate-master'] = '1';
                        }

                        return $options;
                    },

                    'toolbar' => [
                        '{export}',
                        '{toggleData}',
                    ],
                    'exportConfig' => [
                        GridView::EXCEL => [],
                        GridView::PDF => [],
                    ],
                    'columns' => [
                        [
                            'class' => 'yii\grid\SerialColumn',
                            'contentOptions' => function ($model, $key, $index, $column) use ($dataProvider) {
                                $isCorporate = ($model->tipo_pago === 'corporativo' && $model->corporativo_id);
                                $isAffiliate = ($model->pago_corporativo_id);
                                $isCompanyCovered = ($model->corporativo_id && $model->user_id && $model->tipo_pago !== 'corporativo');

                                $options = ['style' => 'text-align: center;'];

                                if ($isCorporate) {
                                    $options['style'] .= ' font-weight: bold;';
                                    $options['class'] = 'corporate-group-start';
                                } elseif ($isCompanyCovered) {
                                    $options['style'] .= ' padding-left: 15px;';
                                } elseif ($isAffiliate) {
                                    $options['style'] .= ' padding-left: 30px;';
                                    $options['class'] = 'affiliate-in-group';
                                }

                                return $options;
                            },
                        ],

                        [
                            'attribute' => 'nombreUsuario',
                            'label' => 'CONTRATANTE',
                            'format' => 'raw',
                            'value' => function ($model, $key, $index, $column) use ($dataProvider) {
                                if ($model->tipo_pago === 'corporativo' && $model->corporativo_id) {
                                    $corpName = $model->corporativo ? $model->corporativo->nombre : 'Corporativo';
                                    $corpRif  = $model->corporativo && $model->corporativo->rif ? $model->corporativo->rif : 'N/A';

                                    $html  = '<div class="contratante-cell contratante-corporate">';
                                    $html .= '<div class="contratante-name">';
                                    $html .= '<i class="fas fa-building contratante-icon"></i> ';
                                    $html .= '<strong>' . Html::encode($corpName) . '</strong>';
                                    $html .= '</div>';
                                    $html .= '<div class="contratante-id">';
                                    $html .= '<span class="contratante-id-badge contratante-id-corporate">';
                                    $html .= '<i class="fas fa-id-card"></i> ' . Html::encode($corpRif);
                                    $html .= '</span>';
                                    $html .= '</div>';
                                    $html .= '<div class="contratante-subtitle">';
                                    $html .= '<small><i class="fas fa-chart-line"></i> Pago Corporativo</small>';
                                    $html .= '</div>';
                                    $html .= '</div>';
                                    return $html;
                                }

                                if ($model->corporativo_id && $model->user_id && $model->tipo_pago !== 'corporativo') {
                                    $companyName = $model->corporativo ? $model->corporativo->nombre : 'Empresa';
                                    $companyRif  = $model->corporativo && $model->corporativo->rif ? $model->corporativo->rif : 'N/A';

                                    $html  = '<div class="contratante-cell contratante-covered">';
                                    $html .= '<div class="contratante-name">';
                                    $html .= '<i class="fas fa-hand-holding-usd contratante-icon"></i> ';
                                    $html .= '<strong>' . Html::encode($companyName) . '</strong>';
                                    $html .= '</div>';
                                    $html .= '<div class="contratante-id">';
                                    $html .= '<span class="contratante-id-badge contratante-id-covered">';
                                    $html .= '<i class="fas fa-id-card"></i> ' . Html::encode($companyRif);
                                    $html .= '</span>';
                                    $html .= '</div>';
                                    $html .= '<div class="contratante-subtitle">';
                                    $html .= '<small><i class="fas fa-building"></i> Cubierto por empresa</small>';
                                    $html .= '</div>';
                                    $html .= '</div>';
                                    return $html;
                                }

                                $ud = $model->userDatos;
                                if (!$ud) {
                                    return '<span class="text-muted font-italic">N/A</span>';
                                }

                                $hasDifferentContratante = (bool)$ud->tiene_contratante_diferente;

                                if ($hasDifferentContratante && !empty($ud->nombre_contratante)) {
                                    $contratanteName = trim($ud->nombre_contratante . ' ' . ($ud->apellido_contratante ?? ''));
                                    $contratanteTipo = $ud->tipo_cedula_contratante ?? '';
                                    $contratanteCed  = $ud->cedula_contratante ?? '';
                                } else {
                                    $contratanteName = trim(($ud->nombres ?? '') . ' ' . ($ud->apellidos ?? ''));
                                    $contratanteTipo = $ud->tipo_cedula ?? '';
                                    $contratanteCed  = $ud->cedula ?? '';
                                }

                                $contratanteName = $contratanteName !== '' ? $contratanteName : 'N/A';
                                $contratanteCedula = ($contratanteTipo && $contratanteCed) ? $contratanteTipo . '-' . $contratanteCed : 'N/A';

                                $html  = '<div class="contratante-cell contratante-individual">';
                                $html .= '<div class="contratante-name">';
                                $html .= '<i class="fas fa-user contratante-icon"></i> ';
                                $html .= '<strong>' . Html::encode($contratanteName) . '</strong>';
                                $html .= '</div>';
                                $html .= '<div class="contratante-id">';
                                $html .= '<span class="contratante-id-badge contratante-id-individual">';
                                $html .= '<i class="fas fa-id-card"></i> ' . Html::encode($contratanteCedula);
                                $html .= '</span>';
                                $html .= '</div>';
                                $html .= '<div class="contratante-subtitle">';
                                if ($hasDifferentContratante) {
                                    $html .= '<small><i class="fas fa-user-tie"></i> Contratante del afiliado</small>';
                                } else {
                                    $html .= '<small><i class="fas fa-user-check"></i> Pago Personal</small>';
                                }
                                $html .= '</div>';
                                $html .= '</div>';
                                return $html;
                            },
                            'contentOptions' => function ($model) {
                                $baseStyle = 'vertical-align: middle; text-align: center;';
                                if ($model->tipo_pago === 'corporativo' && $model->corporativo_id) {
                                    return [
                                        'class' => 'corporate-group-header-cell',
                                        'style' => $baseStyle . ' border-top: 2px solid #6610f2 !important;',
                                    ];
                                }
                                if ($model->corporativo_id && $model->user_id && $model->tipo_pago !== 'corporativo') {
                                    return [
                                        'class' => 'company-covered-payer-cell',
                                        'style' => $baseStyle . ' border-left: 2px solid #20c997 !important;',
                                    ];
                                }
                                if ($model->pago_corporativo_id) {
                                    return [
                                        'class' => 'affiliate-in-group-cell',
                                        'style' => $baseStyle,
                                    ];
                                }
                                return [
                                    'class' => 'individual-single-cell',
                                    'style' => $baseStyle,
                                ];
                            },
                            'headerOptions' => ['style' => 'text-align: center;'],
                        ],

                        [
                            'attribute' => 'cedulaUsuario',
                            'label' => 'AFILIADO',
                            'format' => 'raw',
                            'value' => function ($model, $key, $index, $column) use ($dataProvider) {
                                $models = $dataProvider->getModels();
                                $isFirstInGroup = true;

                                if ($index > 0 && $model->pago_corporativo_id) {
                                    $prevModel = $models[$index - 1];
                                    $isFirstInGroup = ($prevModel->id !== $model->pago_corporativo_id &&
                                        !($prevModel->pago_corporativo_id && $prevModel->pago_corporativo_id == $model->pago_corporativo_id));
                                }

                                if ($model->tipo_pago === 'corporativo' && $model->corporativo_id && !$model->user_id) {
                                    $affiliateCount = count($model->pagosAfiliados);

                                    if ($affiliateCount > 0) {
                                        $label = $affiliateCount === 1 ? 'empleado cubierto' : 'empleados cubiertos';
                                        $html  = '<button type="button"';
                                        $html .= ' class="afiliado-cell afiliado-master js-open-corp-drawer"';
                                        $html .= ' data-corporativo-payment-id="' . (int)$model->id . '"';
                                        $html .= ' data-corporativo-name="' . Html::encode($model->corporativo ? $model->corporativo->nombre : 'Corporativo') . '"';
                                        $html .= ' aria-haspopup="dialog"';
                                        $html .= ' aria-expanded="false"';
                                        $html .= ' aria-controls="corporateAffiliatesDrawer"';
                                        $html .= ' title="Ver los ' . (int)$affiliateCount . ' empleado(s) cubierto(s) por este pago">';
                                        $html .= '<div class="afiliado-master-count">';
                                        $html .= '<i class="fas fa-user-friends afiliado-icon afiliado-icon-master"></i> ';
                                        $html .= '<strong>' . number_format($affiliateCount) . '</strong> ';
                                        $html .= '<span>' . $label . '</span>';
                                        $html .= '</div>';
                                        $html .= '<div class="afiliado-master-hint">';
                                        $html .= '<i class="fas fa-chevron-down"></i> ver detalle';
                                        $html .= '</div>';
                                        $html .= '</button>';
                                        return $html;
                                    }

                                    return '<div class="afiliado-cell afiliado-empty">'
                                        . '<i class="fas fa-exclamation-circle"></i> '
                                        . 'Sin empleados vinculados'
                                        . '</div>';
                                }

                                $ud = $model->userDatos;
                                if (!$ud) {
                                    return '<span class="text-muted font-italic">N/A</span>';
                                }

                                $afiliadoName = trim(($ud->nombres ?? '') . ' ' . ($ud->apellidos ?? ''));
                                $afiliadoName = $afiliadoName !== '' ? $afiliadoName : 'N/A';

                                $afiliadoTipo = $ud->tipo_cedula ?? '';
                                $afiliadoCed  = $ud->cedula ?? '';
                                $afiliadoCedula = ($afiliadoTipo && $afiliadoCed) ? $afiliadoTipo . '-' . $afiliadoCed : 'N/A';

                                if ($model->corporativo_id && $model->user_id && $model->tipo_pago !== 'corporativo') {
                                    $idClass = 'afiliado-id-covered';
                                    $iconCls = 'afiliado-icon-covered';
                                } elseif ($model->pago_corporativo_id) {
                                    $idClass = 'afiliado-id-affiliate';
                                    $iconCls = 'afiliado-icon-affiliate';
                                } else {
                                    $idClass = 'afiliado-id-individual';
                                    $iconCls = 'afiliado-icon-individual';
                                }

                                $html  = '<div class="afiliado-cell afiliado-beneficiary">';

                                if ($isFirstInGroup && $model->pago_corporativo_id) {
                                    $parentPayment = $model->pagoCorporativo;
                                    $corpName = $parentPayment && $parentPayment->corporativo
                                        ? $parentPayment->corporativo->nombre
                                        : 'Corporativo';
                                    $html .= '<div class="afiliado-group-connector">';
                                    $html .= '<i class="fas fa-arrow-down"></i> ';
                                    $html .= '<small>Afiliados de: ' . Html::encode($corpName) . '</small>';
                                    $html .= '</div>';
                                }

                                $html .= '<div class="afiliado-name">';
                                $html .= '<i class="fas fa-user ' . $iconCls . '"></i> ';
                                $html .= '<strong>' . Html::encode($afiliadoName) . '</strong>';
                                $html .= '</div>';
                                $html .= '<div class="afiliado-id">';
                                $html .= '<span class="afiliado-id-badge ' . $idClass . '">';
                                $html .= '<i class="fas fa-id-card"></i> ' . Html::encode($afiliadoCedula);
                                $html .= '</span>';
                                $html .= '</div>';
                                $html .= '</div>';
                                return $html;
                            },
                            'contentOptions' => ['style' => 'text-align: center; vertical-align: middle;'],
                            'headerOptions' => ['style' => 'text-align: center;'],
                        ],

                        [
                            'label' => 'CLÍNICA',
                            'attribute' => 'clinica_nombre',
                            'value' => function ($model) {
                                if ($model->userDatos) {
                                    if ($model->userDatos->clinica) {
                                        return '<span class="badge badge-info" style="font-size: 0.9em; padding: 6px 12px;">
                            <i class="fas fa-hospital"></i> ' . Html::encode($model->userDatos->clinica->nombre) . '
                        </span>';
                                    }

                                    if ($model->userDatos->contratos) {
                                        foreach ($model->userDatos->contratos as $contrato) {
                                            if ($contrato->clinica) {
                                                return '<span class="badge badge-info" style="font-size: 0.9em; padding: 6px 12px;">
                                    <i class="fas fa-hospital"></i> ' . Html::encode($contrato->clinica->nombre) . '
                                </span>';
                                            }
                                        }
                                    }
                                }

                                if (($model->tipo_pago === 'corporativo' || ($model->corporativo_id && $model->user_id)) && $model->corporativo) {
                                    $clinicas = $model->corporativo->clinicas;
                                    if (!empty($clinicas)) {
                                        if (count($clinicas) === 1) {
                                            return '<span class="badge badge-info" style="font-size: 0.9em; padding: 6px 12px;">
                                <i class="fas fa-building"></i> ' . Html::encode($clinicas[0]->nombre) . '
                            </span>';
                                        }
                                        $clinicNames = [];
                                        foreach ($clinicas as $clinica) {
                                            $clinicNames[] = $clinica->nombre;
                                        }
                                        return '<span class="badge badge-info" style="font-size: 0.9em; padding: 6px 12px;" title="' . Html::encode(implode(', ', $clinicNames)) . '">
                            <i class="fas fa-building"></i> ' . Html::encode($clinicas[0]->nombre) . ' +' . (count($clinicas) - 1) . '
                        </span>';
                                    }
                                }

                                return '<span class="text-muted"><i class="fas fa-minus-circle"></i> No asignada</span>';
                            },
                            'format' => 'raw',
                            'contentOptions' => ['style' => 'text-align: center; vertical-align: middle;'],
                            'headerOptions' => ['style' => 'text-align: center;'],
                            'filter' => \yii\helpers\ArrayHelper::map(
                                \app\models\RmClinica::find()->orderBy('nombre')->all(),
                                'nombre',
                                'nombre'
                            ),
                            'filterType' => GridView::FILTER_SELECT2,
                            'filterWidgetOptions' => [
                                'options' => ['placeholder' => 'Filtrar clínica...'],
                                'pluginOptions' => ['allowClear' => true],
                            ],
                        ],

                        [
                            'label' => 'TIPO DE PAGO',
                            'attribute' => 'tipo_filter',
                            'value' => function ($model) {
                                $paymentMethod = $model->metodo_pago ?? 'No especificado';
                                $methodIcon = '';

                                switch (strtolower($paymentMethod)) {
                                    case 'efectivo':
                                        $methodIcon = '<i class="fas fa-money-bill-wave"></i> ';
                                        break;
                                    case 'pago móvil':
                                    case 'pago movil':
                                        $methodIcon = '<i class="fas fa-mobile-alt"></i> ';
                                        break;
                                    case 'paypal':
                                        $methodIcon = '<i class="fab fa-paypal"></i> ';
                                        break;
                                    case 'punto de venta':
                                        $methodIcon = '<i class="fas fa-credit-card"></i> ';
                                        break;
                                    case 'transferencia':
                                        $methodIcon = '<i class="fas fa-exchange-alt"></i> ';
                                        break;
                                    case 'zelle':
                                        $methodIcon = '<i class="fas fa-university"></i> ';
                                        break;
                                    default:
                                        $methodIcon = '<i class="fas fa-receipt"></i> ';
                                }

                                if ($model->tipo_pago === 'corporativo' && $model->corporativo_id && !$model->user_id) {
                                    return '<div class="corporate-type-badge" title="Pago realizado directamente por la corporación para cubrir múltiples empleados">
                                        <i class="fas fa-building"></i>
                                        <div>PAGO CORPORATIVO</div>
                                        <small>Maestro</small>
                                        <div class="payment-method-badge">
                                            ' . $methodIcon . Html::encode($paymentMethod) . '
                                        </div>
                                    </div>';
                                }

                                if ($model->corporativo_id && $model->user_id && $model->tipo_pago !== 'corporativo') {
                                    $companyName = $model->corporativo ? $model->corporativo->nombre : '';
                                    return '<div class="company-covered-badge" title="Pago cubierto por la empresa en nombre del empleado">
                                        <i class="fas fa-hand-holding-usd"></i>
                                        <div>CUBIERTO POR EMPRESA</div>
                                        <small>' . Html::encode($companyName) . '</small>
                                        <div class="payment-method-badge">
                                            ' . $methodIcon . Html::encode($paymentMethod) . '
                                        </div>
                                    </div>';
                                }

                                if ($model->pago_corporativo_id) {
                                    return '<div class="affiliate-type-badge" title="Pago vinculado a un pago corporativo maestro">
                                        <i class="fas fa-user-friends"></i>
                                        <div>AFILIADO</div>
                                        <small>Vinculado a Corporativo</small>
                                        <div class="payment-method-badge">
                                            ' . $methodIcon . Html::encode($paymentMethod) . '
                                        </div>
                                    </div>';
                                }

                                return '<div class="individual-type-badge" title="Pago realizado directamente por el usuario">
                                    <i class="fas fa-user"></i>
                                    <div>PAGO PERSONAL</div>
                                    <small>Directo</small>
                                    <div class="payment-method-badge">
                                        ' . $methodIcon . Html::encode($paymentMethod) . '
                                    </div>
                                </div>';
                            },
                            'format' => 'raw',
                            'contentOptions' => function ($model) {
                                if ($model->tipo_pago === 'corporativo' && $model->corporativo_id && !$model->user_id) {
                                    return ['style' => 'text-align: center; vertical-align: middle;', 'class' => 'corporate-tipo-cell'];
                                }
                                if ($model->corporativo_id && $model->user_id && $model->tipo_pago !== 'corporativo') {
                                    return ['style' => 'text-align: center; vertical-align: middle;', 'class' => 'company-covered-tipo-cell'];
                                }
                                if ($model->pago_corporativo_id) {
                                    return ['style' => 'text-align: center; vertical-align: middle;', 'class' => 'affiliate-tipo-cell'];
                                }
                                return ['style' => 'text-align: center; vertical-align: middle;', 'class' => 'individual-tipo-cell'];
                            },
                            'headerOptions' => ['style' => 'text-align: center;'],
                            'filter' => [
                                'corporativo' => '🏛️ PAGO CORPORATIVO (Maestro)',
                                'cubierto'    => '🏢 CUBIERTO POR EMPRESA',
                                'afiliado'    => '👥 AFILIADO',
                                'individual'  => '📝 PAGO PERSONAL',
                            ],
                            'filterType' => GridView::FILTER_SELECT2,
                            'filterWidgetOptions' => [
                                'options' => ['placeholder' => 'Filtrar tipo de pago...'],
                                'pluginOptions' => ['allowClear' => true],
                            ],
                        ],

                        [
                            'attribute' => 'numero_referencia_pago',
                            'header' => 'REFERENCIA /<br>CONEXIÓN',
                            'value' => function ($model) {
                                $ref = $model->numero_referencia_pago ?? 'N/A';

                                if ($model->pago_corporativo_id && $model->pagoCorporativo) {
                                    $parentRef = $model->pagoCorporativo->numero_referencia_pago ?? 'N/A';
                                    return '<div class="payment-connection">
                                        <div><small>' . Html::encode($ref) . '</small></div>
                                        <div class="connection-line">
                                            <i class="fas fa-arrow-up text-success"></i>
                                            <small class="text-muted">Vinculado a: ' . Html::encode($parentRef) . '</small>
                                        </div>
                                    </div>';
                                }

                                if ($model->tipo_pago === 'corporativo' && $model->corporativo_id && !$model->user_id) {
                                    $affiliateCount = count($model->pagosAfiliados);
                                    return '<div class="parent-payment-ref">
                                        <div><strong>' . Html::encode($ref) . '</strong></div>
                                        <div>
                                            <small class="text-success">
                                                <i class="fas fa-sitemap"></i> ' . $affiliateCount . ' empleado(s) vinculado(s)
                                            </small>
                                        </div>
                                    </div>';
                                }

                                return '<span class="text-muted">' . Html::encode($ref) . '</span>';
                            },
                            'format' => 'raw',
                            'contentOptions' => ['style' => 'text-align: center; vertical-align: middle;'],
                        ],

                        [
                            'label' => 'SOLVENTE',
                            'attribute' => 'estatus_solvente',
                            'value' => function ($model) {
                                $isSolvente = $model->userDatos ? $model->userDatos->estatus_solvente : 'No';
                                if (in_array(strtolower($isSolvente), ['si', 'sí', '1', 'true'])) {
                                    return '<span class="badge badge-success" style="padding: 6px 12px;"><i class="fas fa-check-circle"></i> SI</span>';
                                }
                                return '<span class="badge badge-danger" style="padding: 6px 12px;"><i class="fas fa-times-circle"></i> NO</span>';
                            },
                            'format' => 'raw',
                            'contentOptions' => ['style' => 'text-align: center; vertical-align: middle;'],
                            'headerOptions' => ['style' => 'text-align: center;'],
                            'filter' => ['SI' => 'SI', 'NO' => 'NO'],
                        ],

                        [
                            'attribute' => 'fecha_pago',
                            'format' => 'date',
                            'hAlign' => GridView::ALIGN_CENTER,
                            'contentOptions' => ['style' => 'white-space: nowrap;'],
                            'filterInputOptions' => [
                                'placeholder' => 'Ej: 10, 2024, 15/09',
                                'class' => 'form-control',
                            ],
                        ],

                        [
                            'attribute' => 'monto_pagado',
                            'value' => function ($model) {
                                return '<strong>$ ' . number_format($model->monto_pagado, 2) . '</strong> <span class="text-muted">USD</span>';
                            },
                            'header' => 'MONTO<br>PAGADO USD',
                            'format' => 'raw',
                            'hAlign' => GridView::ALIGN_RIGHT,
                            'headerOptions' => ['style' => 'width: 80px; text-align: right;'],
                            'contentOptions' => ['style' => 'white-space: nowrap;'],
                        ],

                        [
                            'attribute' => 'monto_usd',
                            'value' => function ($model) {
                                return '<strong>Bs ' . number_format($model->monto_usd, 2) . '</strong>';
                            },
                            'header' => 'MONTO<br>PAGADO BS',
                            'format' => 'raw',
                            'hAlign' => GridView::ALIGN_RIGHT,
                            'headerOptions' => ['style' => 'width: 80px; text-align: right;'],
                            'contentOptions' => ['style' => 'white-space: nowrap; font-weight: bold;'],
                        ],

                        [
                            'attribute' => 'estatus',
                            'format' => 'raw',
                            'value' => function ($model) {
                                $isActive = ($model->estatus == 'Conciliado' || $model->estatus == '1' || $model->estatus == 'Activo');

                                return SwitchInput::widget([
                                    'name' => 'estatus_' . $model->id,
                                    'value' => $isActive,
                                    'pluginOptions' => [
                                        'size' => 'large',
                                        'onText' => 'Conciliado',
                                        'offText' => 'Por Conciliar',
                                        'onColor' => 'success',
                                        'offColor' => 'danger',
                                    ],
                                    'pluginEvents' => [
                                        'switchChange.bootstrapSwitch' => "function(event, state) {
        var \$el = \$(event.target);
        var currentRow = \$el.closest('tr');
        var solventeCell = currentRow.find('td').eq(6);

        var isCorporateMaster = currentRow.attr('data-corporate-master') === '1';

        \$el.bootstrapSwitch('disabled', true);

        \$.ajax({
            url: '" . Url::to(['/pagos/updatestatus']) . "',
            type: 'POST',
            dataType: 'json',
            data: {
                id: " . $model->id . ",
                status: state ? 1 : 0,
                _csrf: '" . Yii::$app->request->getCsrfToken() . "'
            },
            success: function(response) {
                if (!response || !response.success) {
                    \$el.bootstrapSwitch('state', !state, true);
                    \$el.bootstrapSwitch('disabled', false);
                    alert('Error: ' + (response && response.error ? response.error : 'desconocido'));
                    return;
                }

                currentRow
                    .attr('data-conciliado', state ? '1' : '0')
                    .removeClass('pagos-row-pending pagos-row-done')
                    .addClass(state ? 'pagos-row-done' : 'pagos-row-pending');

                var newSolvente = state
                    ? '<span class=\"badge badge-success\"><i class=\"fas fa-check-circle\"></i> SI</span>'
                    : '<span class=\"badge badge-danger\"><i class=\"fas fa-times-circle\"></i> NO</span>';
                solventeCell.html(newSolvente);

                if (isCorporateMaster && state && response.cascaded_affiliates > 0) {
                    setTimeout(function () { window.location.reload(); }, 400);
                    return;
                }

                \$el.bootstrapSwitch('disabled', false);
            },
            error: function(xhr) {
                \$el.bootstrapSwitch('state', !state, true);
                \$el.bootstrapSwitch('disabled', false);
                alert('Error del servidor: ' + xhr.responseText);
            }
        });
    }"
                                    ],
                                ]);
                            },
                            'label' => 'CONCILIACION',
                            'contentOptions' => ['style' => 'text-align: center; vertical-align: middle; width: 140px;'],
                            'headerOptions' => ['style' => 'text-align: center;'],
                            'filter' => $estatusList,
                            'filterType' => GridView::FILTER_SELECT2,
                            'filterWidgetOptions' => [
                                'options' => ['placeholder' => 'Filtrar estatus...'],
                                'pluginOptions' => ['allowClear' => true],
                            ],
                        ],

                        [
                            'class' => ActionColumn::class,
                            'header' => 'ACCIONES',
                            'headerOptions' => [
                                'style' => 'width: 100px; text-align: center;',
                                'class' => 'kv-action-column',
                            ],
                            'contentOptions' => [
                                'style' => 'text-align: center; vertical-align: middle;',
                                'class' => 'kv-action-column',
                            ],
                            'buttons' => [
                                'view' => function ($url, $model, $key) {
                                    return Html::a('<i class="fas fa-eye"></i>', $url, [
                                        'title' => 'Ver Pago',
                                        'data-pjax' => '0',
                                        'class' => 'action-btn action-btn-view',
                                        'style' => 'margin: 0 4px;',
                                    ]);
                                },
                                'update' => function ($url, $model, $key) {
                                    return Html::a('<i class="fas fa-edit"></i>', $url, [
                                        'title' => 'Editar Pago',
                                        'data-pjax' => '0',
                                        'class' => 'action-btn action-btn-update',
                                        'style' => 'margin: 0 4px;',
                                    ]);
                                },
                                'delete' => function ($url, $model, $key) {
                                    return Html::a('<i class="fas fa-trash-alt"></i>', $url, [
                                        'title' => 'Eliminar Pago',
                                        'data-confirm' => '¿Está seguro de que desea eliminar este pago?',
                                        'data-method' => 'post',
                                        'data-pjax' => '0',
                                        'class' => 'action-btn action-btn-delete',
                                        'style' => 'margin: 0 4px;',
                                    ]);
                                },
                            ],
                            'urlCreator' => function ($action, Pagos $model, $key, $index, $column) {
                                return Url::toRoute([$action, 'id' => $model->id]);
                            },
                        ],
                    ],
                ]); ?>

            </div> <!-- /#grid-scroll-container -->

        </div>

        <!-- ============================================================
             LEGEND — Fancy card-based design with tooltips
             ============================================================ -->
        <div class="card-footer bg-white border-top">
            <div class="legend-shell">
                <div class="legend-shell-header">
                    <i class="fas fa-lightbulb"></i>
                    <h4>Guía de referencia de pagos</h4>
                </div>

                <!-- SECTION 1: Payment Types -->
                <div class="legend-section">
                    <div class="legend-section-title">
                        <span class="legend-section-dot"></span>
                        Tipos de pago
                    </div>
                    <div class="legend-cards">

                        <div class="legend-card"
                            tabindex="0"
                            data-toggle="tooltip"
                            data-placement="top"
                            title="Pago maestro realizado directamente por la corporación. Cubre a todos los empleados vinculados. Al conciliarse, los pagos individuales de los empleados se concilian automáticamente.">
                            <span class="legend-card-swatch is-corporate">
                                <i class="fas fa-building"></i>
                            </span>
                            <div class="legend-card-text">
                                <span class="legend-card-title">Pago Corporativo</span>
                                <span class="legend-card-subtitle">Maestro · multi-empleado</span>
                            </div>
                        </div>

                        <div class="legend-card"
                            tabindex="0"
                            data-toggle="tooltip"
                            data-placement="top"
                            title="La empresa pagó por un empleado específico. El pago no cubre a otros empleados; está vinculado directamente al usuario.">
                            <span class="legend-card-swatch is-covered">
                                <i class="fas fa-hand-holding-usd"></i>
                            </span>
                            <div class="legend-card-text">
                                <span class="legend-card-title">Cubierto por Empresa</span>
                                <span class="legend-card-subtitle">Pago individual de la empresa</span>
                            </div>
                        </div>

                        <div class="legend-card"
                            tabindex="0"
                            data-toggle="tooltip"
                            data-placement="top"
                            title="Pago de empleado vinculado a un pago corporativo maestro. Se concilia automáticamente cuando el maestro se marca como Conciliado.">
                            <span class="legend-card-swatch is-affiliate">
                                <i class="fas fa-user-friends"></i>
                            </span>
                            <div class="legend-card-text">
                                <span class="legend-card-title">Afiliado</span>
                                <span class="legend-card-subtitle">Vinculado a corporativo</span>
                            </div>
                        </div>

                        <div class="legend-card"
                            tabindex="0"
                            data-toggle="tooltip"
                            data-placement="top"
                            title="Pago realizado directamente por el usuario, sin intervención de una empresa. El afiliado es a la vez contratante y beneficiario.">
                            <span class="legend-card-swatch is-individual">
                                <i class="fas fa-user"></i>
                            </span>
                            <div class="legend-card-text">
                                <span class="legend-card-title">Pago Personal</span>
                                <span class="legend-card-subtitle">Directo del afiliado</span>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- SECTION 2: Conciliation States -->
                <div class="legend-section">
                    <div class="legend-section-title">
                        <span class="legend-section-dot" style="background: #ffaa44; box-shadow: 0 0 0 3px rgba(255,170,68,0.18);"></span>
                        Estado de conciliación
                    </div>
                    <div class="legend-cards">

                        <div class="legend-card"
                            tabindex="0"
                            data-toggle="tooltip"
                            data-placement="top"
                            title="El pago aún no ha sido verificado ni conciliado. Requiere atención del oficial de conciliación. Fila con fondo ámbar y borde izquierdo ámbar.">
                            <span class="legend-card-swatch is-pending">
                                <i class="fas fa-clock"></i>
                            </span>
                            <div class="legend-card-text">
                                <span class="legend-card-title">Por Conciliar</span>
                                <span class="legend-card-subtitle">Requiere verificación</span>
                            </div>
                        </div>

                        <div class="legend-card"
                            tabindex="0"
                            data-toggle="tooltip"
                            data-placement="top"
                            title="El pago ha sido verificado y conciliado correctamente. Fila con fondo verde y borde izquierdo verde. El estado de solvencia del afiliado se actualiza automáticamente.">
                            <span class="legend-card-swatch is-done">
                                <i class="fas fa-check-circle"></i>
                            </span>
                            <div class="legend-card-text">
                                <span class="legend-card-title">Conciliado</span>
                                <span class="legend-card-subtitle">Pago verificado y liquidado</span>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- ============================================================
         OFF-CANVAS DRAWER — Corporate affiliates list
         ============================================================ -->
    <div class="pagos-drawer-backdrop" id="corporateAffiliatesBackdrop" aria-hidden="true"></div>

    <aside class="pagos-drawer"
        id="corporateAffiliatesDrawer"
        role="dialog"
        aria-modal="true"
        aria-labelledby="corporateAffiliatesDrawerTitle"
        aria-hidden="true">
        <div class="pagos-drawer-header">
            <div class="pagos-drawer-header-row">
                <div class="pagos-drawer-header-info">
                    <h2 class="pagos-drawer-title" id="corporateAffiliatesDrawerTitle">
                        <i class="fas fa-users"></i>
                        <span id="drawerCorpName">Empleados cubiertos</span>
                    </h2>
                    <p class="pagos-drawer-subtitle">
                        <i class="fas fa-receipt"></i>
                        <span id="drawerPaymentRef">Pago corporativo</span>
                    </p>
                </div>
                <div class="pagos-drawer-count-badge" aria-live="polite">
                    <span class="count-number" id="drawerCountNumber">0</span>
                    <span class="count-label" id="drawerCountLabel">empleados</span>
                </div>
            </div>
            <button type="button"
                class="pagos-drawer-close js-close-corp-drawer"
                aria-label="Cerrar panel">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="pagos-drawer-body" id="corporateAffiliatesDrawerBody">
            <div class="drawer-loading">
                <div class="spinner-border text-primary" role="status"></div>
                <span>Cargando empleados…</span>
            </div>
        </div>

        <div class="pagos-drawer-footer">
            <div class="drawer-footer-ref" id="drawerFooterRef" hidden>
                <i class="fas fa-hashtag"></i>
                <span class="ref-label">Ref. del pago:</span>
                <span class="ref-value" id="drawerFooterRefValue">—</span>
            </div>
            <div class="total-line" id="drawerTotalLine">
                <div class="drawer-total-card is-empty">
                    <div class="drawer-total-icon">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <div class="drawer-total-body">
                        <div class="drawer-total-label">Total del pago</div>
                        <div class="drawer-total-amount">
                            <span class="drawer-total-number">$0.00</span>
                            <span class="drawer-total-currency">USD</span>
                        </div>
                        <div class="drawer-total-amount-bs">
                            <span class="drawer-total-number-bs">Bs 0,00</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="drawer-actions">
                <button type="button" class="drawer-btn drawer-btn-secondary js-close-corp-drawer">
                    <i class="fas fa-times"></i> Cerrar
                </button>
            </div>
        </div>
    </aside>
</div>

<?php
$js = <<<'JS'
// ============================================================
// PAGOS INDEX — dual scrollbar + drawer + legend tooltips
// ============================================================
$(document).ready(function () {

    /* ============================================================
       1) EYE-CATCHING DUAL SCROLLBAR (top + native bottom)
       ============================================================ */
    (function initDualScrollbar() {
        var $gridWrapper = $('#grid-scroll-container');
        var $shell       = $('.top-scrollbar-shell');
        var $top         = $('.top-native-scrollbar');
        var $dummy       = $('.top-native-dummy');
        var $arrowLeft   = $('.top-scrollbar-arrow-left');
        var $arrowRight  = $('.top-scrollbar-arrow-right');

        var $activeScroller = $();
        var syncingFrom     = null;

        if (!$gridWrapper.length || !$shell.length || !$top.length) {
            return;
        }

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

        $top.off('scroll.dual').on('scroll.dual', function () {
            syncBars('top');
        });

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

        $arrowLeft.off('click.dual').on('click.dual', function (e) {
            e.preventDefault();
            scrollByStep(-1);
        });

        $arrowRight.off('click.dual').on('click.dual', function (e) {
            e.preventDefault();
            scrollByStep(1);
        });

        function bindGridScroll() {
            $gridWrapper.find('*').off('scroll.dual-grid');
            $gridWrapper.off('scroll.dual-grid');

            $activeScroller = getActiveGridScroller();
            $activeScroller.off('scroll.dual-grid').on('scroll.dual-grid', function () {
                syncBars('grid');
            });
        }

        bindGridScroll();
        refreshTopBar();
        setTimeout(refreshTopBar, 120);
        setTimeout(refreshTopBar, 320);

        $(window).off('resize.dual').on('resize.dual', refreshTopBar);

        $(document).on('pjax:complete yiiGridViewUpdated ajaxComplete', function () {
            setTimeout(function () {
                bindGridScroll();
                refreshTopBar();
            }, 150);
        });
    })();

    /* ============================================================
       2) CORPORATE AFFILIATES DRAWER (off-canvas)
       ============================================================ */
    (function initCorporateDrawer() {
        var $backdrop      = $('#corporateAffiliatesBackdrop');
        var $drawer        = $('#corporateAffiliatesDrawer');
        var $body          = $('#corporateAffiliatesDrawerBody');
        var $corpName      = $('#drawerCorpName');
        var $ref           = $('#drawerPaymentRef');
        var $totalLine     = $('#drawerTotalLine');
        var $closers       = $('.js-close-corp-drawer');
        var $countNumber   = $('#drawerCountNumber');
        var $countLabel    = $('#drawerCountLabel');
        var $footerRef     = $('#drawerFooterRef');
        var $footerRefValue= $('#drawerFooterRefValue');

        if (!$drawer.length) return;

        var lastFocused = null;

        function fmtMoney(v) {
            var n = parseFloat(v || 0);
            if (isNaN(n)) n = 0;
            return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function esc(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function setHeaderCount(count) {
            var n = parseInt(count, 10) || 0;
            $countNumber.text(n);
            $countLabel.text(n === 1 ? 'empleado' : 'empleados');
        }

        function setFooterRef(ref) {
            var value = (ref == null ? '' : String(ref)).trim();
            if (value) {
                $footerRefValue.text(value);
                $footerRef.prop('hidden', false).removeAttr('hidden');
            } else {
                $footerRefValue.text('—');
                $footerRef.prop('hidden', true).attr('hidden', 'hidden');
            }
        }

        function renderLoading() {
            setHeaderCount(0);
            setFooterRef('');
            $body.html(
                '<div class="drawer-loading">' +
                    '<div class="spinner-border text-primary" role="status"></div>' +
                    '<span>Cargando empleados…</span>' +
                '</div>'
            );
        }

        function renderEmpty(message) {
            setHeaderCount(0);
            $body.html(
                '<div class="drawer-empty">' +
                    '<i class="fas fa-user-slash"></i>' +
                    '<p>' + esc(message || 'No hay empleados vinculados a este pago.') + '</p>' +
                '</div>'
            );
            $totalLine.html(
                '<div class="drawer-total-card is-empty">' +
                    '<div class="drawer-total-icon">' +
                        '<i class="fas fa-calculator"></i>' +
                    '</div>' +
                    '<div class="drawer-total-body">' +
                        '<div class="drawer-total-label">Total del pago</div>' +
                        '<div class="drawer-total-amount">' +
                            '<span class="drawer-total-number">$0.00</span>' +
                            '<span class="drawer-total-currency">USD</span>' +
                        '</div>' +
                        '<div class="drawer-total-amount-bs">' +
                            '<span class="drawer-total-number-bs">Bs 0,00</span>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );
        }

        function renderError(message) {
            setHeaderCount(0);
            $body.html(
                '<div class="drawer-empty">' +
                    '<i class="fas fa-triangle-exclamation" style="color:#d13438;"></i>' +
                    '<p>' + esc(message || 'No se pudieron cargar los empleados.') + '</p>' +
                '</div>'
            );
        }

        function renderAffiliates(payload) {
            var affiliates  = (payload && payload.affiliates) || [];
            var totalUsd    = (payload && payload.total)    || 0;
            var totalBs     = (payload && payload.total_bs) || 0;
            var masterRef   = (payload && payload.numero_referencia_pago) || '';

            setHeaderCount(affiliates.length);

            if (!affiliates.length) {
                renderEmpty('Este pago corporativo aún no tiene empleados vinculados.');
                return;
            }

            setFooterRef(masterRef);

            var html = '';
            affiliates.forEach(function (a, idx) {
                var fullName = ((a.nombres || '') + ' ' + (a.apellidos || '')).trim() || 'N/A';
                var cedula   = a.cedula_formatted || 'N/A';
                var monto    = fmtMoney(a.monto_usd || 0);
                var seq      = idx + 1;

                html += '<div class="drawer-affiliate">';
                html +=   '<div class="drawer-affiliate-index" aria-hidden="true">' + seq + '</div>';
                html +=   '<div class="drawer-affiliate-body">';
                html +=     '<p class="drawer-affiliate-name">' + esc(fullName) + '</p>';
                html +=     '<div class="drawer-affiliate-meta">';
                html +=       '<code>' + esc(cedula) + '</code>';
                if (a.payment_status) {
                    html +=   '<span class="badge ' + (a.payment_status === 'Conciliado' ? 'badge-success' : 'badge-warning') + '">' + esc(a.payment_status) + '</span>';
                }
                html +=     '</div>';
                html +=   '</div>';
                html +=   '<div class="drawer-affiliate-amount">';
                html +=     '$' + monto;
                html +=     '<small>USD</small>';
                html +=   '</div>';
                html += '</div>';
            });

            $body.html(html);

            $totalLine.html(
                '<div class="drawer-total-card">' +
                    '<div class="drawer-total-icon">' +
                        '<i class="fas fa-calculator"></i>' +
                    '</div>' +
                    '<div class="drawer-total-body">' +
                        '<div class="drawer-total-label">Total del pago</div>' +
                        '<div class="drawer-total-amount">' +
                            '<span class="drawer-total-number">$' + fmtMoney(totalUsd) + '</span>' +
                            '<span class="drawer-total-currency">USD</span>' +
                        '</div>' +
                        '<div class="drawer-total-amount-bs">' +
                            '<span class="drawer-total-number-bs">Bs ' + fmtMoney(totalBs) + '</span>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );
        }

        function openDrawer($trigger) {
            var paymentId = $trigger.data('corporativo-payment-id');
            var corpName  = $trigger.data('corporativo-name') || 'Empleados cubiertos';

            if (!paymentId) return;

            lastFocused = $trigger.get(0);

            $corpName.text(corpName);
            $ref.text('Pago #' + paymentId);
            renderLoading();

            $backdrop.addClass('is-open').attr('aria-hidden', 'false');
            $drawer.addClass('is-open').attr('aria-hidden', 'false');
            $trigger.attr('aria-expanded', 'true');
            $('body').css('overflow', 'hidden');

            setTimeout(function () {
                $drawer.find('.pagos-drawer-close').trigger('focus');
            }, 320);

            $.ajax({
                url: window.pagosDrawerConfig.affiliatesUrl,
                type: 'GET',
                dataType: 'json',
                data: { payment_id: paymentId },
                success: function (response) {
                    if (response && response.success) {
                        renderAffiliates(response);
                    } else {
                        renderError(response && response.error ? response.error : 'No se pudieron cargar los empleados.');
                    }
                },
                error: function () {
                    renderError('Error de red al cargar los empleados.');
                }
            });
        }

        function closeDrawer() {
            $backdrop.removeClass('is-open').attr('aria-hidden', 'true');
            $drawer.removeClass('is-open').attr('aria-hidden', 'true');
            $('.js-open-corp-drawer').attr('aria-expanded', 'false');
            $('body').css('overflow', '');

            if (lastFocused && typeof lastFocused.focus === 'function') {
                lastFocused.focus();
            }
            lastFocused = null;
        }

        $(document).off('click.corpDrawerOpen', '.js-open-corp-drawer');
        $(document).on('click.corpDrawerOpen', '.js-open-corp-drawer', function (e) {
            e.preventDefault();
            openDrawer($(this));
        });

        $closers.off('click.corpDrawer').on('click.corpDrawer', function (e) {
            e.preventDefault();
            closeDrawer();
        });

        $backdrop.off('click.corpDrawer').on('click.corpDrawer', function () {
            closeDrawer();
        });

        $(document).off('keydown.corpDrawer').on('keydown.corpDrawer', function (e) {
            if (e.key === 'Escape' && $drawer.hasClass('is-open')) {
                closeDrawer();
            }
        });

        $drawer.off('keydown.corpDrawerTrap').on('keydown.corpDrawerTrap', function (e) {
            if (e.key !== 'Tab') return;

            var $focusables = $drawer.find(
                'a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])'
            ).filter(':visible');

            if (!$focusables.length) return;

            var first = $focusables[0];
            var last  = $focusables[$focusables.length - 1];

            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        });
    })();

    /* ============================================================
       3) LEGEND TOOLTIPS — Bootstrap 4 native
       ============================================================ */
    (function initLegendTooltips() {
        var $cards = $('.pagos-index .legend-card[data-toggle="tooltip"]');
        if (!$cards.length) return;
        if (typeof $.fn.tooltip !== 'function') {
            return;
        }
        $cards.tooltip({
            container: 'body',
            trigger: 'hover focus',
            delay: { show: 120, hide: 60 },
            boundary: 'window'
        });
    })();
});
JS;

$this->registerJs(
    'window.pagosDrawerConfig = ' . \yii\helpers\Json::htmlEncode([
        'affiliatesUrl' => Url::to(['/pagos/get-corporate-affiliates-json']),
    ]) . ';',
    \yii\web\View::POS_BEGIN
);

$this->registerJs($js, \yii\web\View::POS_READY);
?>