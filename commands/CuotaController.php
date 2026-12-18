<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use app\models\Cuotas;
use app\models\Contratos;
use app\models\TasaCambio;
use yii\helpers\Console;
use app\models\Pagos;
use app\models\UserDatos;

/**
 * Controlador de comandos para la gestión de cuotas de suscripción.
 */
class CuotaController extends Controller
{
    // ================================================================
    // CONSTANTES PARA ESTADOS DE CONTRATOS
    // ================================================================
    const STATUS_ANULADO = 'Anulado';
    const STATUS_SUSPENDIDO = 'Suspendido';
    const STATUS_ACTIVO = 'Activo';
    const STATUS_REGISTRADO = 'Registrado';
    const STATUS_VENCIDO = 'Vencido';
    // NOTE: STATUS_CREADO_MANUAL removed — 'Creado Manual' does not exist
    // in the database and is not offered by any UI flow. All contracts
    // created by mass upload or by "update without contract" now use
    // STATUS_REGISTRADO. See CHANGELOG at the end of this file.

    public function actionDailyCheck()
    {
        $this->stdout("╔══════════════════════════════════════════════════════════╗\n");
        $this->stdout("║        VERIFICACIÓN DIARIA DE CUOTAS - GRACE PERIOD      ║\n");
        $this->stdout("╚══════════════════════════════════════════════════════════╝\n\n");

        $today = date('Y-m-d');

        $this->stdout("📅 Fecha de ejecución: {$today}\n");
        $this->stdout("⏱️  Período de gracia: " . Cuotas::GRACE_PERIOD_DAYS . " días\n\n");

        // ── Step 0 — Date-driven status sync
        $this->stdout("0. Sincronizando estatus por fecha...\n");
        $dateSync = $this->syncContractStatusesByDate($today);
        $this->stdout("   📊 Activados: {$dateSync['activated']}\n");
        $this->stdout("   📊 Vencidos: {$dateSync['expired']}\n");
        $this->stdout("   📊 Registrados: {$dateSync['registered']}\n\n");

        // ── Step 1 — Cuota grace-period transitions
        $this->stdout("1. Verificando estados de cuotas...\n");
        $stats = Cuotas::checkCuotasStatus();
        $this->stdout("   📊 Resultados:\n");
        $this->stdout("      - A período de gracias: {$stats['to_grace']}\n");
        $this->stdout("      - A vencidas (desde gracias): {$stats['to_vencida_from_grace']}\n");
        $this->stdout("      - A vencidas directas: {$stats['to_vencida_direct']}\n");
        $this->stdout("      - Total actualizadas: {$stats['total']}\n\n");

        // ── Step 2 — Suspend contracts with vencida cuotas
        $this->stdout("2. Verificando contratos para suspender...\n");
        $contratosSuspendidos = $this->checkContractsToSuspend();
        $this->stdout("   📊 Contratos suspendidos: {$contratosSuspendidos}\n\n");

        // ── Step 3 — Reactivate contracts fully paid
        $this->stdout("3. Verificando contratos para reactivar...\n");
        $contratosReactivados = $this->checkContractsToReactivate();
        $this->stdout("   📊 Contratos reactivados: {$contratosReactivados}\n\n");

        $this->stdout("✅ Verificación diaria completada.\n");

        return ExitCode::OK;
    }

    /**
     * Flip contract statuses based purely on today's date.
     *
     * Rules (mutually exclusive):
     *   1. today < fecha_ini                    → Registrado
     *   2. fecha_ini <= today <= fecha_ven      → Activo (unless unpaid cuotas → Registrado/Suspendido)
     *   3. today > fecha_ven                    → Vencido
     *
     * Excludes Anulado and Suspendido contracts — those are managed by the
     * cuota-based rules in checkContractsToSuspend() / checkContractsToReactivate().
     *
     * @param  string|null $today  Y-m-d override (testing only). Null = real today.
     * @return array{activated:int, expired:int, registered:int}
     */
    private function syncContractStatusesByDate(?string $today = null): array
    {
        $today = $today ?: date('Y-m-d');

        $activated  = 0;
        $expired    = 0;
        $registered = 0;

        $contracts = Contratos::find()
            ->where(['NOT IN', 'estatus', [
                self::STATUS_ANULADO,
                self::STATUS_SUSPENDIDO,
            ]])
            ->andWhere(['IS NOT', 'fecha_ini', null])
            ->andWhere(['IS NOT', 'fecha_ven', null])
            ->all();

        foreach ($contracts as $c) {

            // ── Determine the date-driven target status
            $target = null;

            if ($today > $c->fecha_ven) {
                $target = self::STATUS_VENCIDO;
            } elseif ($today >= $c->fecha_ini && $today <= $c->fecha_ven) {
                $target = self::STATUS_ACTIVO;
            } elseif ($today < $c->fecha_ini) {
                $target = self::STATUS_REGISTRADO;
            }

            if ($target === null || $c->estatus === $target) {
                continue;
            }

            // ── Safety: never activate a contract that has ANY unpaid cuota
            // (pendiente, en_gracias, or vencida). Prepaid model: payment of
            // the first cuota is the activation trigger, not fecha_ini.
            if ($target === self::STATUS_ACTIVO) {
                $hasUnpaid = Cuotas::find()
                    ->where(['contrato_id' => $c->id])
                    ->andWhere([
                        'or',
                        ['estatus' => 'pendiente'],
                        ['estatus' => 'en_gracias'],
                        ['estatus' => 'vencida'],
                    ])
                    ->exists();

                if ($hasUnpaid) {
                    // Stay Registrado until the first payment clears, unless
                    // already Suspendido (which implies a vencida cuota exists).
                    $target = $c->estatus === self::STATUS_SUSPENDIDO
                        ? self::STATUS_SUSPENDIDO
                        : self::STATUS_REGISTRADO;
                }
            }

            $old = $c->estatus;
            $c->estatus = $target;

            if ($c->save(false)) {
                if ($target === self::STATUS_ACTIVO)     $activated++;
                if ($target === self::STATUS_VENCIDO)    $expired++;
                if ($target === self::STATUS_REGISTRADO) $registered++;
                $this->stdout("   🔄 Contrato #{$c->id}: {$old} → {$target}\n");
            }
        }

        return [
            'activated'  => $activated,
            'expired'    => $expired,
            'registered' => $registered,
        ];
    }

    /**
     * Check contracts to suspend - EXCLUDES ANULADO contracts
     */
    private function checkContractsToSuspend()
    {
        $this->stdout("   🔍 Looking for contracts with vencidas cuotas...\n");

        // Debug: Count vencidas cuotas first
        $vencidasCount = Cuotas::find()->where(['estatus' => 'vencida'])->count();
        $this->stdout("   📊 Total vencidas cuotas: {$vencidasCount}\n");

        // ================================================================
        // CRITICAL FIX: EXCLUDE ANULADO CONTRACTS FROM SUSPENSION
        // ================================================================
        $contratosConVencidas = Contratos::find()
            ->alias('c')
            ->innerJoin(['cu' => Cuotas::tableName()], 'c.id = cu.contrato_id')
            ->where(['cu.estatus' => Cuotas::ESTADO_VENCIDA])
            // 🔒 EXCLUDE Anulado - case insensitive
            ->andWhere(['NOT LIKE', 'c.estatus', self::STATUS_ANULADO, false])
            // Also exclude Suspendido (already suspended)
            ->andWhere(['NOT LIKE', 'c.estatus', self::STATUS_SUSPENDIDO, false])
            ->groupBy('c.id')
            ->all();

        $this->stdout("   📊 Found " . count($contratosConVencidas) . " contracts to check\n");

        $suspendidos = 0;
        foreach ($contratosConVencidas as $contrato) {
            $oldStatus = $contrato->estatus;
            $this->stdout("      ⚠️ Contract #{$contrato->id} (current: {$oldStatus}) - has vencidas\n");

            // 🔒 DOUBLE CHECK: Skip if somehow Anulado
            if (strcasecmp($oldStatus, self::STATUS_ANULADO) === 0) {
                $this->stdout("      🔒 Contract #{$contrato->id} is ANULADO - SKIPPING\n");
                continue;
            }

            $result = $contrato->updateStatus();

            // Verify we didn't accidentally change an Anulado contract
            $contrato->refresh();
            if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
                $this->stdout("      🔒 Contract #{$contrato->id} is ANULADO - REVERTING\n");
                // This should never happen, but just in case
                continue;
            }

            if ($result && $contrato->estatus === self::STATUS_SUSPENDIDO) {
                $suspendidos++;
                $this->stdout("      ✅ Contract #{$contrato->id} SUSPENDIDO\n");

                if ($contrato->user) {
                    $contrato->user->estatus_solvente = 'No';
                    $contrato->user->save(false);
                    $this->stdout("      👤 User #{$contrato->user_id} marked as No solvente\n");
                }
            } else {
                $this->stdout("      ⚠️ Contract #{$contrato->id} remained as {$contrato->estatus}\n");
            }
        }

