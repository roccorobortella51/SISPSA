<?php
// app/models/RTONReportSearch.php

namespace app\models;

use Yii;
use yii\base\Model;
use app\components\UserHelper;

class RTONReportSearch extends Model
{
    public $date_range_type;
    public $date_from;
    public $date_to;

    const DATE_RANGE_CUSTOM = 'custom';
    const DATE_RANGE_TODAY = 'today';
    const DATE_RANGE_YESTERDAY = 'yesterday';
    const DATE_RANGE_THIS_WEEK = 'this_week';
    const DATE_RANGE_LAST_WEEK = 'last_week';
    const DATE_RANGE_THIS_MONTH = 'this_month';
    const DATE_RANGE_LAST_MONTH = 'last_month';
    const DATE_RANGE_LAST_30_DAYS = 'last_30_days';
    const DATE_RANGE_LAST_90_DAYS = 'last_90_days';
    const DATE_RANGE_THIS_YEAR = 'this_year';
    const DATE_RANGE_LAST_YEAR = 'last_year';

    /**
     * Approved Sudeaseg authorizations per Acta N°020-2026 (17/08/2026).
     *
     * Any asesor whose `registro_corredor_actividad_aseguradora` is NOT in
     * this list is treated as a direct-channel sale in the RTON export and
     * labeled DIRECTO / CDS-01. Comparison is normalized (uppercase, trimmed,
     * spaces/dashes removed), so casing and formatting in the DB do not
     * matter — only the underlying code does.
     *
     * Source: "ACTA N°020-2026 APROBACIÓN DE LOS INTERMEDIARIOS, AGENTES
     * Y CORREDORES.pdf" — 11 approved intermediaries.
     */
    private const APPROVED_SUDEASEG_CODES = [
        'AAA002344', // E-001   CARLOS RODRIGUEZ        V-11.806.556
        'AAA002317', // AE-002  AURIDIGMAR LAGUNA      V-18.292.289
        'CAA00341',  // CA-003  MANUEL BRETT           V-4.104.003
        'AAA002287', // AE-004  GONZALO PÉREZ          V-19.812.688
        'CAA002691', // CA-005  ANGEL SIBULO           V-4.331.185
        'AAA002286', // AE-006  SANDINO FERRER         V-11.605.587
        'AAA002313', // AE-007  WILVER MORENO          V-15.624.614
        'CAA003862', // CA-008  JENIFER TOVAR          V-14.923.420
        'CAA001337', // CA-009  WILLIAM SIGALA         V-7.044.566
        'CAA001445', // CA-010  NANCY SEQUERA          V-4.461.076
        'CS10814',   // CS-011  DOUGLAS MENDOZA        V-6.297.073
    ];

