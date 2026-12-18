<?php

namespace app\commands;

use app\components\TasaCambioService;
use Throwable;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

class TasaCambioController extends Controller
{
    /**
     * Fetches BCV's current published rate and inserts or refreshes its effective-date row.
     */
    public function actionSync()
    {
        try {
            $record = (new TasaCambioService())->synchronize();
            $this->stdout(
                sprintf(
                    "BCV rate %s recorded for effective date %s.\n",
                    $record->tasa_cambio,
                    $record->fecha
                )
            );

            return ExitCode::OK;
        } catch (Throwable $exception) {
            Yii::error('BCV rate synchronization failed: ' . $exception->getMessage(), 'tasa_cambio');
            $this->stderr('BCV rate synchronization failed: ' . $exception->getMessage() . "\n");

            return ExitCode::UNSPECIFIED_ERROR;
        }
    }
}