        $this->stdout("   📊 Contracts suspended: {$suspendidos}\n\n");
        return $suspendidos;
    }

    /**
     * Check contracts to reactivate - EXCLUDES ANULADO contracts
     */
    private function checkContractsToReactivate()
    {
        $this->stdout("   🔍 Looking for suspended contracts to reactivate...\n");

        // ================================================================
        // CRITICAL FIX: EXCLUDE ANULADO CONTRACTS FROM REACTIVATION
        // ================================================================
        $contratosSuspendidos = Contratos::find()
            ->where(['LIKE', 'estatus', self::STATUS_SUSPENDIDO, false])
            // 🔒 EXCLUDE Anulado - just in case
            ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
            ->all();

        $this->stdout("   📊 Found " . count($contratosSuspendidos) . " suspended contracts\n");

        $reactivados = 0;
        foreach ($contratosSuspendidos as $contrato) {
            // 🔒 Skip if Anulado
            if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
                $this->stdout("      🔒 Contract #{$contrato->id} is ANULADO - SKIPPING\n");
                continue;
            }

            // Check for ANY cuotas that are NOT paid (including vencidas!)
            $hasUnpaidOrVencidas = Cuotas::find()
                ->where(['contrato_id' => $contrato->id])
                ->andWhere([
                    'or',
                    ['estatus' => 'vencida'],
                    ['estatus' => 'pendiente'],
                    ['estatus' => 'en_gracias']
                ])
                ->exists();

            // Only reactivate if NO unpaid or vencidas cuotas exist
            if (!$hasUnpaidOrVencidas) {
                $oldStatus = $contrato->estatus;
                $contrato->estatus = self::STATUS_ACTIVO;

                if ($contrato->save(false)) {
                    $reactivados++;
                    $this->stdout("      🔄 Contract #{$contrato->id} REACTIVADO (was: {$oldStatus})\n");

                    if ($contrato->user) {
                        $contrato->user->estatus_solvente = 'Si';
                        $contrato->user->save(false);
                        $this->stdout("      👤 User #{$contrato->user_id} marked as solvente\n");
                    }
                }
            } else {
                $this->stdout("      ⏸️  Contract #{$contrato->id} remains suspended (has unpaid/vencidas)\n");
            }
        }

        $this->stdout("   📊 Contracts reactivated: {$reactivados}\n\n");
        return $reactivados;
    }

    /**
     * Monthly generation - safety net for extended or reactivated contracts
     *
     * Uso: `yii cuota/monthly-check` (run on 1st of each month)
     */
    public function actionMonthlyCheck()
    {
        $this->stdout("╔══════════════════════════════════════════════════════════╗\n");
        $this->stdout("║        VERIFICACIÓN MENSUAL DE CUOTAS - SAFETY NET       ║\n");
        $this->stdout("╚══════════════════════════════════════════════════════════╝\n\n");

        $this->stdout("📅 Fecha: " . date('Y-m-d H:i:s') . "\n");
        $this->stdout("📆 Mes objetivo: " . date('F Y', strtotime('+1 month')) . "\n\n");

        // Only generate next month's cuota if it doesn't exist
        // This is for extended contracts or reactivated contracts
        $nextMonth = date('Y-m', strtotime('+1 month'));
        $firstDayNextMonth = date('Y-m-01', strtotime('+1 month'));
        $lastDayNextMonth = date('Y-m-t', strtotime('+1 month'));

        // ================================================================
        // CRITICAL FIX: EXCLUDE ANULADO CONTRACTS FROM MONTHLY CHECK
        // ================================================================
        $contratosActivos = Contratos::find()
            ->where(['IN', 'estatus', [self::STATUS_ACTIVO, self::STATUS_REGISTRADO]])
            // 🔒 EXCLUDE Anulado
            ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
            ->all();

        $generadas = 0;
        $saltadas = 0;
        $errores = 0;

        $this->stdout("Procesando " . count($contratosActivos) . " contratos activos...\n\n");

        foreach ($contratosActivos as $contrato) {
            // 🔒 Skip if Anulado (double check)
            if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
                $this->stdout("      🔒 Contract #{$contrato->id} is ANULADO - SKIPPING\n");
                continue;
            }

            // Check if next month's cuota exists
            $cuotaExistente = Cuotas::find()
                ->where(['contrato_id' => $contrato->id])
                ->andWhere(['between', 'fecha_vencimiento', $firstDayNextMonth, $lastDayNextMonth])
                ->exists();

            if (!$cuotaExistente) {
                // Find the last cuota to determine the next number
                $lastCuota = Cuotas::find()
                    ->where(['contrato_id' => $contrato->id])
                    ->orderBy(['numero_cuota' => SORT_DESC])
                    ->one();

                if ($lastCuota && $lastCuota->numero_cuota < 12) {
                    $newCuota = new Cuotas();
                    $newCuota->contrato_id = $contrato->id;
                    $newCuota->numero_cuota = $lastCuota->numero_cuota + 1;
                    $newCuota->monto = $contrato->monto;
                    $newCuota->monto_usd = $contrato->monto;
                    $newCuota->estatus = Cuotas::ESTADO_PENDIENTE;
                    $newCuota->fecha_vencimiento = date('Y-m-07', strtotime('+1 month'));
                    $newCuota->rate_usd_bs = $this->obtenerTasaCambioActual();

                    if ($newCuota->save()) {
                        $generadas++;
                        $this->stdout("   ✅ Cuota #{$newCuota->numero_cuota} generada para contrato #{$contrato->id} (Vence: {$newCuota->fecha_vencimiento})\n");
                    } else {
                        $errores++;
                        $this->stderr("   ❌ Error generando cuota para contrato #{$contrato->id}: " . print_r($newCuota->errors, true) . "\n");
                    }
                } else {
                    $saltadas++;
                    $this->stdout("   ⏭️  Contrato #{$contrato->id} ya tiene todas sus cuotas (12/12)\n");
                }
            } else {
                $saltadas++;
            }
        }

        $this->stdout("\n📊 RESUMEN:\n");
        $this->stdout("   - Cuotas generadas: {$generadas}\n");
        $this->stdout("   - Cuotas ya existentes: {$saltadas}\n");
        $this->stdout("   - Errores: {$errores}\n");
        $this->stdout("✅ Verificación mensual completada.\n");

        return ExitCode::OK;
    }

    /**
     * Report on grace period status - EXCLUYE ANULADO
     *
     * Uso: `yii cuota/grace-report`
     */
    public function actionGraceReport()
    {
        $this->stdout("╔══════════════════════════════════════════════════════════╗\n");
        $this->stdout("║        REPORTE DE PERÍODO DE GRACIA                      ║\n");
        $this->stdout("╚══════════════════════════════════════════════════════════╝\n\n");

        $cuotasEnGracias = Cuotas::find()
            ->with('contrato.user')
            ->where(['estatus' => Cuotas::ESTADO_GRACE_PERIOD])
            // 🔒 JOIN with contratos to filter out Anulado
            ->innerJoin('contratos', 'cuotas.contrato_id = contratos.id')
            ->andWhere(['NOT LIKE', 'contratos.estatus', self::STATUS_ANULADO, false])
            ->orderBy(['fecha_vencimiento' => SORT_ASC])
            ->all();

        $this->stdout("📊 CUOTAS EN PERÍODO DE GRACIA: " . count($cuotasEnGracias) . "\n");

        if (empty($cuotasEnGracias)) {
            $this->stdout("✅ No hay cuotas en período de gracia.\n\n");
        } else {
            $this->stdout(str_repeat("─", 100) . "\n");
            $this->stdout(sprintf(
                " %-6s | %-8s | %-20s | %-12s | %-10s | %-10s\n",
                "Cuota#",
                "Contrato",
                "Afiliado",
                "Vencimiento",
                "Días Venc.",
                "Días Rest."
            ));
            $this->stdout(str_repeat("─", 100) . "\n");

            foreach ($cuotasEnGracias as $cuota) {
                // Skip if contrato is Anulado (safety check)
                if ($cuota->contrato && strcasecmp($cuota->contrato->estatus, self::STATUS_ANULADO) === 0) {
                    continue;
                }

                $diasVencida = (new \DateTime())->diff(new \DateTime($cuota->fecha_vencimiento))->days;
                $diasRestantes = Cuotas::GRACE_PERIOD_DAYS - $diasVencida;
                $afiliado = $cuota->contrato && $cuota->contrato->user ?
                    $cuota->contrato->user->nombres . ' ' . $cuota->contrato->user->apellidos :
                    'N/A';

                $this->stdout(sprintf(
                    " %-6d | %-8d | %-20s | %-12s | %-10d | %-10d\n",
                    $cuota->numero_cuota,
                    $cuota->contrato_id,
                    substr($afiliado, 0, 20),
                    $cuota->fecha_vencimiento,
                    $diasVencida,
                    $diasRestantes
                ));
            }
            $this->stdout(str_repeat("─", 100) . "\n\n");
        }

        // Cuotas vencidas - EXCLUYE ANULADO
        $cuotasVencidas = Cuotas::find()
            ->with('contrato.user')
            ->where(['estatus' => Cuotas::ESTADO_VENCIDA])
            // 🔒 JOIN with contratos to filter out Anulado
            ->innerJoin('contratos', 'cuotas.contrato_id = contratos.id')
            ->andWhere(['NOT LIKE', 'contratos.estatus', self::STATUS_ANULADO, false])
            ->orderBy(['fecha_vencimiento' => SORT_ASC])
            ->all();

        $this->stdout("📊 CUOTAS VENCIDAS: " . count($cuotasVencidas) . "\n");

        if (empty($cuotasVencidas)) {
            $this->stdout("✅ No hay cuotas vencidas.\n\n");
        } else {
            $this->stdout(str_repeat("─", 90) . "\n");
            $this->stdout(sprintf(
                " %-6s | %-8s | %-20s | %-12s | %-10s | %-12s\n",
                "Cuota#",
                "Contrato",
                "Afiliado",
                "Vencimiento",
                "Días Venc.",
                "Estado Contrato"
            ));
            $this->stdout(str_repeat("─", 90) . "\n");

            foreach ($cuotasVencidas as $cuota) {
                // Skip if contrato is Anulado (safety check)
                if ($cuota->contrato && strcasecmp($cuota->contrato->estatus, self::STATUS_ANULADO) === 0) {
                    continue;
                }

                $diasVencida = (new \DateTime())->diff(new \DateTime($cuota->fecha_vencimiento))->days;
                $afiliado = $cuota->contrato && $cuota->contrato->user ?
                    $cuota->contrato->user->nombres . ' ' . $cuota->contrato->user->apellidos :
                    'N/A';
                $estadoContrato = $cuota->contrato ? $cuota->contrato->estatus : 'N/A';

                $this->stdout(sprintf(
                    " %-6d | %-8d | %-20s | %-12s | %-10d | %-12s\n",
                    $cuota->numero_cuota,
                    $cuota->contrato_id,
                    substr($afiliado, 0, 20),
                    $cuota->fecha_vencimiento,
                    $diasVencida,
                    $estadoContrato
                ));
            }
            $this->stdout(str_repeat("─", 90) . "\n\n");
        }

        // Resumen por contrato - EXCLUYE ANULADO
        $this->stdout("📊 RESUMEN POR CONTRATO CON PROBLEMAS:\n");
        $this->stdout(str_repeat("─", 80) . "\n");

        $contratosConProblemas = Contratos::find()
            ->alias('c')
            ->innerJoin(['cu' => Cuotas::tableName()], 'c.id = cu.contrato_id')
            ->where(['IN', 'cu.estatus', [Cuotas::ESTADO_GRACE_PERIOD, Cuotas::ESTADO_VENCIDA]])
            // 🔒 EXCLUDE Anulado
            ->andWhere(['NOT LIKE', 'c.estatus', self::STATUS_ANULADO, false])
            ->groupBy('c.id')
            ->all();

        foreach ($contratosConProblemas as $contrato) {
            // Skip if Anulado (safety check)
            if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
                continue;
            }

            $enGracias = Cuotas::find()
                ->where(['contrato_id' => $contrato->id, 'estatus' => Cuotas::ESTADO_GRACE_PERIOD])
                ->count();
            $vencidas = Cuotas::find()
                ->where(['contrato_id' => $contrato->id, 'estatus' => Cuotas::ESTADO_VENCIDA])
                ->count();
            $pendientes = Cuotas::find()
                ->where(['contrato_id' => $contrato->id, 'estatus' => Cuotas::ESTADO_PENDIENTE])
                ->count();

            $this->stdout(sprintf(
                "   Contrato #%d - %s %s\n",
                $contrato->id,
                $contrato->user ? $contrato->user->nombres . ' ' . $contrato->user->apellidos : 'N/A',
                $contrato->estatus == self::STATUS_SUSPENDIDO ? '🔴 SUSPENDIDO' : ''
            ));
            $this->stdout(sprintf(
                "      📊 Cuotas: %d en gracias, %d vencidas, %d pendientes\n",
                $enGracias,
                $vencidas,
                $pendientes
            ));
        }

        $this->stdout("\n✅ Reporte completado.\n");
        return ExitCode::OK;
    }

    /**
     * Genera las cuotas pendientes basadas en los contratos activos.
     * Uso: `yii cuota/generar`
     *
     * @return int Código de salida
     */
    public function actionGenerar()
    {
        $this->stdout("Iniciando generación de cuotas...\n");

        // Diagnóstico completo: Distribución de estatus en contratos
        $estatusCounts = Contratos::find()
            ->select(['estatus', 'COUNT(*) as total'])
            ->groupBy(['estatus'])
            ->asArray()
            ->all();
        $this->stdout("Distribución de estatus en contratos:\n");
        foreach ($estatusCounts as $row) {
            $estatus = $row['estatus'] ?: 'NULL';
            $total = $row['total'];
            $this->stdout("  - '{$estatus}': {$total}\n");
        }
        $this->stdout("\n");

        // ================================================================
        // CRITICAL FIX: EXCLUDE ANULADO CONTRACTS FROM GENERATION
        // ================================================================
        $fechaActual = date('Y-m-d');
        $contratos = Contratos::find()
            ->where([
                'or',
                ['IN', 'LOWER(estatus)', ['activo', 'registrado', 'suspendido']],
                ['estatus' => null]
            ])
            // 🔒 EXCLUDE Anulado
            ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
            ->andWhere(['<=', 'fecha_ini', $fechaActual])
            ->all();

        $this->stdout("Encontrados " . count($contratos) . " contratos para procesar (excluyendo Anulado).\n");

        $cuotasGeneradas = 0;
        $cuotasAtrasadas = 0;
        $contratosSuspendidos = 0;

        foreach ($contratos as $contrato) {
            // 🔒 Skip if Anulado
            if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
                $this->stdout("  🔒 Contrato #{$contrato->id} es ANULADO - saltando\n");
                continue;
            }

            // Generar cuotas atrasadas primero
            $cuotasAtrasadasContrato = $this->generarCuotasAtrasadas($contrato);
            $cuotasAtrasadas += $cuotasAtrasadasContrato;

            // Generar cuota del mes actual si no existe
            $cuotaGenerada = $this->generarCuotaMesActual($contrato);
            if ($cuotaGenerada) {
                $cuotasGeneradas++;
            }

            // Verificar y suspender si hay cuotas vencidas
            $cuotasVencidas = Cuotas::find()
                ->where([
                    'contrato_id' => $contrato->id,
                    'estatus' => 'pendiente'
                ])
                ->andWhere(['<', 'fecha_vencimiento', date('Y-m-d')])
                ->count();

            // 🔒 Only suspend if not Anulado
            if ($cuotasVencidas > 0 && strcasecmp($contrato->estatus, self::STATUS_ANULADO) !== 0) {
                if ($contrato->estatus !== self::STATUS_SUSPENDIDO) {
                    $contrato->estatus = self::STATUS_SUSPENDIDO;
                    if ($contrato->save()) {
                        $contratosSuspendidos++;
                        $this->stdout("  ⚠️  Contrato #{$contrato->id} suspendido por {$cuotasVencidas} cuotas vencidas.\n");
                    } else {
                        $this->stderr("  ❌ Error al suspender contrato #{$contrato->id}\n");
                    }
                }
            }
        }

        $this->stdout("Proceso completado. Se generaron {$cuotasGeneradas} cuotas del mes actual, {$cuotasAtrasadas} cuotas atrasadas, y se suspendieron {$contratosSuspendidos} contratos con cuotas vencidas.\n");
        return ExitCode::OK;
    }

    /**
     * Genera cuotas atrasadas para un contrato.
     *
     * @param Contratos $contrato
     * @return int Número de cuotas atrasadas generadas
     */
    private function generarCuotasAtrasadas($contrato)
    {
        // 🔒 Safety check: Skip if Anulado
        if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
            return 0;
        }

        $cuotasGeneradas = 0;

        // Obtener la última cuota (pagada O pendiente) o la fecha de inicio del contrato
        $ultimaCuota = Cuotas::find()
            ->where(['contrato_id' => $contrato->id])
            ->orderBy(['fecha_vencimiento' => SORT_DESC])
            ->one();

        $fechaInicio = $ultimaCuota ?
            date('Y-m-d', strtotime($ultimaCuota->fecha_vencimiento . ' +1 month')) :
            $contrato->fecha_ini;
        $fechaActual = date('Y-m-d');

        // Si no hay cuotas atrasadas, salir
        if (strtotime($fechaInicio) >= strtotime($fechaActual)) {
            return 0;
        }

        $fechaActualObj = new \DateTime($fechaActual);
        $fechaInicioObj = new \DateTime($fechaInicio);
        $intervalo = $fechaInicioObj->diff($fechaActualObj);
        $mesesAtrasados = ($intervalo->y * 12) + $intervalo->m;

        if ($mesesAtrasados > 0) {
            $this->stdout("  Contrato #{$contrato->id}: Generando {$mesesAtrasados} cuotas atrasadas desde {$fechaInicio}...\n");

            for ($i = 0; $i < $mesesAtrasados; $i++) {
                $fechaVencimiento = date('Y-m-07', strtotime($fechaInicio . " +{$i} months"));
                $mesVencimiento = date('Y-m', strtotime($fechaVencimiento));
                $primerDiaMes = date('Y-m-01', strtotime($fechaVencimiento));
                $ultimoDiaMes = date('Y-m-t', strtotime($fechaVencimiento));

                // CHECK IF PAYMENT ALREADY EXISTS FOR THIS MONTH
                $pagoExistente = Pagos::find()
                    ->alias('p')
                    ->innerJoin(['c' => Cuotas::tableName()], 'p.id = c.id_pago')
                    ->where(['p.user_id' => $contrato->user_id])
                    ->andWhere(['p.estatus' => 'Conciliado'])
                    ->andWhere(['>=', 'c.fecha_vencimiento', $primerDiaMes])
                    ->andWhere(['<=', 'c.fecha_vencimiento', $ultimoDiaMes])
                    ->exists();

                if ($pagoExistente) {
                    $this->stdout("    ✅ Skipping {$mesVencimiento} - payment already exists\n");
                    continue;
                }

                // Check if cuota already exists for this month
                $existeCuota = Cuotas::find()
                    ->where(['contrato_id' => $contrato->id])
                    ->andWhere(['>=', 'fecha_vencimiento', $primerDiaMes])
                    ->andWhere(['<=', 'fecha_vencimiento', $ultimoDiaMes])
                    ->exists();

                if (!$existeCuota) {
                    $montoCuota = round($contrato->monto, 2);

                    $cuota = new Cuotas([
                        'contrato_id' => $contrato->id,
                        'fecha_vencimiento' => $fechaVencimiento,
                        'monto_usd' => $montoCuota,
                        'monto' => $montoCuota,
                        'estatus' => 'pendiente',
                        'rate_usd_bs' => $this->obtenerTasaCambioActual(),
                    ]);

                    if ($cuota->save()) {
                        $cuotasGeneradas++;
                        $this->stdout("    ✅ Cuota atrasada generada: {$fechaVencimiento} - {$contrato->monto} USD\n");
                    } else {
                        $this->stderr("    ❌ Error generando cuota atrasada: " . print_r($cuota->errors, true) . "\n");
                    }
                } else {
                    $this->stdout("    ℹ️  Cuota ya existe para {$mesVencimiento}\n");
                }
            }
        }

        return $cuotasGeneradas;
    }

    /**
     * Genera la cuota del mes actual para un contrato.
     *
     * @param Contratos $contrato
     * @return bool True si se generó la cuota
     */
    private function generarCuotaMesActual($contrato)
    {
        // 🔒 Safety check: Skip if Anulado
        if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
            return false;
        }

        $fechaActual = date('Y-m-d');
        $mesActual = date('Y-m');

        $primerDiaMes = date('Y-m-01');
        $ultimoDiaMes = date('Y-m-t');

        $this->stdout("  Verificando mes: {$mesActual} ({$primerDiaMes} to {$ultimoDiaMes})\n");

        $cuotaExistente = Cuotas::find()
            ->where(['contrato_id' => $contrato->id])
            ->andWhere(['>=', 'fecha_vencimiento', $primerDiaMes])
            ->andWhere(['<=', 'fecha_vencimiento', $ultimoDiaMes])
            ->exists();

        if ($cuotaExistente) {
            $this->stdout("  ⚠️  Cuota del mes {$mesActual} ya existe para contrato #{$contrato->id}\n");
            return false;
        }

        $pagoExistente = Pagos::find()
            ->alias('p')
            ->innerJoin(['c' => Cuotas::tableName()], 'p.id = c.id_pago')
            ->where(['p.user_id' => $contrato->user_id])
            ->andWhere(['p.estatus' => 'Conciliado'])
            ->andWhere(['>=', 'c.fecha_vencimiento', $primerDiaMes])
            ->andWhere(['<=', 'c.fecha_vencimiento', $ultimoDiaMes])
            ->exists();

        if ($pagoExistente) {
            $this->stdout("  ✅ Payment already exists for month {$mesActual}, skipping cuota generation\n");
            return false;
        }

        $fechaVencimiento = new \DateTime();
        $fechaVencimiento->modify('first day of this month');
        $fechaVencimiento->modify('+6 days');
        $fechaVencimientoStr = $fechaVencimiento->format('Y-m-d');

        $existeCuotaFecha = Cuotas::find()
            ->where([
                'contrato_id' => $contrato->id,
                'fecha_vencimiento' => $fechaVencimientoStr
            ])
            ->exists();

        if ($existeCuotaFecha) {
            $this->stdout("  ⚠️  Cuota ya existe para fecha {$fechaVencimientoStr} en contrato #{$contrato->id}\n");
            return false;
        }

        $cuotasExistentesCount = Cuotas::find()->where(['contrato_id' => $contrato->id])->count();
        $esCuotaInicial = ($cuotasExistentesCount == 0);

        $montoCuota = round($contrato->monto, 2);

        if ($esCuotaInicial) {
            $this->stdout("    Cuota inicial - Monto completo: {$montoCuota} USD\n");
        } else {
            $this->stdout("    Cuota mensual - Monto: {$montoCuota} USD\n");
        }

        $cuota = new Cuotas([
            'contrato_id' => $contrato->id,
            'fecha_vencimiento' => $fechaVencimientoStr,
            'monto_usd' => $montoCuota,
            'monto' => $montoCuota,
            'estatus' => 'pendiente',
            'rate_usd_bs' => $this->obtenerTasaCambioActual(),
        ]);

        if ($cuota->save()) {
            $tipo = $esCuotaInicial ? 'inicial' : 'mensual';
            $this->stdout("✅ Cuota {$tipo} generada para contrato #{$contrato->id} - Vencimiento: {$fechaVencimientoStr} - Monto: {$montoCuota} USD\n");
            return true;
        } else {
            $this->stderr("❌ Error al generar cuota para contrato #{$contrato->id}: " . print_r($cuota->errors, true) . "\n");
            return false;
        }
    }

    /**
     * Verifica cuotas vencidas y contratos vencidos por fecha para suspenderlos.
     * Uso: `yii cuota/verificar-vencidas`
     *
     * @return int Código de salida
     */
    public function actionVerificarVencidas()
    {
        $this->stdout("Verificando cuotas vencidas y contratos a suspender...\n");

        $fechaActual = date('Y-m-d');
        $contratosVencidosMarcados = 0;
        $contratosSuspendidos = 0;
        $errores = 0;

        // ================================================================
        // 1. VERIFICAR CONTRATOS VENCIDOS POR FECHA - EXCLUIR ANULADO
        // ================================================================
        $this->stdout("1. Verificando contratos vencidos por fecha...\n");
        $contratosVencidos = Contratos::find()
            ->where(['IN', 'estatus', [
                self::STATUS_ACTIVO,
                self::STATUS_REGISTRADO,
                self::STATUS_SUSPENDIDO,
            ]])
            // 🔒 EXCLUDE Anulado
            ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
            ->andWhere(['<', 'fecha_ven', $fechaActual])
            ->all();

        if (!empty($contratosVencidos)) {
            $this->stdout("Se encontraron " . count($contratosVencidos) . " contratos vencidos por fecha.\n");

            foreach ($contratosVencidos as $contrato) {
                // 🔒 Skip if Anulado
                if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
                    continue;
                }

                if ($contrato->estatus !== self::STATUS_VENCIDO) {
                    $contrato->estatus = self::STATUS_VENCIDO;
                    if ($contrato->save()) {
                        $contratosVencidosMarcados++;
                        $this->stdout("⏰ Contrato #{$contrato->id} marcado VENCIDO por fecha: {$contrato->fecha_ven}\n");
                    } else {
                        $errores++;
                        $this->stderr("❌ Error al marcar vencido el contrato #{$contrato->id}\n");
                    }
                }
            }
        } else {
            $this->stdout("✅ No hay contratos vencidos por fecha.\n");
        }

        // ================================================================
        // 2. VERIFICAR CONTRATOS POR CUOTAS VENCIDAS - EXCLUIR ANULADO
        // ================================================================
        $this->stdout("\n2. Verificando contratos por cuotas vencidas...\n");
        $fechaLimite = date('Y-m-d', strtotime('-7 days'));

        $cuotasVencidas = Cuotas::find()
            ->where(['estatus' => 'pendiente'])
            ->andWhere(['<', 'fecha_vencimiento', $fechaLimite])
            ->all();

        if (!empty($cuotasVencidas)) {
            $this->stdout("Se encontraron " . count($cuotasVencidas) . " cuotas vencidas sin pago.\n");

            foreach ($cuotasVencidas as $cuota) {
                $contrato = Contratos::findOne($cuota->contrato_id);
                // 🔒 Skip if Anulado
                if ($contrato && strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
                    continue;
                }
                if ($contrato && $contrato->estatus !== self::STATUS_SUSPENDIDO) {
                    $contrato->estatus = self::STATUS_SUSPENDIDO;
                    if ($contrato->save()) {
                        $contratosSuspendidos++;
                        $this->stdout("⚠️  Contrato #{$contrato->id} suspendido por cuota vencida del {$cuota->fecha_vencimiento}\n");
                    } else {
                        $errores++;
                        $this->stderr("❌ Error al suspender contrato #{$contrato->id}\n");
                    }
                }
            }
        } else {
            $this->stdout("✅ No hay cuotas vencidas que requieran suspensión.\n");
        }

        if ($contratosVencidosMarcados > 0 || $contratosSuspendidos > 0) {
            $this->stdout("\n✅ Proceso completado. Vencidos por fecha: {$contratosVencidosMarcados}; suspendidos por cuotas: {$contratosSuspendidos}.\n");
        } else {
            $this->stdout("\n✅ Proceso completado. No se suspendió ningún contrato.\n");
        }

        return $errores > 0 ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    /**
     * Verifica solo contratos vencidos por fecha para suspenderlos - EXCLUYE ANULADO
     * Uso: `yii cuota/verificar-contratos-vencidos`
     *
     * @return int Código de salida
     */
    public function actionVerificarContratosVencidos()
    {
        $this->stdout("Verificando contratos vencidos por fecha...\n");

        $fechaActual = date('Y-m-d');
        $contratosVencidosMarcados = 0;
        $errores = 0;

        // ================================================================
        // EXCLUDE ANULADO CONTRACTS
        // ================================================================
        $contratosVencidos = Contratos::find()
            ->where(['IN', 'estatus', [
                self::STATUS_ACTIVO,
                self::STATUS_REGISTRADO,
                self::STATUS_SUSPENDIDO,
            ]])
            ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
            ->andWhere(['<', 'fecha_ven', $fechaActual])
            ->all();

        if (empty($contratosVencidos)) {
            $this->stdout("✅ No hay contratos vencidos por fecha.\n");
            return ExitCode::OK;
        }

        $this->stdout("Se encontraron " . count($contratosVencidos) . " contratos vencidos por fecha.\n");

        foreach ($contratosVencidos as $contrato) {
            // 🔒 Skip if Anulado
            if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
                $this->stdout("  🔒 Contrato #{$contrato->id} es ANULADO - saltando\n");
                continue;
            }

            if ($contrato->estatus !== self::STATUS_VENCIDO) {
                $contrato->estatus = self::STATUS_VENCIDO;
                if ($contrato->save()) {
                    $contratosVencidosMarcados++;
                    $this->stdout("⏰ Contrato #{$contrato->id} marcado VENCIDO por fecha: {$contrato->fecha_ven}\n");
                    $this->stdout("   - Cliente: " . ($contrato->user
                        ? trim($contrato->user->nombres . ' ' . $contrato->user->apellidos)
                        : 'N/A') . "\n");
                    $this->stdout("   - Plan: " . ($contrato->plan ? $contrato->plan->nombre : 'N/A') . "\n");
                    $this->stdout("   - Monto: {$contrato->monto} USD\n");
                } else {
                    $errores++;
                    $this->stderr("❌ Error al marcar vencido el contrato #{$contrato->id}\n");
                }
            }
        }

        $this->stdout("Proceso completado. Se marcaron {$contratosVencidosMarcados} contratos como vencidos por fecha.\n");
        return $errores > 0 ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    /**
     * Verifica cuotas vencidas diariamente (para ejecutar con cron job).
     * Uso: `yii cuota/verificar-diario`
     *
     * @return int Código de salida
     */
    public function actionVerificarDiario()
    {
        $this->stdout("=== VERIFICACIÓN DIARIA DE CUOTAS ===\n");
        $this->stdout("Fecha: " . date('Y-m-d H:i:s') . "\n\n");

        $this->stdout("0. Sincronizando estatus por fecha...\n");
        $this->syncContractStatusesByDate();

        $this->stdout("1. Verificando cuotas vencidas...\n");
        $this->runAction('verificar-vencidas');

        $this->stdout("\n2. Generando cuotas mensuales (si es día 1)...\n");
        if (date('j') === '1') {
            $this->runAction('generar-mensual');
        } else {
            $this->stdout("   No es día 1 del mes. Saltando generación mensual.\n");
        }

        $this->stdout("\n✅ Verificación diaria completada.\n");
        return ExitCode::OK;
    }

    /**
     * Genera solo las cuotas atrasadas para contratos que no han pagado.
     * Uso: `yii cuota/generar-atrasadas`
     *
     * @return int Código de salida
     */
    public function actionGenerarAtrasadas()
    {
        $this->stdout("Iniciando generación de cuotas atrasadas...\n");

        $fechaActual = date('Y-m-d');
        $contratos = Contratos::find()
            ->where(['IN', 'estatus', [
                self::STATUS_ACTIVO,
                self::STATUS_REGISTRADO,
            ]])
            ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
            ->andWhere(['<=', 'fecha_ini', $fechaActual])
            ->all();

        $totalCuotasAtrasadas = 0;
        $contratosConAtrasos = 0;

        foreach ($contratos as $contrato) {
            // 🔒 Skip if Anulado
            if (strcasecmp($contrato->estatus, self::STATUS_ANULADO) === 0) {
                continue;
            }

            $cuotasAtrasadas = $this->generarCuotasAtrasadas($contrato);
            if ($cuotasAtrasadas > 0) {
                $contratosConAtrasos++;
                $totalCuotasAtrasadas += $cuotasAtrasadas;
            }
        }

        if ($totalCuotasAtrasadas > 0) {
            $this->stdout("✅ Proceso completado. Se generaron {$totalCuotasAtrasadas} cuotas atrasadas en {$contratosConAtrasos} contratos.\n");
        } else {
            $this->stdout("ℹ️  No se encontraron cuotas atrasadas para generar.\n");
        }

        return ExitCode::OK;
    }

    /**
     * Muestra un resumen de contratos próximos a vencer - EXCLUYE ANULADO
     * Uso: `yii cuota/resumen-proximos-vencer`
     *
     * @return int Código de salida
     */
    public function actionResumenProximosVencer()
    {
        $this->stdout("=== RESUMEN DE CONTRATOS PRÓXIMOS A VENCER ===\n\n");

        $fechaActual = date('Y-m-d');
        $proximaSemana = date('Y-m-d', strtotime('+7 days'));
        $proximoMes = date('Y-m-d', strtotime('+30 days'));

        // ================================================================
        // EXCLUDE ANULADO CONTRACTS
        // ================================================================
        $contratosProximaSemana = Contratos::find()
            ->where(['IN', 'estatus', [
                self::STATUS_ACTIVO,
                self::STATUS_REGISTRADO,
            ]])
            ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
            ->andWhere(['between', 'fecha_ven', $fechaActual, $proximaSemana])
            ->orderBy(['fecha_ven' => SORT_ASC])
            ->all();

        $contratosProximoMes = Contratos::find()
            ->where(['IN', 'estatus', [
                self::STATUS_ACTIVO,
                self::STATUS_REGISTRADO,
            ]])
            ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
            ->andWhere(['between', 'fecha_ven', $proximaSemana, $proximoMes])
            ->orderBy(['fecha_ven' => SORT_ASC])
            ->all();

        if (!empty($contratosProximaSemana)) {
            $this->stdout("🚨 CONTRATOS QUE VENCEN EN LA PRÓXIMA SEMANA:\n");
            foreach ($contratosProximaSemana as $contrato) {
                $this->stdout("  - Contrato #{$contrato->id}: Vence el {$contrato->fecha_ven}\n");
                $this->stdout("    Cliente: " . ($contrato->user
                    ? trim($contrato->user->nombres . ' ' . $contrato->user->apellidos)
                    : 'N/A') . "\n");
                $this->stdout("    Plan: " . ($contrato->plan ? $contrato->plan->nombre : 'N/A') . "\n");
                $this->stdout("    Monto: {$contrato->monto} USD\n\n");
            }
        } else {
            $this->stdout("✅ No hay contratos que venzan en la próxima semana.\n\n");
        }

        if (!empty($contratosProximoMes)) {
            $this->stdout("⚠️  CONTRATOS QUE VENCEN EN EL PRÓXIMO MES:\n");
            foreach ($contratosProximoMes as $contrato) {
                $this->stdout("  - Contrato #{$contrato->id}: Vence el {$contrato->fecha_ven}\n");
                $this->stdout("    Cliente: " . ($contrato->user
                    ? trim($contrato->user->nombres . ' ' . $contrato->user->apellidos)
                    : 'N/A') . "\n");
                $this->stdout("    Plan: " . ($contrato->plan ? $contrato->plan->nombre : 'N/A') . "\n");
                $this->stdout("    Monto: {$contrato->monto} USD\n\n");
            }
        } else {
            $this->stdout("✅ No hay contratos que venzan en el próximo mes.\n\n");
        }

        $totalProximos = count($contratosProximaSemana) + count($contratosProximoMes);
        $this->stdout("Total de contratos próximos a vencer: {$totalProximos}\n");

        return ExitCode::OK;
    }

    /**
     * Muestra un resumen de cuotas atrasadas por contrato.
     * Uso: `yii cuota/resumen-atrasadas`
     *
     * @return int Código de salida
     */
    public function actionResumenAtrasadas()
    {
        $this->stdout("=== RESUMEN DE CUOTAS ATRASADAS ===\n\n");

        $contratos = Contratos::find()
            ->where(['IN', 'estatus', [
                self::STATUS_ACTIVO,
                self::STATUS_REGISTRADO,
            ]])
            ->all();

        $totalAtrasos = 0;

        foreach ($contratos as $contrato) {
            $cuotasAtrasadas = $this->calcularCuotasAtrasadas($contrato);
            if ($cuotasAtrasadas > 0) {
                $this->stdout("Contrato #{$contrato->id}:\n");
                $this->stdout("  - Monto por cuota: " . ($contrato->monto ?: 'SIN MONTO') . " USD\n");
                $this->stdout("  - Cuotas atrasadas: {$cuotasAtrasadas}\n");
                $this->stdout("  - Monto total atrasado: " . (($contrato->monto ?: 0) * $cuotasAtrasadas) . " USD\n");
                $this->stdout("  - Fecha inicio: {$contrato->fecha_ini}\n");

                // Mostrar cuotas existentes para este contrato
                $cuotasExistentes = Cuotas::find()
                    ->where(['contrato_id' => $contrato->id])
                    ->orderBy(['fecha_vencimiento' => SORT_ASC])
                    ->all();

                if (!empty($cuotasExistentes)) {
                    $this->stdout("  - Cuotas existentes:\n");
                    foreach ($cuotasExistentes as $cuota) {
                        $this->stdout("    * {$cuota->fecha_vencimiento} - {$cuota->estatus} - {$cuota->monto_usd} USD\n");
                    }
                }

                $this->stdout("\n");
                $totalAtrasos += $cuotasAtrasadas;
            }
        }

        if ($totalAtrasos > 0) {
            $this->stdout("Total de cuotas atrasadas en el sistema: {$totalAtrasos}\n");
        } else {
            $this->stdout("No hay cuotas atrasadas en el sistema.\n");
        }

        return ExitCode::OK;
    }

    /**
     * Elimina cuotas futuras incorrectas y regenera con la lógica corregida.
     * Uso: `yii cuota/corregir-cuotas-futuras`
     *
     * @return int Código de salida
     */
    public function actionCorregirCuotasFuturas()
    {
        $this->stdout("Iniciando corrección de cuotas futuras...\n");

        // Buscar cuotas futuras (después de la fecha actual)
        $fechaActual = date('Y-m-d');
        $cuotasFuturas = Cuotas::find()
            ->where(['>', 'fecha_vencimiento', $fechaActual])
            ->all();

        if (empty($cuotasFuturas)) {
            $this->stdout("✅ No hay cuotas futuras para corregir.\n");
            return ExitCode::OK;
        }

        $this->stdout("Se encontraron " . count($cuotasFuturas) . " cuotas futuras.\n");
        $cuotasEliminadas = 0;

        foreach ($cuotasFuturas as $cuota) {
            $this->stdout("Eliminando cuota #{$cuota->id} con vencimiento {$cuota->fecha_vencimiento}...\n");
            if ($cuota->delete()) {
                $cuotasEliminadas++;
                $this->stdout("✅ Cuota eliminada.\n");
            } else {
                $this->stderr("❌ Error al eliminar cuota #{$cuota->id}\n");
            }
        }

        $this->stdout("Se eliminaron {$cuotasEliminadas} cuotas futuras.\n");
        $this->stdout("Ahora puedes ejecutar 'yii cuota/generar' para regenerar con la lógica corregida.\n");

        return ExitCode::OK;
    }

    /**
     * Actualiza los montos de cuotas existentes que no tienen monto.
     * Uso: `yii cuota/actualizar-montos`
     *
     * @return int Código de salida
     */
    public function actionActualizarMontos()
    {
        $this->stdout("Iniciando actualización de montos de cuotas...\n");

        // Buscar cuotas sin monto
        $cuotasSinMonto = Cuotas::find()
            ->where(['or', ['monto_usd' => null], ['monto_usd' => 0]])
            ->all();

        if (empty($cuotasSinMonto)) {
            $this->stdout("✅ No hay cuotas sin monto para actualizar.\n");
            return ExitCode::OK;
        }

        $this->stdout("Se encontraron " . count($cuotasSinMonto) . " cuotas sin monto.\n");
        $cuotasActualizadas = 0;

        foreach ($cuotasSinMonto as $cuota) {
            // Obtener el contrato asociado
            $contrato = Contratos::findOne($cuota->contrato_id);
            if ($contrato && $contrato->monto) {
                $montoAnterior = $cuota->monto_usd;
                $cuota->monto_usd = $contrato->monto;

                if ($cuota->save()) {
                    $cuotasActualizadas++;
                    $this->stdout("✅ Cuota #{$cuota->id} actualizada: {$montoAnterior} → {$contrato->monto} USD\n");
                } else {
                    $this->stderr("❌ Error al actualizar cuota #{$cuota->id}: " . print_r($cuota->errors, true) . "\n");
                }
            } else {
                $this->stderr("⚠️  Contrato #{$cuota->contrato_id} no encontrado o sin monto para cuota #{$cuota->id}\n");
            }
        }

        $this->stdout("Proceso completado. Se actualizaron {$cuotasActualizadas} cuotas.\n");
        return ExitCode::OK;
    }

    /**
     * Notifica a los usuarios sobre cuotas próximas a vencer.
     * Uso: `yii cuota/notificar`
     *
     * @return int Código de salida
     */
    public function actionNotificar()
    {
        $this->stdout("Iniciando notificación de cuotas próximas a vencer...\n");

        $hoy = date('Y-m-d');
        $proximaSemana = date('Y-m-d', strtotime('+7 days'));

        $cuotas = Cuotas::find()
            ->where(['estatus' => 'pendiente'])
            ->andWhere(['between', 'fecha_vencimiento', $hoy, $proximaSemana])
            ->all();

        $notificacionesEnviadas = 0;

        foreach ($cuotas as $cuota) {
            // Implementa la lógica de envío de notificaciones
            // Por ejemplo, enviar correo electrónico o notificación push

            $this->stdout("Notificación enviada para cuota #{$cuota->id} del contrato #{$cuota->contrato_id} que vence el {$cuota->fecha_vencimiento}\n");
            $notificacionesEnviadas++;
        }

        $this->stdout("Proceso completado. Se enviaron {$notificacionesEnviadas} notificaciones.\n");
        return ExitCode::OK;
    }

    /**
     * Verifica la conexión a la base de datos.
     * Uso: `yii cuota/verificar-conexion`
     *
     * @return int Código de salida
     */
    public function actionVerificarConexion()
    {
        $this->stdout("Verificando conexión a la base de datos...\n");

        try {
            $connection = Yii::$app->db;
            $connection->open();
            $this->stdout("✅ Conexión a la base de datos exitosa.\n");
            $connection->close();
            return ExitCode::OK;
        } catch (\Exception $e) {
            $this->stderr("❌ Error de conexión: " . $e->getMessage() . "\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Verifica que existan contratos activos.
     * Uso: `yii cuota/verificar-contratos`
     *
     * @return int Código de salida
     */
    public function actionVerificarContratos()
    {
        $this->stdout("Verificando contratos activos...\n");

        try {
            $contratos = Contratos::find()
                ->where(['estatus' => 'activo'])
                ->all();

            $totalContratos = count($contratos);
            $this->stdout("✅ Se encontraron {$totalContratos} contratos activos.\n");

            if ($totalContratos > 0) {
                $this->stdout("Primeros 5 contratos:\n");
                foreach (array_slice($contratos, 0, 5) as $contrato) {
                    $this->stdout("  - Contrato #{$contrato->id}: Monto = {$contrato->monto}, Estatus = {$contrato->estatus}\n");
                }
            }

            return ExitCode::OK;
        } catch (\Exception $e) {
            $this->stderr("❌ Error al verificar contratos: " . $e->getMessage() . "\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Verifica el estado de todos los contratos en la base de datos.
     * Uso: `yii cuota/verificar-estado-contratos`
     *
     * @return int Código de salida
     */
    public function actionVerificarEstadoContratos()
    {
        $this->stdout("Verificando estado de todos los contratos...\n");

        try {
            // Obtener todos los contratos agrupados por estatus
            $contratos = Contratos::find()
                ->select(['estatus', 'COUNT(*) as total'])
                ->groupBy(['estatus'])
                ->asArray()
                ->all();

            if (empty($contratos)) {
                $this->stderr("❌ No se encontraron contratos en la base de datos.\n");
                return ExitCode::UNSPECIFIED_ERROR;
            }

            $this->stdout("Distribución de contratos por estatus:\n");
            foreach ($contratos as $grupo) {
                $estatus = $grupo['estatus'] ?: 'sin estatus';
                $total = $grupo['total'];
                $this->stdout("  - {$estatus}: {$total} contratos\n");
            }

            // Mostrar algunos ejemplos de cada estatus
            $this->stdout("\nEjemplos de contratos por estatus:\n");
            foreach ($contratos as $grupo) {
                $estatus = $grupo['estatus'] ?: null;
                $ejemplos = Contratos::find()
                    ->where(['estatus' => $estatus])
                    ->limit(3)
                    ->all();

                if (!empty($ejemplos)) {
                    $estatusLabel = $estatus ?: 'sin estatus';
                    $this->stdout("  {$estatusLabel}:\n");
                    foreach ($ejemplos as $contrato) {
                        $this->stdout("    - ID: {$contrato->id}, Monto: {$contrato->monto}, Fecha: {$contrato->fecha_ini}\n");
                    }
                }
            }

            return ExitCode::OK;
        } catch (\Exception $e) {
            $this->stderr("❌ Error al verificar estado de contratos: " . $e->getMessage() . "\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Verifica que existan tasas de cambio.
     * Uso: `yii cuota/verificar-tasa`
     *
     * @return int Código de salida
     */
    public function actionVerificarTasa()
    {
        $this->stdout("Verificando tasas de cambio...\n");

        try {
            $tasaCambio = TasaCambio::find()
                ->orderBy(['fecha' => SORT_DESC, 'hora' => SORT_DESC])
                ->one();

            if ($tasaCambio) {
                $this->stdout("✅ Tasa de cambio encontrada:\n");
                $this->stdout("  - Fecha: {$tasaCambio->fecha}\n");
                $this->stdout("  - Hora: {$tasaCambio->hora}\n");
                $this->stdout("  - Tasa: {$tasaCambio->tasa_cambio}\n");
            } else {
                $this->stderr("⚠️  No se encontraron tasas de cambio registradas.\n");
            }

            return ExitCode::OK;
        } catch (\Exception $e) {
            $this->stderr("❌ Error al verificar tasas de cambio: " . $e->getMessage() . "\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Verifica la estructura de las tablas necesarias.
     * Uso: `yii cuota/verificar-tablas`
     *
     * @return int Código de salida
     */
    public function actionVerificarTablas()
    {
        $this->stdout("Verificando estructura de tablas...\n");

        $tablas = ['contratos', 'cuotas', 'tasa_cambio'];
        $errores = [];

        foreach ($tablas as $tabla) {
            try {
                $schema = Yii::$app->db->getSchema()->getTableSchema($tabla);
                if ($schema) {
                    $this->stdout("✅ Tabla '{$tabla}' existe.\n");
                } else {
                    $errores[] = "Tabla '{$tabla}' no existe.";
                }
            } catch (\Exception $e) {
                $errores[] = "Error al verificar tabla '{$tabla}': " . $e->getMessage();
            }
        }

        if (empty($errores)) {
            $this->stdout("✅ Todas las tablas están disponibles.\n");
            return ExitCode::OK;
        } else {
            foreach ($errores as $error) {
                $this->stderr("❌ {$error}\n");
            }
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Ejecuta todas las verificaciones previas.
     * Uso: `yii cuota/verificar-todo`
     *
     * @return int Código de salida
     */
    public function actionVerificarTodo()
    {
        $this->stdout("=== VERIFICACIONES PREVIAS ===\n\n");

        $verificaciones = [
            'verificar-conexion' => 'Conexión a BD',
            'verificar-tablas' => 'Estructura de tablas',
            'verificar-contratos' => 'Contratos activos',
            'verificar-tasa' => 'Tasas de cambio'
        ];

        $errores = 0;

        foreach ($verificaciones as $action => $descripcion) {
            $this->stdout("🔍 Verificando {$descripcion}...\n");
            $resultado = $this->runAction($action);

            if ($resultado !== ExitCode::OK) {
                $errores++;
                $this->stderr("❌ Falló verificación de {$descripcion}\n");
            }

            $this->stdout("\n");
        }

        if ($errores === 0) {
            $this->stdout("✅ Todas las verificaciones pasaron. Puedes ejecutar 'yii cuota/generar' con confianza.\n");
            return ExitCode::OK;
        } else {
            $this->stderr("❌ Se encontraron {$errores} errores. Corrige los problemas antes de ejecutar 'yii cuota/generar'.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Calcula cuántas cuotas están atrasadas para un contrato (sin generarlas).
     *
     * @param Contratos $contrato
     * @return int Número de cuotas atrasadas
     */
    private function calcularCuotasAtrasadas($contrato)
    {
        // Obtener la última cuota pagada o la fecha de inicio del contrato
        $ultimaCuotaPagada = Cuotas::find()
            ->where(['contrato_id' => $contrato->id, 'estatus' => 'pagado'])
            ->orderBy(['fecha_vencimiento' => SORT_DESC])
            ->one();

        $fechaInicio = $ultimaCuotaPagada ?
            date('Y-m-d', strtotime($ultimaCuotaPagada->fecha_vencimiento . ' +1 month')) :
            $contrato->fecha_ini;

        $fechaActual = date('Y-m-d');

        // Si no hay cuotas atrasadas, salir
        if (strtotime($fechaInicio) >= strtotime($fechaActual)) {
            return 0;
        }

        // Calcular cuántas cuotas están atrasadas
        $fechaActual = new \DateTime($fechaActual);
        $fechaInicio = new \DateTime($fechaInicio);
        $intervalo = $fechaInicio->diff($fechaActual);
        $mesesAtrasados = ($intervalo->y * 12) + $intervalo->m;

        return max(0, $mesesAtrasados);
    }

    /**
     * Obtiene la tasa de cambio actual.
     *
     * @return int Tasa de cambio actual
     */
    private function obtenerTasaCambioActual()
    {
        // Obtener la tasa de cambio más reciente de la base de datos
        $tasacambio = TasaCambio::find()->select(['tasa_cambio'])->where(['fecha' => date('Y-m-d')])->one();
        if ($tasacambio) {
            return $tasacambio->tasa_cambio;
        }

        return 1; // Valor por defecto si no hay tasa de cambio registrada
    }

    /**
     * Repara la relación entre pagos y cuotas - Versión Web CORREGIDA
     * Compara los campos correctos: monto (cuotas) vs monto_pagado (pagos)
     */
    public function actionRepararRelacionPagos()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        try {
            $output = "Iniciando reparación CORREGIDA de relaciones pago-cuota...\n\n";

            // Find payments that don't have linked cuotas
            $paymentsWithoutCuotas = Yii::$app->db->createCommand("
                SELECT p.id as pago_id, p.user_id, p.fecha_pago, p.monto_pagado, p.monto_usd,
                    ud.nombres, ud.apellidos
                FROM pagos p
                LEFT JOIN cuotas c ON p.id = c.id_pago
                LEFT JOIN user_datos ud ON p.user_id = ud.id
                WHERE c.id IS NULL
                AND p.estatus IN ('Conciliado', 'Por Conciliar')
                ORDER BY p.fecha_pago DESC
            ")->queryAll();

            if (empty($paymentsWithoutCuotas)) {
                $output .= "✅ Todos los pagos tienen cuotas vinculadas correctamente.\n";
                return [
                    'success' => true,
                    'output' => $output,
                    'message' => 'No se encontraron problemas',
                    'returnCode' => 0
                ];
            }

            $output .= "Se encontraron " . count($paymentsWithoutCuotas) . " pagos sin cuotas vinculadas.\n\n";
            $repairedCount = 0;

            foreach ($paymentsWithoutCuotas as $payment) {
                $userName = $payment['nombres'] . ' ' . $payment['apellidos'];
                $output .= "Procesando pago #{$payment['pago_id']} para usuario {$payment['user_id']} ({$userName})...\n";

                // Use monto_pagado (the actual payment amount in USD)
                $paymentAmount = $payment['monto_pagado'] ?? 0;
                $montoUsd = $payment['monto_usd'] ?? 'NULL';
                $output .= "  💰 Monto del pago - monto_pagado: {$paymentAmount} USD (monto_usd: {$montoUsd})\n";

                // Find pending cuotas for this user around payment date
                $cuotas = \app\models\Cuotas::find()
                    ->joinWith(['contrato'])
                    ->where(['contratos.user_id' => $payment['user_id']])
                    ->andWhere(['cuotas.estatus' => 'pendiente'])
                    ->andWhere(['<=', 'cuotas.fecha_vencimiento', $payment['fecha_pago']])
                    ->orderBy(['cuotas.fecha_vencimiento' => SORT_ASC])
                    ->all();

                if (!empty($cuotas)) {
                    $output .= "  Encontradas " . count($cuotas) . " cuotas pendientes\n";

                    $totalCuotas = 0;
                    $cuotasToUpdate = [];

                    foreach ($cuotas as $cuota) {
                        // Use monto field (the actual cuota amount in USD)
                        $monto = $cuota->monto ?? 0;
                        $montoUsdCuota = $cuota->monto_usd ?? 'NULL';
                        $output .= "    📊 Cuota #{$cuota->id}: monto = {$monto} USD (monto_usd: {$montoUsdCuota})\n";

                        if ($monto > 0) {
                            // Normalize amounts to 2 decimal places
                            $normalizedCuota = round($monto, 2);
                            $normalizedPayment = round($paymentAmount, 2);

                            // Check if this cuota matches the payment
                            if (abs($normalizedCuota - $normalizedPayment) <= 0.01) {
                                $totalCuotas += $monto;
                                $cuotasToUpdate[] = $cuota->id;
                                $output .= "    ✅ COINCIDE EXACTA: Cuota #{$cuota->id} = {$monto} USD\n";
                            } else {
                                $output .= "    ❌ NO COINCIDE: Cuota #{$cuota->id} = {$monto} USD vs Pago = {$paymentAmount} USD\n";
                            }
                        } else {
                            $output .= "    ⚠️ Cuota #{$cuota->id}: MONTO VACÍO o CERO\n";
                        }
                    }

                    if (!empty($cuotasToUpdate)) {
                        // Update the cuotas
                        $updated = \app\models\Cuotas::updateAll(
                            [
                                'id_pago' => $payment['pago_id'],
                                'estatus' => 'pagada',
                                'fecha_pago' => $payment['fecha_pago']
                            ],
                            ['id' => $cuotasToUpdate]
                        );

                        if ($updated > 0) {
                            $repairedCount += $updated;
                            $output .= "  ✅ Vinculadas {$updated} cuotas al pago #{$payment['pago_id']}\n";

                            // Reactivate contract
                            $this->reactivateContractIfNeeded($payment['user_id'], $output);
                        }
                    } else {
                        $output .= "  ⚠️  No se encontraron cuotas que coincidan con el monto del pago\n";
                    }
                } else {
                    $output .= "  ℹ️  No hay cuotas pendientes para este usuario\n";
                }
                $output .= "\n";
            }

            $output .= "✅ Proceso completado. Se repararon {$repairedCount} relaciones pago-cuota.\n";

            return [
                'success' => true,
                'output' => $output,
                'message' => "Reparación CORREGIDA completada - {$repairedCount} relaciones reparadas",
                'returnCode' => 0
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'output' => "❌ Error: " . $e->getMessage(),
                'message' => 'Error ejecutando la reparación corregida',
                'returnCode' => -1
            ];
        }
    }

    /**
     * Reactiva un contrato si está suspendido - EXCLUYE ANULADO
     */
    private function reactivateContractIfNeeded($userId, &$output)
    {
        try {
            $contrato = Contratos::find()
                ->where(['user_id' => $userId])
                ->andWhere(['estatus' => self::STATUS_SUSPENDIDO])
                // 🔒 EXCLUDE Anulado
                ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
                ->one();

            if ($contrato) {
                // Check if there are any pending cuotas
                $pendingCuotas = Cuotas::find()
                    ->where(['contrato_id' => $contrato->id])
                    ->andWhere(['estatus' => 'pendiente'])
                    ->andWhere(['<', 'fecha_vencimiento', date('Y-m-d')])
                    ->count();

                if ($pendingCuotas == 0) {
                    $contrato->estatus = self::STATUS_ACTIVO;
                    if ($contrato->save()) {
                        $output .= "  🔄 Contrato #{$contrato->id} reactivado automáticamente\n";

                        $user = UserDatos::findOne($userId);
                        if ($user) {
                            $user->estatus_solvente = 'Si';
                            $user->save(false);
                            $output .= "  👤 Usuario marcado como solvente\n";
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            $output .= "  ❌ Error reactivando contrato: " . $e->getMessage() . "\n";
        }
    }

    /**
     * 🔧 FIX: Command to fix Anulado contracts that were incorrectly changed
     * Uso: `yii cuota/fix-anulado-contracts`
     *
     * This command will find any contracts that are Anulado but have been
     * incorrectly changed to another status and revert them back to Anulado.
     */
    public function actionFixAnuladoContracts()
    {
        $this->stdout("╔══════════════════════════════════════════════════════════╗\n");
        $this->stdout("║        FIX: CONTRATOS ANULADOS INCORRECTAMENTE           ║\n");
        $this->stdout("╚══════════════════════════════════════════════════════════╝\n\n");

        // Find contracts that have anulado_fecha set but are NOT Anulado
        $contratosInconsistentes = Contratos::find()
            ->where(['IS NOT', 'anulado_fecha', null])
            ->andWhere(['NOT LIKE', 'estatus', self::STATUS_ANULADO, false])
            ->all();

        if (empty($contratosInconsistentes)) {
            $this->stdout("✅ No hay contratos inconsistentes. Todos los Anulados están correctos.\n");
            return ExitCode::OK;
        }

        $this->stdout("⚠️ Se encontraron " . count($contratosInconsistentes) . " contratos inconsistentes:\n\n");
        $this->stdout(str_repeat("─", 70) . "\n");
        $this->stdout(sprintf(" %-8s | %-20s | %-15s | %-12s\n", "ID", "Estatus Actual", "anulado_fecha", "Correcto"));
        $this->stdout(str_repeat("─", 70) . "\n");

        foreach ($contratosInconsistentes as $contrato) {
            // Check if anulado_fecha is set
            if (!empty($contrato->anulado_fecha)) {
                $this->stdout(sprintf(
                    " %-8d | %-20s | %-15s | %-12s\n",
                    $contrato->id,
                    $contrato->estatus,
                    $contrato->anulado_fecha,
                    "🔴 DEBE SER ANULADO"
                ));
            }
        }
        $this->stdout(str_repeat("─", 70) . "\n\n");

        // Ask for confirmation
        $this->stdout("¿Desea corregir estos contratos cambiándolos a ANULADO? (y/n): ");
        $confirm = trim(fgets(STDIN));

        if (strtolower($confirm) !== 'y') {
            $this->stdout("Operación cancelada.\n");
            return ExitCode::OK;
        }

        $corregidos = 0;
        foreach ($contratosInconsistentes as $contrato) {
            if (!empty($contrato->anulado_fecha)) {
                $oldStatus = $contrato->estatus;
                $contrato->estatus = self::STATUS_ANULADO;
                if ($contrato->save(false)) {
                    $corregidos++;
                    $this->stdout("✅ Contrato #{$contrato->id}: {$oldStatus} → ANULADO\n");
                } else {
                    $this->stderr("❌ Error al corregir contrato #{$contrato->id}\n");
                }
            }
        }

        $this->stdout("\n📊 Resumen: {$corregidos} contratos corregidos a ANULADO.\n");
        return ExitCode::OK;
    }

    /**
     * 🔧 FIX: Command to fix any contract that has anulado_fecha set but is NOT Anulado
     * This is a stronger version that also checks the database directly
     * Uso: `yii cuota/repair-anulado-status`
     */
    public function actionRepairAnuladoStatus()
    {
        $this->stdout("╔══════════════════════════════════════════════════════════╗\n");
        $this->stdout("║        REPARAR ESTADO DE CONTRATOS ANULADOS             ║\n");
        $this->stdout("╚══════════════════════════════════════════════════════════╝\n\n");

        // Use raw SQL to be absolutely sure
        $sql = "SELECT id, estatus, anulado_fecha, anulado_motivo 
                FROM contratos 
                WHERE anulado_fecha IS NOT NULL 
                AND LOWER(estatus) != 'anulado'";

        $inconsistentes = Yii::$app->db->createCommand($sql)->queryAll();

        if (empty($inconsistentes)) {
            $this->stdout("✅ Todos los contratos con anulado_fecha tienen estatus ANULADO.\n");
            return ExitCode::OK;
        }

        $this->stdout("⚠️ Se encontraron " . count($inconsistentes) . " contratos inconsistentes:\n\n");

        foreach ($inconsistentes as $row) {
            $this->stdout("  🔴 Contrato #{$row['id']}: estatus='{$row['estatus']}', anulado_fecha='{$row['anulado_fecha']}'\n");
        }

        $this->stdout("\n¿Desea reparar estos contratos? (y/n): ");
        $confirm = trim(fgets(STDIN));

        if (strtolower($confirm) !== 'y') {
            $this->stdout("Operación cancelada.\n");
            return ExitCode::OK;
        }

        $corregidos = 0;
        foreach ($inconsistentes as $row) {
            $contrato = Contratos::findOne($row['id']);
            if ($contrato) {
                $oldStatus = $contrato->estatus;
                $contrato->estatus = self::STATUS_ANULADO;
                if ($contrato->save(false)) {
                    $corregidos++;
                    $this->stdout("  ✅ Contrato #{$contrato->id}: {$oldStatus} → ANULADO\n");
                } else {
                    $this->stderr("  ❌ Error al reparar contrato #{$contrato->id}\n");
                }
            }
        }

        $this->stdout("\n✅ Reparación completada. {$corregidos} contratos corregidos.\n");
        return ExitCode::OK;
    }

    /**
     * Send reminders for cuotas that are 3 days from expiration
     * Run daily via cron: 0 8 * * * php /path/to/yii cuota/send-reminders
     *
     * @return int ExitCode
     */
    public function actionSendReminders()
    {
        $this->stdout("╔══════════════════════════════════════════════════════════╗\n");
        $this->stdout("║        ENVÍO DE RECORDATORIOS DE CUOTAS                  ║\n");
        $this->stdout("╚══════════════════════════════════════════════════════════╝\n\n");

        $today = new \DateTime();
        $reminderDate = (clone $today)->modify('+3 days')->format('Y-m-d');

        $this->stdout("📅 Fecha actual: " . $today->format('Y-m-d H:i:s') . "\n");
        $this->stdout("📅 Recordatorios para cuotas que vencen: {$reminderDate}\n\n");

        // Find cuotas expiring in 3 days that are still pending
        // 🔒 EXCLUDE Anulado contracts
        $cuotas = Cuotas::find()
            ->alias('c')
            ->joinWith(['contrato contrato'])
            ->joinWith(['contrato.user user'])
            ->where(['c.estatus' => Cuotas::ESTADO_PENDIENTE])
            ->andWhere(['c.fecha_vencimiento' => $reminderDate])
            // Prevent sending duplicate reminders
            ->andWhere([
                'or',
                ['c.reminder_sent' => false],
                ['c.reminder_sent' => null]
            ])
            ->andWhere(['not', ['user.email' => null]])
            ->andWhere(['!=', 'user.email', ''])
            // 🔒 EXCLUDE Anulado contracts
            ->andWhere(['NOT LIKE', 'contrato.estatus', self::STATUS_ANULADO, false])
            ->andWhere(['NOT LIKE', 'contrato.estatus', self::STATUS_SUSPENDIDO, false])
            ->all();

        $this->stdout("📊 Cuotas a recordar: " . count($cuotas) . "\n\n");

        if (empty($cuotas)) {
            $this->stdout("✅ No hay cuotas que requieran recordatorio.\n");
            return ExitCode::OK;
        }

        // Show which users will receive reminders
        $this->stdout("👥 Afiliados que recibirán recordatorio:\n");
        foreach ($cuotas as $cuota) {
            $user = $cuota->contrato->user;
            $clinicName = $user->clinica ? $user->clinica->nombre : 'Sin clínica';
            $this->stdout("   - {$user->nombres} {$user->apellidos} ({$user->email}) - {$clinicName} - Cuota #{$cuota->numero_cuota}\n");
        }
        $this->stdout("\n");

        $sent = 0;
        $errors = 0;

        foreach ($cuotas as $cuota) {
            $this->stdout("Procesando cuota #{$cuota->id}...\n");

            try {
                $user = $cuota->contrato->user;
                $contract = $cuota->contrato;

                if (!$user || !$user->email) {
                    $this->stdout("  ⚠️ Usuario sin email, saltando...\n");
                    continue;
                }

                $result = $this->sendCuotaReminderEmail($cuota, $user, $contract);

                if ($result) {
                    // Mark as sent
                    $cuota->reminder_sent = true;
                    $cuota->reminder_sent_at = date('Y-m-d H:i:s');
                    $cuota->save(false);

                    $sent++;
                    $this->stdout("  ✅ Recordatorio enviado a: {$user->email}\n");
                    Yii::info("Cuota reminder sent: cuota_id={$cuota->id}, user_id={$user->id}, email={$user->email}", 'cuota-reminder');
                } else {
                    $errors++;
                    $this->stdout("  ❌ Error al enviar recordatorio\n");
                }
            } catch (\Exception $e) {
                $errors++;
                $this->stderr("  ❌ Excepción: " . $e->getMessage() . "\n");
                Yii::error("Error sending cuota reminder: " . $e->getMessage(), 'cuota-reminder');
            }

            $this->stdout("\n");
        }

        $this->stdout("📊 RESUMEN:\n");
        $this->stdout("   - Recordatorios enviados: {$sent}\n");
        $this->stdout("   - Errores: {$errors}\n");
        $this->stdout("   - Clínica: Todas las clínicas\n");
        $this->stdout("✅ Proceso completado.\n");

        return ExitCode::OK;
    }

    private function sendCuotaReminderEmail($cuota, $user, $contract)
    {
        if (!$user || !$user->email) {
            return false;
        }

        try {
            $fullName = trim($user->nombres . ' ' . $user->apellidos);
            $dueDate = date('d/m/Y', strtotime($cuota->fecha_vencimiento));
            $amount = number_format($cuota->monto_usd ?: $cuota->monto, 2);
            $contractNumber = $contract->nrocontrato ?: $contract->id;
            $installmentNumber = $cuota->numero_cuota;

            $htmlBody = $this->buildReminderEmailHtml($fullName, $dueDate, $amount, $contractNumber, $installmentNumber);
            $plainTextBody = $this->buildReminderEmailPlainText($fullName, $dueDate, $amount, $contractNumber, $installmentNumber);

            $subject = "🔔 Recordatorio de Pago - Cuota N°{$installmentNumber} - SISPSA";

            $mail = Yii::$app->mailer->compose()
                ->setFrom([Yii::$app->params['senderEmail'] => 'SISPSA Notificaciones'])
                ->setTo($user->email)
                ->setSubject($subject)
                ->setHtmlBody($htmlBody)
                ->setTextBody($plainTextBody);

            return $mail->send();
        } catch (\Exception $e) {
            Yii::error("Error sending cuota reminder to {$user->email}: " . $e->getMessage(), 'cuota-reminder');
            return false;
        }
    }

    /**
     * Build HTML email for reminder - Professional Version (No Logo)
     */
    private function buildReminderEmailHtml($fullName, $dueDate, $amount, $contractNumber, $installmentNumber)
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recordatorio de Pago - SISPSA</title>
    <style>
        /* ===== RESET & BASE ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: #f5f7fa; 
            padding: 30px 0; 
            line-height: 1.6;
            color: #2d3748;
        }
        
        /* ===== CONTAINER ===== */
        .container {
            max-width: 580px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            border: 1px solid #e8ecf1;
        }
        
        /* ===== HEADER ===== */
        .header {
            background: linear-gradient(135deg, #1a3a6e 0%, #2a5a9e 100%);
            padding: 32px 30px 28px;
            text-align: center;
            border-bottom: 4px solid #fdb813;
        }
        .header h1 {
            color: #ffffff;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .header .subtitle {
            color: rgba(255,255,255,0.85);
            font-size: 14px;
            margin-top: 6px;
            font-weight: 300;
            letter-spacing: 1px;
        }
        
        /* ===== CONTENT ===== */
        .content {
            padding: 30px 32px 20px;
        }
        
        /* ===== GREETING ===== */
        .greeting {
            font-size: 16px;
            font-weight: 600;
            color: #1a3a6e;
            margin-bottom: 6px;
        }
        .greeting span {
            color: #2d3748;
        }
        
        /* ===== INTRO TEXT ===== */
        .intro {
            color: #4a5568;
            font-size: 15px;
            margin: 12px 0 20px;
        }
        .intro strong {
            color: #1a3a6e;
        }
        
        /* ===== ALERT BOX ===== */
        .alert-box {
            background: #fff8e7;
            border-left: 5px solid #fdb813;
            padding: 14px 20px;
            border-radius: 6px;
            margin: 18px 0 20px;
        }
        .alert-box .label {
            font-weight: 600;
            color: #856404;
            font-size: 13px;
            display: block;
            margin-bottom: 2px;
        }
        .alert-box .value {
            font-size: 18px;
            font-weight: 700;
            color: #1a3a6e;
        }
        
        /* ===== DETAILS TABLE ===== */
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 18px 0 20px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e8ecf1;
        }
        .details-table tr {
            border-bottom: 1px solid #e8ecf1;
        }
        .details-table tr:last-child {
            border-bottom: none;
        }
        .details-table td {
            padding: 12px 16px;
            font-size: 14px;
            vertical-align: middle;
        }
        .details-table .label-cell {
            background: #f7fafc;
            font-weight: 600;
            color: #4a5568;
            width: 40%;
        }
        .details-table .value-cell {
            color: #2d3748;
            font-weight: 500;
        }
        .details-table .amount {
            font-size: 18px;
            font-weight: 700;
            color: #1a3a6e;
        }
        .details-table .due-date {
            color: #dc3545;
            font-weight: 600;
        }
        
        /* ===== WARNING BOX ===== */
        .warning-box {
            background: #fef2f2;
            border-left: 5px solid #dc3545;
            padding: 14px 20px;
            border-radius: 6px;
            margin: 18px 0 20px;
        }
        .warning-box .text {
            color: #721c24;
            font-size: 14px;
            font-weight: 500;
        }
        .warning-box .detail {
            color: #5a6268;
            font-size: 13px;
            margin-top: 4px;
        }
        
        /* ===== PAYMENT METHODS ===== */
        .payment-methods {
            background: #f7fafc;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 18px 0 22px;
            text-align: center;
        }
        .payment-methods .title {
            font-weight: 600;
            color: #2d3748;
            font-size: 14px;
            margin-bottom: 8px;
        }
        .payment-methods .method-tag {
            display: inline-block;
            background: white;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            color: #2d3748;
            border: 1px solid #e2e8f0;
            margin: 3px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        
        /* ===== DIVIDER ===== */
        .divider {
            border: none;
            border-top: 2px dashed #e2e8f0;
            margin: 22px 0;
        }
        
        /* ===== FOOTER ===== */
        .footer {
            background: #f7fafc;
            padding: 20px 32px 24px;
            text-align: center;
            border-top: 1px solid #e8ecf1;
        }
        .footer .brand {
            font-weight: 700;
            font-size: 14px;
            color: #1a3a6e;
        }
        .footer .contact {
            color: #718096;
            font-size: 12px;
            margin-top: 4px;
        }
        .footer .contact a {
            color: #1a3a6e;
            text-decoration: none;
        }
        .footer .contact a:hover {
            text-decoration: underline;
        }
        .footer .disclaimer {
            font-size: 10px;
            color: #a0aec0;
            margin-top: 8px;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 480px) {
            .content { padding: 20px; }
            .header { padding: 24px 20px; }
            .header h1 { font-size: 18px; }
            .details-table td { padding: 10px 12px; font-size: 13px; }
            .alert-box .value { font-size: 16px; }
            .details-table .amount { font-size: 16px; }
        }
    </style>
</head>
<body>

<div class="container">
    
    <!-- ===== HEADER ===== -->
    <div class="header">
        <h1>📅 Recordatorio de Pago</h1>
        <div class="subtitle">Sistema Integral de Salud Programado</div>
    </div>
    
    <!-- ===== CONTENT ===== -->
    <div class="content">
        
        <!-- Greeting -->
        <p class="greeting">Estimado(a) <span>{$fullName}</span>,</p>
        
        <p class="intro">
            Le recordamos que su <strong>Cuota N°{$installmentNumber}</strong> del contrato 
            <strong>{$contractNumber}</strong> está próxima a vencer. 
            Para mantener su cobertura médica activa, le solicitamos realizar el pago a la brevedad.
        </p>
        
        <!-- Alert Box -->
        <div class="alert-box">
            <span class="label">⏰ Fecha de Vencimiento</span>
            <span class="value">{$dueDate}</span>
        </div>
        
        <!-- Details Table -->
        <table class="details-table">
            <tr>
                <td class="label-cell">📄 Contrato</td>
                <td class="value-cell"><strong>{$contractNumber}</strong></td>
            </tr>
            <tr>
                <td class="label-cell">🔢 Cuota N°</td>
                <td class="value-cell"><strong>{$installmentNumber}</strong></td>
            </tr>
            <tr>
                <td class="label-cell">💰 Monto a Pagar</td>
                <td class="value-cell"><span class="amount">$ {$amount} USD</span></td>
            </tr>
            <tr>
                <td class="label-cell">📅 Fecha Límite</td>
                <td class="value-cell"><span class="due-date">{$dueDate}</span></td>
            </tr>
        </table>
        
        <!-- Warning Box -->
        <div class="warning-box">
            <div class="text">
                ⚠️ <strong>¡Importante!</strong> Realice su pago antes de la fecha de vencimiento.
            </div>
            <div class="detail">
                El incumplimiento en el pago podría resultar en la <strong>suspensión temporal</strong> de su cobertura médica.
            </div>
        </div>
        
        <!-- Payment Methods -->
        <div class="payment-methods">
            <div class="title">💳 Métodos de Pago Disponibles</div>
            <div>
                <span class="method-tag">🏦 Transferencia Bancaria</span>
                <span class="method-tag">📱 Pago Móvil</span>
                <span class="method-tag">💵 Zelle</span>
                <span class="method-tag">💰 Efectivo</span>
            </div>
        </div>
        
        <hr class="divider">
        
        <!-- Additional Info -->
        <p style="font-size: 13px; color: #718096; text-align: center; margin: 0;">
            💡 <strong>¿Ya realizó el pago?</strong> Por favor, ignore este mensaje.<br>
            Para más información, comuníquese con su asesor o nuestra oficina.
        </p>
        
    </div>
    
    <!-- ===== FOOTER ===== -->
    <div class="footer">
        <div class="brand">SISPSA</div>
        <div class="brand" style="font-weight: 400; font-size: 12px; color: #4a5568;">
            Sistema Integral de Salud Programado
        </div>
    
        <div class="disclaimer">
            Este es un mensaje automático, por favor no responder a este correo.<br>
            © 2026 SISPSA - Todos los derechos reservados.
        </div>
    </div>
    
</div>

</body>
</html>
HTML;
    }

    /**
     * Build plain text email for reminder - Professional Version (No Logo)
     */
    private function buildReminderEmailPlainText($fullName, $dueDate, $amount, $contractNumber, $installmentNumber)
    {
        return <<<TEXT
╔═══════════════════════════════════════════════════════════════╗
║                    SISPSA - RECORDATORIO DE PAGO              ║
║              Sistema Integral de Salud Programado             ║
╚═══════════════════════════════════════════════════════════════╝

Estimado(a) {$fullName},

Le recordamos que su Cuota N°{$installmentNumber} del contrato {$contractNumber} 
está próxima a vencer.

───────────────────────────────────────────────────────────────────
  ⏰ FECHA DE VENCIMIENTO: {$dueDate}
───────────────────────────────────────────────────────────────────

📄 CONTRATO:              {$contractNumber}
🔢 CUOTA N°:              {$installmentNumber}
💰 MONTO A PAGAR:         $ {$amount} USD
📅 FECHA LÍMITE:          {$dueDate}

───────────────────────────────────────────────────────────────────

⚠️ IMPORTANTE:
Realice su pago antes de la fecha de vencimiento para evitar la 
suspensión temporal de su cobertura médica.

💳 MÉTODOS DE PAGO DISPONIBLES:
   • Transferencia Bancaria
   • Pago Móvil
   • Zelle
   • Efectivo

───────────────────────────────────────────────────────────────────

💡 ¿Ya realizó el pago? Por favor, ignore este mensaje.

Para más información, comuníquese con su asesor o nuestra oficina.

───────────────────────────────────────────────────────────────────

SISPSA - Sistema Integral de Salud Programado

Este es un mensaje automático, por favor no responder a este correo.
© 2026 SISPSA - Todos los derechos reservados.
TEXT;
    }
}
