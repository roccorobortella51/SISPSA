<?php

namespace app\models;

use Yii;
use yii\helpers\Html;

/**
 * This is the model class for table "contratos".
 *
 * @property int $id
 * @property string $created_at
 * @property int|null $plan_id
 * @property int|null $ente_id
 * @property int|null $clinica_id
 * @property string|null $fecha_ini
 * @property string|null $fecha_ven
 * @property float|null $monto
 * @property string|null $estatus
 * @property string|null $nrocontrato
 * @property string|null $frecuencia_pago
 * @property string|null $sucursal
 * @property string|null $moneda
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property int|null $anulado_por
 * @property string|null $anulado_fecha
 * @property string|null $anulado_motivo
 * @property int|null $user_id
 * @property string|null $pdf
 *
 * @property RmClinica $clinica
 * @property Planes $plan
 * @property Recibos[] $recibos
 * @property UserDatos $user
 * @property Pagos[] $pagosContrato
 */
class Contratos extends \yii\db\ActiveRecord
{
    // Status constants
    const STATUS_REGISTRADO = 'Registrado';
    const STATUS_ACTIVO = 'Activo';
    const STATUS_ANULADO = 'Anulado';
    const STATUS_VENCIDO = 'Vencido';
    const STATUS_PENDIENTE = 'Pendiente';
    const STATUS_SUSPENDIDO = 'Suspendido';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'contratos';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['fecha_ini', 'fecha_ven'], 'required', 'message' => 'Este campo es obligatorio.'],
            [['plan_id', 'ente_id', 'clinica_id', 'fecha_ini', 'fecha_ven', 'monto', 'estatus', 'nrocontrato', 'frecuencia_pago', 'sucursal', 'moneda', 'updated_at', 'deleted_at', 'anulado_por', 'anulado_fecha', 'anulado_motivo', 'user_id', 'pdf'], 'default', 'value' => null],
            [['created_at', 'fecha_ini', 'fecha_ven', 'updated_at', 'deleted_at', 'anulado_fecha'], 'safe'],
            [['plan_id', 'ente_id', 'clinica_id', 'anulado_por', 'user_id'], 'default', 'value' => null],
            [['plan_id', 'ente_id', 'clinica_id', 'anulado_por', 'user_id'], 'integer'],
            [['monto'], 'number'],
            [['estatus', 'nrocontrato', 'frecuencia_pago', 'sucursal', 'moneda', 'anulado_motivo', 'pdf'], 'string'],
            [['plan_id'], 'exist', 'skipOnError' => true, 'targetClass' => Planes::class, 'targetAttribute' => ['plan_id' => 'id']],
            [['clinica_id'], 'exist', 'skipOnError' => true, 'targetClass' => RmClinica::class, 'targetAttribute' => ['clinica_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => UserDatos::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'created_at' => 'Created At',
            'plan_id' => 'Plan ID',
            'ente_id' => 'Ente ID',
            'clinica_id' => 'Clinica ID',
            'fecha_ini' => 'Fecha Ini *',
            'fecha_ven' => 'Fecha Ven *',
            'monto' => 'Monto',
            'estatus' => 'Estatus',
            'nrocontrato' => 'Nrocontrato',
            'frecuencia_pago' => 'Frecuencia Pago',
            'sucursal' => 'Sucursal',
            'moneda' => 'Moneda',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
            'anulado_por' => 'Anulado Por',
            'anulado_fecha' => 'Anulado Fecha',
            'anulado_motivo' => 'Anulado Motivo',
            'user_id' => 'User ID',
            'pdf' => 'Pdf',
        ];
    }

    /**
     * Gets query for [[Clinica]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getClinica()
    {
        return $this->hasOne(RmClinica::class, ['id' => 'clinica_id']);
    }

    /**
     * Gets query for [[Plan]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPlan()
    {
        return $this->hasOne(Planes::class, ['id' => 'plan_id']);
    }

    /**
     * Gets query for [[Recibos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRecibos()
    {
        return $this->hasMany(Recibos::class, ['contrato_id' => 'id']);
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(UserDatos::class, ['id' => 'user_id']);
    }

    /**
     * Gets query for [[Pagos]] - OLD RELATIONSHIP (by user_id)
     * 
     * @return \yii\db\ActiveQuery
     */
    public function getPagos()
    {
        return $this->hasMany(Pagos::class, ['user_id' => 'user_id'])
            ->orderBy(['fecha_pago' => SORT_DESC]);
    }

    /**
     * Gets query for [[PagosContrato]] - NEW RELATIONSHIP (by contrato_id)
     * 
     * @return \yii\db\ActiveQuery
     */
    public function getPagosContrato()
    {
        return $this->hasMany(Pagos::class, ['contrato_id' => 'id']);
    }

    /**
     * Gets payments that belong to this specific contract period
     * 
     * @return \yii\db\ActiveQuery
     */
    public function getPagosDelContrato()
    {
        // Find all payment IDs that are linked to cuotas of this contract
        $paymentIds = Cuotas::find()
            ->select('id_pago')
            ->where(['contrato_id' => $this->id])
            ->andWhere(['IS NOT', 'id_pago', null])
            ->column();

        // If no payment IDs found, return an empty query
        if (empty($paymentIds)) {
            return Pagos::find()->where('0=1'); // Returns no results
        }

        // Get the actual payments
        $query = Pagos::find()->where(['id' => $paymentIds]);

        // For ANULADO contracts: Only show payments before annulment date
        if ($this->estatus === self::STATUS_ANULADO && $this->anulado_fecha) {
            $query->andWhere(['<', 'fecha_pago', $this->anulado_fecha]);
        }

        // Order by payment date (newest first)
        $query->orderBy(['fecha_pago' => SORT_DESC]);

        return $query;
    }

    /**
     * Get status options for dropdown
     * 
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_REGISTRADO => 'Registrado',
            self::STATUS_ACTIVO => 'Activo',
            self::STATUS_ANULADO => 'Anulado',
            self::STATUS_VENCIDO => 'Vencido',
            self::STATUS_PENDIENTE => 'Pendiente',
            self::STATUS_SUSPENDIDO => 'Suspendido',  // Will now output 'Suspendido'
        ];
    }

    /**
     * Calculate a renewal period beginning the day after the prior contract ends.
     *
     * @param string $previousEndDate
     * @return array{fecha_ini: string, fecha_ven: string}
     */
    public static function getRenewalPeriod($previousEndDate)
    {
        $startDate = (new \DateTimeImmutable($previousEndDate))->modify('+1 day');

        return [
            'fecha_ini' => $startDate->format('Y-m-d'),
            'fecha_ven' => $startDate->modify('+1 year')->modify('-1 day')->format('Y-m-d'),
        ];
    }
    /**
     * Number of days the "renewal window" opens before fecha_ven.
     * During this window the affiliate may pre-generate a new contract
     * so coverage never lapses.
     */
    const RENEWAL_WINDOW_DAYS = 30;

    /**
     * True when fecha_ven is strictly before today.
     * A contract expiring *today* is NOT expired (it still has coverage today).
     */
    public function isExpired(): bool
    {
        if (empty($this->fecha_ven)) {
            return false;
        }
        return $this->fecha_ven < date('Y-m-d');
    }

    /**
     * Signed days until fecha_ven.
     *   > 0  → expires in N days
     *   = 0  → expires today
     *   < 0  → expired N days ago
     * Returns null when there is no fecha_ven (open-ended contract).
     */
    public function daysUntilExpiry(): ?int
    {
        if (empty($this->fecha_ven)) {
            return null;
        }

        $today = new \DateTimeImmutable(date('Y-m-d'));
        $end   = new \DateTimeImmutable($this->fecha_ven);
        $diff  = (int) $today->diff($end)->days;

        return $end >= $today ? $diff : -$diff;
    }

    /**
     * True when the contract is eligible to be renewed right now:
     *   - not annulled
     *   - has a fecha_ven
     *   - is either already expired, OR inside the renewal window
     *
     * This is the SINGLE SOURCE OF TRUTH for "can I renew?".
     * Used by the UI (to show/hide the button) and by the controller
     * (to reject out-of-window requests).
     */
    public function isRenewable(): bool
    {
        if ($this->estatus === self::STATUS_ANULADO || empty($this->fecha_ven)) {
            return false;
        }

        $days = $this->daysUntilExpiry();

        if ($days === null) {
            return false;
        }

        // Expired (any amount of time ago) OR within the window (0..N days left).
        return $days < 0 || $days <= self::RENEWAL_WINDOW_DAYS;
    }

    /**
     * The fecha_ini the *next* contract should use if renewed today.
     *   - Expired contract      → start today (restore coverage now)
     *   - In-window contract    → start day after current fecha_ven (no gap, no overlap)
     *
     * Returns null when the contract is not renewable.
     */
    public function getRenewalStartDate(): ?string
    {
        if (!$this->isRenewable()) {
            return null;
        }

        if ($this->isExpired()) {
            return date('Y-m-d');
        }

        return (new \DateTimeImmutable($this->fecha_ven))
            ->modify('+1 day')
            ->format('Y-m-d');
    }
    /**
     * Resolve a contract's status from its coverage dates.
     *
     * @param string|null $fechaIni
     * @param string|null $fechaVen
     * @param string|null $today
     * @return string|null
     */
    public static function getDateBasedStatus($fechaIni, $fechaVen, $today = null)
    {
        $today = $today ?: date('Y-m-d');

        if ($fechaVen && $fechaVen < $today) {
            return self::STATUS_VENCIDO;
        }

        if ($fechaIni && $fechaIni > $today) {
            return self::STATUS_REGISTRADO;
        }

        return $fechaIni ? self::STATUS_ACTIVO : null;
    }

    /**
     * Get status with badge
     * 
     * @return string HTML badge
     */
    public function getStatusBadge()
    {
        $status = $this->estatus ?: self::STATUS_REGISTRADO;

        $badgeClasses = [
            self::STATUS_REGISTRADO => 'badge badge-primary',
            self::STATUS_ACTIVO => 'badge badge-success',
            self::STATUS_ANULADO => 'badge badge-danger',
            self::STATUS_VENCIDO => 'badge badge-warning',
            self::STATUS_PENDIENTE => 'badge badge-info',
            self::STATUS_SUSPENDIDO => 'badge badge-secondary',
        ];

        $class = $badgeClasses[$status] ?? 'badge badge-light';

        return Html::tag('span', $status, ['class' => $class]);
    }

    /**
     * Get status label with proper capitalization
     * 
     * @return string
     */
    public function getStatusLabel()
    {
        $status = $this->estatus ?: self::STATUS_REGISTRADO;

        $labels = [
            self::STATUS_REGISTRADO => 'Registrado',
            self::STATUS_ACTIVO => 'Activo',
            self::STATUS_ANULADO => 'Anulado',
            self::STATUS_VENCIDO => 'Vencido',
            self::STATUS_PENDIENTE => 'Pendiente',
            self::STATUS_SUSPENDIDO => 'Suspendido',
        ];

        return $labels[$status] ?? $status;
    }

    /**
     * Update contract status based on dates and payments
     */
    public function updateStatus()
    {
        // Add debug
        Yii::info("updateStatus() called for Contract #{$this->id}, current status: '{$this->estatus}'", 'contratos');

        // Don't update if already annulled
        if ($this->estatus === self::STATUS_ANULADO) {
            Yii::info("Contract #{$this->id} is ANULADO, skipping", 'contratos');
            return false;
        }

        // ANALIZAR CUOTAS DEL CONTRATO
        $cuotasVencidas = Cuotas::find()
            ->where(['contrato_id' => $this->id])
            ->andWhere(['estatus' => 'vencida'])
            ->count();

        Yii::info("Contract #{$this->id} has {$cuotasVencidas} vencidas", 'contratos');

        // ============================================
        // REGLA FUNDAMENTAL: Si hay cuotas vencidas → SUSPENDIDO
        // ============================================
        if ($cuotasVencidas > 0) {
            Yii::info("FUNDAMENTAL RULE: Contract #{$this->id} has vencidas - forcing SUSPENDIDO", 'contratos');
            $this->estatus = self::STATUS_SUSPENDIDO;
            return $this->save(false);
        }

        // SPECIAL HANDLING FOR SUSPENDIDO STATUS (pero sin vencidas)
        if ($this->estatus === self::STATUS_SUSPENDIDO && $cuotasVencidas == 0) {
            Yii::info("Contract #{$this->id} is SUSPENDIDO but no vencidas - reactivating", 'contratos');
            return $this->updateSuspendidoStatus();
        }

        // Regular status update logic for other statuses
        Yii::info("Contract #{$this->id} using regular status update", 'contratos');
        return $this->updateRegularStatus();
    }
    /**
     * Update logic specifically for Suspendido contracts - CORREGIDA
     */
    protected function updateSuspendidoStatus()
    {
        // Check if THIS SPECIFIC contract still has vencidas cuotas
        $hasVencidasCuotas = Cuotas::find()
            ->where(['contrato_id' => $this->id])
            ->andWhere(['estatus' => 'vencida'])
            ->exists();

        Yii::info("Contract #{$this->id} (Suspendido) has vencidas: " . ($hasVencidasCuotas ? 'YES' : 'NO'), 'contratos');

        $today = date('Y-m-d');
        $isExpired = ($this->fecha_ven && $today > $this->fecha_ven);
        $isStarted = ($this->fecha_ini && $today >= $this->fecha_ini);

        // ============================================
        // REGLA 1: Si hay vencidas → mantener SUSPENDIDO
        // ============================================
        if ($hasVencidasCuotas) {
            Yii::info("Contract #{$this->id} still has vencidas - staying as Suspendido", 'contratos');
            return false;
        }

        // ============================================
        // REGLA 2: Si NO hay vencidas → ACTIVO (o REGISTRADO según fecha)
        // ============================================
        if (!$hasVencidasCuotas) {
            // 2a. Si el contrato ya empezó y no ha expirado → ACTIVO
            if ($isStarted && !$isExpired) {
                Yii::info("Contract #{$this->id} changed from Suspendido to Activo - no vencidas", 'contratos');
                $this->estatus = self::STATUS_ACTIVO;
                return $this->save(false);
            }

            // 2b. Si el contrato no ha empezado → REGISTRADO
            if (!$isStarted && !$isExpired) {
                Yii::info("Contract #{$this->id} changed from Suspendido to Registrado - waiting for start date", 'contratos');
                $this->estatus = self::STATUS_REGISTRADO;
                return $this->save(false);
            }

            // 2c. Si el contrato ya expiró → VENCIDO
            if ($isExpired) {
                Yii::info("Contract #{$this->id} changed from Suspendido to Vencido - contract expired", 'contratos');
                $this->estatus = self::STATUS_VENCIDO;
                return $this->save(false);
            }
        }

        return false;
    }

    /**
     * Regular status update for other statuses - LÓGICA CORREGIDA
     */
    protected function updateRegularStatus()
    {
        $today = date('Y-m-d');

        // ANALIZAR ESTADO DE CUOTAS
        $cuotasVencidas = Cuotas::find()
            ->where(['contrato_id' => $this->id])
            ->andWhere(['estatus' => 'vencida'])
            ->count();

        Yii::info("updateRegularStatus - Contract #{$this->id}: Vencidas={$cuotasVencidas}", 'contratos');

        // ============================================
        // REGLA 1: Si HAY cuotas vencidas → SUSPENDIDO
        // ============================================
        if ($cuotasVencidas > 0) {
            Yii::info("RULE 1: Contract #{$this->id} has vencidas - setting to SUSPENDIDO", 'contratos');
            $this->estatus = self::STATUS_SUSPENDIDO;
            return $this->save(false);
        }

        // Expiration takes precedence over activation once overdue cuotas are handled.
        $dateBasedStatus = self::getDateBasedStatus($this->fecha_ini, $this->fecha_ven, $today);
        if ($dateBasedStatus !== null) {
            Yii::info("Contract #{$this->id} date-based status: {$dateBasedStatus}", 'contratos');
            $this->estatus = $dateBasedStatus;
            return $this->save(false);
        }

        return false;
    }

    /**
     * Activate a Creado Manual contract if possible
     * 
     * @return bool
     */
    public function activateFromCreadoManual()
    {
        if (!$this->canBeActivated()) {
            return false;
        }

        $this->estatus = self::STATUS_ACTIVO;
        if ($this->save(false)) {
            Yii::info("Contract #{$this->id} activated from Creado Manual", 'contratos');
            return true;
        }

        return false;
    }

    public static function getContratoActivo($user_id)
    {
        if (!$user_id) {
            return null;
        }

        $today = date('Y-m-d');

        return self::find()
            ->where(['user_id' => $user_id])
            ->andWhere(['!=', 'estatus', self::STATUS_ANULADO])
            ->andWhere(['in', 'estatus', [
                self::STATUS_ACTIVO,      // 'Activo'
                self::STATUS_REGISTRADO,  // 'Registrado'
            ]])
            ->andWhere(['<=', 'fecha_ini', $today])
            ->andWhere([
                'or',
                ['>=', 'fecha_ven', $today],
                ['fecha_ven' => null]
            ])
            ->orderBy(['fecha_ini' => SORT_DESC])
            ->one();
    }

    /**
     * Get all valid (non-anulled) contracts for a user
     * 
     * @param int $user_id
     * @return Contratos[]
     */
    public static function getContratosValidos($user_id)
    {
        if (!$user_id) {
            return [];
        }

        return self::find()
            ->where(['user_id' => $user_id])
            ->andWhere(['!=', 'estatus', self::STATUS_ANULADO])
            ->orderBy(['fecha_ini' => SORT_DESC])
            ->all();
    }
    /**
     * True when this affiliate (user_id) owns more than one contract,
     * regardless of status. Used to gate the renewal button so it
     * matches the backend rule in ContratosController::actionRenew().
     *
     * Cached per-request per-user to avoid N+1 on the index page.
     */
    public function affiliateHasMultipleContracts(): bool
    {
        static $cache = [];

        $uid = (int) $this->user_id;
        if ($uid <= 0) {
            return false;
        }

        if (!array_key_exists($uid, $cache)) {
            $cache[$uid] = self::find()
                ->where(['user_id' => $uid])
                ->count() > 1;
        }

        return $cache[$uid];
    }
    /**
     * If this affiliate has a newer, non-annulled contract whose coverage
     * window covers "today" (or starts in the future), return it.
     * Otherwise return null.
     *
     * "Newer" means a strictly greater id (contracts are created
     * sequentially, so a later id = a later renewal period).
     *
     * Used by the card strip so an expired contract that has already been
     * renewed shows a "Renovado" message instead of a stale warning.
     *
     * @return Contratos|null
     */
    public function getActiveReplacementContract(): ?self
    {
        $uid = (int) $this->user_id;
        if ($uid <= 0) {
            return null;
        }

        $today = date('Y-m-d');

        return self::find()
            ->where(['user_id' => $uid])
            ->andWhere(['>', 'id', (int) $this->id])          // newer than me
            ->andWhere(['!=', 'estatus', self::STATUS_ANULADO])
            ->andWhere([                                       // coverage reaches today…
                'or',
                ['>=', 'fecha_ven', $today],
                ['fecha_ven' => null],
            ])
            ->andWhere(['<=', 'fecha_ini', $today])            // …and has already started
            ->orderBy(['id' => SORT_ASC])                      // the earliest newer one wins
            ->one();
    }
    /**
     * True when this contract is the most recent non-annulled contract
     * for the same affiliate (highest fecha_ven, tiebreaker = highest id).
     *
     * Used by the view to gate the "Generar Nuevo Contrato" button, so
     * that old/historical contracts never show the button — only the
     * current "last live" contract does.
     *
     * Cached per-request per-user, same pattern as
     * affiliateHasMultipleContracts().
     */
    public function isLatestLiveContract(): bool
    {
        static $cache = [];

        $uid = (int) $this->user_id;
        if ($uid <= 0) {
            return false;
        }

        if (!array_key_exists($uid, $cache)) {
            $latest = self::find()
                ->where(['user_id' => $uid])
                ->andWhere(['!=', 'estatus', self::STATUS_ANULADO])
                ->andWhere(['IS NOT', 'fecha_ven', null])
                ->orderBy(['fecha_ven' => SORT_DESC, 'id' => SORT_DESC])
                ->one();

            $cache[$uid] = $latest ? (int) $latest->id : null;
        }

        return $cache[$uid] === (int) $this->id;
    }
}