    public function rules()
    {
        return [
            [['date_range_type'], 'string'],
            [['date_from', 'date_to'], 'date', 'format' => 'php:Y-m-d'],
            [['date_from', 'date_to'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'date_range_type' => 'Rango de Fechas',
            'date_from' => 'Fecha Desde',
            'date_to' => 'Fecha Hasta',
        ];
    }

    public static function getDateRangeOptions()
    {
        return [
            self::DATE_RANGE_CUSTOM => 'Personalizado',
            self::DATE_RANGE_TODAY => 'Hoy',
            self::DATE_RANGE_YESTERDAY => 'Ayer',
            self::DATE_RANGE_THIS_WEEK => 'Esta Semana',
            self::DATE_RANGE_LAST_WEEK => 'Semana Pasada',
            self::DATE_RANGE_THIS_MONTH => 'Este Mes',
            self::DATE_RANGE_LAST_MONTH => 'Mes Pasado',
            self::DATE_RANGE_LAST_30_DAYS => 'Últimos 30 Días',
            self::DATE_RANGE_LAST_90_DAYS => 'Últimos 90 Días',
            self::DATE_RANGE_THIS_YEAR => 'Este Año',
            self::DATE_RANGE_LAST_YEAR => 'Año Pasado',
        ];
    }

    public function applyDateRange($query)
    {
        $today = date('Y-m-d');

        switch ($this->date_range_type) {
            case self::DATE_RANGE_TODAY:
                $this->date_from = $today;
                $this->date_to = $today;
                break;
            case self::DATE_RANGE_YESTERDAY:
                $this->date_from = date('Y-m-d', strtotime('-1 day'));
                $this->date_to = $this->date_from;
                break;
            case self::DATE_RANGE_THIS_WEEK:
                $this->date_from = date('Y-m-d', strtotime('monday this week'));
                $this->date_to = $today;
                break;
            case self::DATE_RANGE_LAST_WEEK:
                $this->date_from = date('Y-m-d', strtotime('monday last week'));
                $this->date_to = date('Y-m-d', strtotime('sunday last week'));
                break;
            case self::DATE_RANGE_THIS_MONTH:
                $this->date_from = date('Y-m-01');
                $this->date_to = $today;
                break;
            case self::DATE_RANGE_LAST_MONTH:
                $this->date_from = date('Y-m-01', strtotime('first day of previous month'));
                $this->date_to = date('Y-m-t', strtotime('last day of previous month'));
                break;
            case self::DATE_RANGE_LAST_30_DAYS:
                $this->date_from = date('Y-m-d', strtotime('-30 days'));
                $this->date_to = $today;
                break;
            case self::DATE_RANGE_LAST_90_DAYS:
                $this->date_from = date('Y-m-d', strtotime('-90 days'));
                $this->date_to = $today;
                break;
            case self::DATE_RANGE_THIS_YEAR:
                $this->date_from = date('Y-01-01');
                $this->date_to = $today;
                break;
            case self::DATE_RANGE_LAST_YEAR:
                $this->date_from = date('Y-01-01', strtotime('-1 year'));
                $this->date_to = date('Y-12-31', strtotime('-1 year'));
                break;
            case self::DATE_RANGE_CUSTOM:
            default:
                break;
        }

        if ($this->date_from && $this->date_to) {
            $query->andWhere(['between', 'fecha_pago', $this->date_from, $this->date_to]);
        } elseif ($this->date_from) {
            $query->andWhere(['>=', 'fecha_pago', $this->date_from]);
        } elseif ($this->date_to) {
            $query->andWhere(['<=', 'fecha_pago', $this->date_to]);
        }
    }

    /**
     * Map estado name to code from Tabla de Códigos N°9 (Estados)
     */
    private function mapEstadoToCode($estadoNombre)
    {
        $estadosMap = [
            'Distrito Capital' => 1,
            'Anzoátegui' => 2,
            'Apure' => 3,
            'Aragua' => 4,
            'Barinas' => 5,
            'Bolívar' => 6,
            'Carabobo' => 7,
            'Cojedes' => 8,
            'Falcón' => 9,
            'Guárico' => 10,
            'Lara' => 11,
            'Mérida' => 12,
            'Miranda' => 13,
            'Monagas' => 14,
            'Nueva Esparta' => 15,
            'Portuguesa' => 16,
            'Sucre' => 17,
            'Táchira' => 18,
            'Trujillo' => 19,
            'Yaracuy' => 20,
            'Zulia' => 21,
            'Amazonas' => 22,
            'Delta Amacuro' => 23,
            'Vargas' => 24,
        ];

        $normalized = trim($estadoNombre ?? '');

        foreach ($estadosMap as $name => $code) {
            if (stripos($normalized, $name) !== false || stripos($name, $normalized) !== false) {
                return (string)$code;
            }
        }

        return '1';
    }

    /**
     * Map payment method to code from Tabla de Códigos N°6
     */
    private function mapFormaPagoToCode($metodoPago)
    {
        $normalized = trim($metodoPago ?? '');

        if (stripos($normalized, 'Pago Móvil') !== false || stripos($normalized, 'Pago Movil') !== false) {
            return '3';
        }

        if (stripos($normalized, 'Efectivo') !== false) {
            return '1';
        }

        if (stripos($normalized, 'Cheque') !== false) {
            return '2';
        }

        if (stripos($normalized, 'Transferencia') !== false || stripos($normalized, 'Transfer') !== false) {
            return '3';
        }

        if (stripos($normalized, 'Depósito') !== false || stripos($normalized, 'Deposito') !== false) {
            return '4';
        }

        if (stripos($normalized, 'Tarjeta de Crédito') !== false || stripos($normalized, 'Credito') !== false) {
            return '5';
        }

        if (stripos($normalized, 'Financiado') !== false) {
            return '6';
        }

        if (stripos($normalized, 'Tarjeta de Débito') !== false || stripos($normalized, 'Debito') !== false) {
            return '7';
        }

        if (stripos($normalized, 'Combinado') !== false) {
            return '8';
        }

        if (stripos($normalized, 'Compensación') !== false || stripos($normalized, 'Compensacion') !== false) {
            return '9';
        }

        if (stripos($normalized, 'Cargo en Cuenta') !== false) {
            return '10';
        }

        if (stripos($normalized, 'Primas Fraccionadas') !== false) {
            return '11';
        }

        if (stripos($normalized, 'Cuotas') !== false || stripos($normalized, 'Cuota') !== false) {
            return '12';
        }

        if (stripos($normalized, 'Pago Único') !== false || stripos($normalized, 'Unico') !== false) {
            return '13';
        }

        if (stripos($normalized, 'Mensual') !== false) {
            return '14';
        }

        if (stripos($normalized, 'Trimestral') !== false) {
            return '15';
        }

        if (stripos($normalized, 'Anual') !== false) {
            return '16';
        }

        return '1';
    }

    /**
     * Normalize a Sudeaseg authorization code for comparison.
     *
     * Strips whitespace and dashes, uppercases, so "AAA-002344",
     * "aaa 002344", " AAA-002344 " and "AAA002344" all compare equal.
     */
    private function normalizeSudeasegCode(?string $code): string
    {
        return preg_replace('/[\s\-]+/', '', mb_strtoupper(trim((string)$code), 'UTF-8'));
    }

    /**
     * True only when the asesor's Sudeaseg authorization appears in
     * Acta N°020-2026. Anything else (blank, typo, revoked code,
     * non-approved agent) is a direct-channel sale for RTON purposes.
     */
    private function isApprovedIntermediary(?string $sudeasegCode): bool
    {
        $normalized = $this->normalizeSudeasegCode($sudeasegCode);

        return $normalized !== ''
            && in_array($normalized, self::APPROVED_SUDEASEG_CODES, true);
    }
    /**
     * Get all RTON data for export - Organized by Clinic
     *
     * ════════════════════════════════════════════════════════════════
     * CORPORATE AFFILIATE SUPPORT (2026-11-05)
     * ════════════════════════════════════════════════════════════════
     *
     * Corporate detection is data-driven — NOT based on `tipo_pago`:
     *
     *     isCorporate = (user_datos.user_datos_type_id === 2)
     *                && (user_datos.afiliado_corporativo_id IS NOT NULL)
     *                && (corporativos row exists for that id)
     *
     * For CORPORATE affiliates, the CONTRACTOR columns are taken from
     * the corporation row:
     *
     *     NÚMERO DE IDENTIFICACIÓN DEL CONTRATANTE → corporativos.rif
     *     NOMBRE O RAZÓN SOCIAL DEL CONTRATANTE    → corporativos.nombre
     *
     * The BENEFICIARIO column then reflects the INSURED PERSON (the
     * affiliate themselves) as "TIPO-CEDULA | NOMBRES APELLIDOS".
     *
     * For INDIVIDUAL affiliates, behavior is unchanged:
     *
     *     Contractor = the affiliate themselves (or the "different
     *                  contractor" fields if tiene_contratante_diferente=1)
     *     BENEFICIARIO = '0'
     *
     * No filter on corporativos.deleted_at — soft-deleted corporations
     * still surface in historical reports, matching the current behavior.
     */
    public function getRTONData($params)
    {
        $this->load($params);

        $query = Pagos::find()
            ->alias('p')
            ->select([
                'p.id',
                'p.created_at',
                'p.fecha_pago',
                'p.monto_pagado',
                'p.monto_usd',
                'p.metodo_pago',
                'p.estatus',
                'p.user_id',
                'p.numero_referencia_pago',
                'p.imagen_prueba',

                'ud.id as user_datos_id',
                'ud.nombres',
                'ud.apellidos',
                'ud.tipo_cedula',
                'ud.cedula',
                'ud.telefono',
                'ud.telefono_residencia',
                'ud.direccion',
                'ud.profesion',
                'ud.ocupacion',
                'ud.estado',
                'ud.tiene_contratante_diferente',
                'ud.nombre_contratante',
                'ud.apellido_contratante',
                'ud.cedula_contratante',
                'ud.tipo_cedula_contratante',
                'ud.profesion_contratante',
                'ud.ocupacion_contratante',
                'ud.direccion_residencia_contratante',
                'ud.clinica_id',
                'ud.plan_id',
                'ud.asesor_id',
                'ud.estatus_solvente',
                'ud.user_datos_type_id',
                'ud.afiliado_corporativo_id',

                'c.id as contrato_id',
                'c.nrocontrato',
                'c.fecha_ini',
                'c.fecha_ven',
                'c.created_at as contrato_created_at',

                'pl.cobertura as plan_cobertura',
                'pl.nombre as plan_nombre',

                'clin.id as clinica_id',
                'clin.nombre as clinica_nombre',
                'clin.codigo_clinica as clinica_codigo',

                // ── Corporation data (only populated for corporate affiliates) ──
                'corp.id     as corp_id',
                'corp.nombre as corp_nombre',
                'corp.rif    as corp_rif',
            ])
            ->innerJoin(['ud' => 'user_datos'], 'ud.id = p.user_id')
            ->leftJoin(['c' => 'contratos'], 'c.user_id = ud.id')
            ->leftJoin(['pl' => 'planes'], 'pl.id = COALESCE(ud.plan_id, c.plan_id)')
            ->leftJoin(['clin' => 'rm_clinica'], 'clin.id = ud.clinica_id')
            // Join corporativos ONLY for corporate affiliates. The condition
            // lives in the ON clause so individual affiliates still return
            // a row (with NULL corp fields) rather than being dropped.
            ->leftJoin(
                ['corp' => 'corporativos'],
                'corp.id = ud.afiliado_corporativo_id AND ud.user_datos_type_id = 2'
            )
            ->where(['!=', 'p.estatus', 'Deleted'])
            ->orderBy(['clin.nombre' => SORT_ASC, 'p.fecha_pago' => SORT_DESC])
            ->asArray();

        // Apply clinic access restriction if user has it
        if (UserHelper::hasClinicAccess()) {
            $clinicId = UserHelper::getMyClinicaId();
            if ($clinicId) {
                $query->andWhere(['ud.clinica_id' => $clinicId]);
            }
        }

        $this->applyDateRange($query);

        $payments = $query->all();
        $dataByClinic = [];

        foreach ($payments as $payment) {
            $clinicId   = $payment['clinica_id']   ?? 'Sin Clínica';
            $clinicName = $payment['clinica_nombre'] ?? 'Sin Clínica Asignada';
            $clinicCode = $payment['clinica_codigo'] ?: $clinicId;

            // Get emergency contact phone
            $emergencyContact = ContactosEmergencia::find()
                ->where(['user_id' => $payment['user_id']])
                ->one();
            $emergencyPhone = $emergencyContact ? $emergencyContact->telefono : '';

            // ---------------------------------------------------------------
            // INTERMEDIARY RESOLUTION (whitelist-aware — unchanged)
            // ---------------------------------------------------------------
            $intermediaryName = 'DIRECTO';
            $intermediaryCode = 'CDS-01';

            if (!empty($payment['asesor_id'])) {
                $agenteFuerza = AgenteFuerza::findOne($payment['asesor_id']);

                if (!$agenteFuerza || !$agenteFuerza->userDatos) {
                    Yii::warning(
                        "RTON: affiliate user_id={$payment['user_id']} has asesor_id={$payment['asesor_id']} "
                            . "but agente_fuerza/user_datos could not be resolved; defaulting to DIRECTO/CDS-01.",
                        'rton-report'
                    );
                } else {
                    $sudeasegCode = $agenteFuerza->registro_corredor_actividad_aseguradora ?? '';

                    if ($this->isApprovedIntermediary($sudeasegCode)) {
                        $resolvedName = trim(
                            ($agenteFuerza->userDatos->nombres ?? '') . ' ' .
                                ($agenteFuerza->userDatos->apellidos ?? '')
                        );

                        if ($resolvedName !== '') {
                            $intermediaryName = $resolvedName;
                            $intermediaryCode = $sudeasegCode;
                        } else {
                            Yii::warning(
                                "RTON: approved intermediary (Sudeaseg={$sudeasegCode}) for "
                                    . "affiliate user_id={$payment['user_id']} has no name; "
                                    . "defaulting to DIRECTO/CDS-01.",
                                'rton-report'
                            );
                        }
                    } else {
                        Yii::warning(
                            "RTON: affiliate user_id={$payment['user_id']} has asesor_id={$payment['asesor_id']} "
                                . "with Sudeaseg authorization '{$sudeasegCode}' which is NOT in Acta N°020-2026; "
                                . "defaulting to DIRECTO/CDS-01.",
                            'rton-report'
                        );
                    }
                }
            }

            // ===============================================================
            // CONTRACTOR + BENEFICIARIO RESOLUTION
            // ---------------------------------------------------------------
            // Corporate  → contractor = corporation (rif + nombre)
            //              beneficiario = the insured affiliate
            // Individual → contractor = the affiliate (or the "different
            //              contractor" fields if the flag is set)
            //              beneficiario = '0'
            // ===============================================================
            $isCorporateAffiliate = (
                (int)($payment['user_datos_type_id'] ?? 0) === 2
                && !empty($payment['afiliado_corporativo_id'])
                && !empty($payment['corp_id'])
            );

            if ($isCorporateAffiliate) {
                // ── Contractor = the corporation ──
                $contractorId   = $payment['corp_rif']    ?: 'N/A';
                $contractorName = $payment['corp_nombre'] ?: 'N/A';

                // If the affiliate has a "different contractor" flag set,
                // honor it for profession/occupation/address, but keep the
                // corporate RIF + name for identification. (Rare case;
                // corporate affiliates normally don't set this flag.)
                if ((int)$payment['tiene_contratante_diferente'] === 1) {
                    $contractorProfession = $payment['profesion_contratante'] ?? '';
                    $contractorOccupation = $payment['ocupacion_contratante'] ?? '';
                    $contractorAddress    = $payment['direccion_residencia_contratante'] ?? '';
                } else {
                    $contractorProfession = '';
                    $contractorOccupation = '';
                    $contractorAddress    = '';
                }

                // ── Beneficiario = the insured affiliate ──
                // Format: "TIPO-CEDULA | NOMBRES APELLIDOS"
                //   e.g.  "V-12345678 | JUAN PEREZ"
                $beneficiario = sprintf(
                    '%s-%s | %s %s',
                    $payment['tipo_cedula'] ?: 'V',
                    $payment['cedula']      ?? '',
                    $payment['nombres']     ?? '',
                    $payment['apellidos']   ?? ''
                );
                $beneficiario = trim($beneficiario);
            } else {
                // ── Individual affiliate (existing behavior — unchanged) ──
                $hasDiferentContractor = ((int)$payment['tiene_contratante_diferente'] === 1);

                if ($hasDiferentContractor) {
                    $contractorId   = ($payment['tipo_cedula_contratante'] ?: 'V') . '-' . $payment['cedula_contratante'];
                    $contractorName = trim(($payment['nombre_contratante'] ?? '') . ' ' . ($payment['apellido_contratante'] ?? ''));
                    $contractorProfession = $payment['profesion_contratante'] ?? '';
                    $contractorOccupation = $payment['ocupacion_contratante'] ?? '';
                    $contractorAddress    = $payment['direccion_residencia_contratante'] ?? '';
                } else {
                    $contractorId   = ($payment['tipo_cedula'] ?: 'V') . '-' . $payment['cedula'];
                    $contractorName = trim(($payment['nombres'] ?? '') . ' ' . ($payment['apellidos'] ?? ''));
                    $contractorProfession = $payment['profesion'] ?? '';
                    $contractorOccupation = $payment['ocupacion'] ?? '';
                    $contractorAddress    = $payment['direccion'] ?? '';
                }

                $beneficiario = '0';
            }

            $estadoCode    = $this->mapEstadoToCode($payment['estado'] ?? '');
            $formaPagoCode = $this->mapFormaPagoToCode($payment['metodo_pago'] ?? '');

            $row = [
                'cod_sucursal'               => $clinicCode,
                'clinica_nombre'             => $clinicName,
                'fecha_emision'              => !empty($payment['contrato_created_at'])
                    ? date('d-m-Y', strtotime($payment['contrato_created_at']))
                    : date('d-m-Y', strtotime($payment['created_at'])),
                'numero_poliza'              => $payment['nrocontrato'] ?? '',
                'ramo'                       => '1',
                'fecha_ini_vigencia'         => !empty($payment['fecha_ini']) ? date('d-m-Y', strtotime($payment['fecha_ini'])) : '',
                'fecha_fin_vigencia'         => !empty($payment['fecha_ven']) ? date('d-m-Y', strtotime($payment['fecha_ven'])) : '',
                'monto_cobertura'            => number_format((float)($payment['plan_cobertura'] ?? 0), 2, '.', ''),
                'monto_prima'                => number_format((float)($payment['monto_usd'] ?? 0), 2, '.', ''),
                'monto_pagado'               => number_format((float)($payment['monto_pagado'] ?? 0), 2, '.', ''),
                'moneda'                     => '3',
                'forma_pago'                 => $formaPagoCode,
                'primer_intermediario'       => $intermediaryName,
                'cod_autorizacion_1'         => $intermediaryCode,
                'segundo_intermediario'      => $intermediaryName,
                'cod_autorizacion_2'         => $intermediaryCode,
                'identificacion_contratante' => $contractorId,
                'nombre_contratante'         => $contractorName,
                'telefono_celular'           => $payment['telefono'] ?? '',
                'telefono_hab'               => $payment['telefono_residencia'] ?? '',
                'telefono_emergencia'        => $emergencyPhone,
                'tipo_cliente'               => '2',
                'profesion_contratante'      => $contractorProfession,
                'ocupacion_contratante'      => $contractorOccupation,
                'estado'                     => $estadoCode,
                'direccion_contratante'      => $contractorAddress,
                'beneficiario'               => $beneficiario,
                'estado_pago'                => $payment['estatus'] ?? 'Por Conciliar',
            ];

            // Initialize clinic array if not exists
            if (!isset($dataByClinic[$clinicId])) {
                $dataByClinic[$clinicId] = [
                    'clinica_id'     => $clinicId,
                    'clinica_nombre' => $clinicName,
                    'clinica_codigo' => $clinicCode,
                    'transactions'   => [],
                    'summary'        => [
                        'total_transactions' => 0,
                        'total_amount'       => 0,
                        'total_usd_amount'   => 0,
                        'total_coverage'     => 0,
                    ],
                ];
            }

            // Add transaction to clinic
            $dataByClinic[$clinicId]['transactions'][] = $row;
            $dataByClinic[$clinicId]['summary']['total_transactions']++;
            $dataByClinic[$clinicId]['summary']['total_amount']     += (float)$row['monto_prima'];
            $dataByClinic[$clinicId]['summary']['total_usd_amount'] += (float)($payment['monto_pagado'] ?? 0);
            $dataByClinic[$clinicId]['summary']['total_coverage']   += (float)$row['monto_cobertura'];
        }

        // Convert to indexed array and sort by clinic name
        $result = array_values($dataByClinic);
        usort($result, function ($a, $b) {
            return strcmp($a['clinica_nombre'], $b['clinica_nombre']);
        });

        return $result;
    }

    /**
     * Get all transactions as flat array for Excel export (not grouped)
     * MODIFIED: Now includes "Anulado" contracts
     */
    public function getRTONDataFlat($params)
    {
        $groupedData = $this->getRTONData($params);
        $flatData = [];

        foreach ($groupedData as $clinic) {
            foreach ($clinic['transactions'] as $transaction) {
                $flatData[] = $transaction;
            }
        }

        return $flatData;
    }

    /**
     * Get summary statistics for the report
     * MODIFIED: Now includes "Anulado" contracts in count
     */
    public function getSummary($params)
    {
        $groupedData = $this->getRTONData($params);

        $totalPayments = 0;
        $totalAmount = 0;
        $totalUsdAmount = 0;
        $totalCoverage = 0;
        $totalCancelled = 0;
        $clinicsCount = count($groupedData);

        foreach ($groupedData as $clinic) {
            $totalPayments += $clinic['summary']['total_transactions'];
            $totalAmount += $clinic['summary']['total_amount'];
            $totalUsdAmount += $clinic['summary']['total_usd_amount'] ?? 0;
            $totalCoverage += $clinic['summary']['total_coverage'];
            $totalCancelled += $clinic['summary']['total_cancelled'] ?? 0;
        }

        return [
            'total_payments' => $totalPayments,
            'total_amount' => $totalAmount,
            'total_usd_amount' => $totalUsdAmount,
            'total_coverage' => $totalCoverage,
            'unique_clinics' => $clinicsCount,
            'total_cancelled' => $totalCancelled,  // ← ADDED
        ];
    }
}
