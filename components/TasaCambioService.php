<?php

namespace app\components;

use app\models\TasaCambio;
use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMXPath;
use RuntimeException;
use Throwable;
use Yii;

class TasaCambioService
{
    const TIME_ZONE = 'America/Caracas';
    const SOURCE_URL = 'https://www.bcv.org.ve/';

    /**
     * Fetches BCV's displayed rate and records it using BCV's explicit Fecha Valor.
     *
     * @throws RuntimeException when the source or database update cannot be verified
     */
    public function synchronize()
    {
        $capturedAt = new DateTimeImmutable('now', new DateTimeZone(self::TIME_ZONE));
        Yii::$app->cache->set(
            'tasa_cambio_sync_attempt_' . $capturedAt->format('Y-m-d'),
            true,
            300
        );

        $snapshot = $this->fetchSnapshot();
        $lock = $this->acquireWriteLock();
        $transaction = null;

        try {
            $transaction = Yii::$app->db->beginTransaction();
            $records = TasaCambio::find()
                ->where(['fecha' => $snapshot['fecha']])
                ->orderBy(['hora' => SORT_DESC, 'id' => SORT_DESC])
                ->all();

            $needsUpdate = empty($records);
            foreach ($records as $record) {
                if ($this->normalizeStoredRate($record->tasa_cambio) !== $snapshot['tasa_cambio']) {
                    $needsUpdate = true;
                    break;
                }
            }

            if (empty($records)) {
                $records[] = new TasaCambio();
            }

            if ($needsUpdate) {
                $capturedTime = $capturedAt->format('H:i:s');
                $capturedTimestamp = $capturedAt->format('Y-m-d H:i:s');

                foreach ($records as $record) {
                    $record->fecha = $snapshot['fecha'];
                    $record->hora = $capturedTime;
                    $record->tasa_cambio = $snapshot['tasa_cambio'];
                    $record->updated_at = $capturedTimestamp;
                    if ($record->isNewRecord) {
                        $record->created_at = $capturedTimestamp;
                    }

                    if (!$record->save()) {
                        throw new RuntimeException(
                            'Could not save BCV rate: ' . json_encode($record->errors)
                        );
                    }
                }
            }

            $transaction->commit();
        } catch (Throwable $exception) {
            if ($transaction !== null && $transaction->isActive) {
                $transaction->rollBack();
            }
            throw $exception;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        Yii::$app->cache->delete('tasa_cambio_' . $snapshot['fecha']);
        Yii::info(
            sprintf(
                'BCV rate %s recorded for effective date %s (captured %s).',
                $snapshot['tasa_cambio'],
                $snapshot['fecha'],
                $capturedAt->format(DATE_ATOM)
            ),
            'tasa_cambio'
        );

        return TasaCambio::find()
            ->where(['fecha' => $snapshot['fecha']])
            ->orderBy(['hora' => SORT_DESC, 'id' => SORT_DESC])
            ->one();
    }

    /**
     * @return array{fecha: string, tasa_cambio: string}
     */
    public function fetchSnapshot()
    {
        $html = function_exists('curl_init')
            ? $this->fetchWithCurl()
            : $this->fetchWithStreams();

        return self::parseSnapshot($html);
    }

    private function fetchWithCurl()
    {
        $handle = curl_init(self::SOURCE_URL);
        if ($handle === false) {
            throw new RuntimeException('Could not initialize the BCV HTTPS request.');
        }

        try {
            $optionsSet = curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_USERAGENT => 'SISPSA exchange-rate updater',
            ]);

            if (!$optionsSet) {
                throw new RuntimeException('Could not configure the BCV HTTPS request.');
            }

            $html = curl_exec($handle);
            if (!is_string($html)) {
                throw new RuntimeException(
                    'Could not fetch BCV page over verified HTTPS: ' . curl_error($handle)
                );
            }

            $statusCode = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
            if ($statusCode < 200 || $statusCode >= 300) {
                throw new RuntimeException('BCV returned an unexpected HTTP status: ' . $statusCode);
            }
        } finally {
            curl_close($handle);
        }

        return $html;
    }

    private function fetchWithStreams()
    {
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
            'http' => [
                'timeout' => 20,
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'user_agent' => 'SISPSA exchange-rate updater',
            ],
        ]);

        error_clear_last();
        $html = @file_get_contents(self::SOURCE_URL, false, $context);
        if ($html === false) {
            $error = error_get_last();
            throw new RuntimeException(
                'Could not fetch BCV page over verified HTTPS: ' .
                ($error['message'] ?? 'unknown network error')
            );
        }

        $statusCode = null;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
                $statusCode = (int)$matches[1];
            }
        }

        if ($statusCode === null || $statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(
                'BCV returned an unexpected HTTP status: ' . ($statusCode ?? 'unknown')
            );
        }

        return $html;
    }

    /**
     * Extracts USD and its effective date from BCV's official exchange-rate block.
     *
     * @return array{fecha: string, tasa_cambio: string}
     */
    public static function parseSnapshot($html)
    {
        $previousLibxmlSetting = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        $loaded = $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlSetting);

        if (!$loaded) {
            throw new RuntimeException('BCV response is not parseable HTML.');
        }

        $xpath = new DOMXPath($document);
        $usdLabels = $xpath->query("//*[@id='dolar']//span[normalize-space(.)='USD']");
        $rateNodes = $xpath->query("//*[@id='dolar']//strong");
        $dateNodes = $xpath->query(
            "//*[@id='dolar']/ancestor::div[" .
            "contains(concat(' ', normalize-space(@class), ' '), ' view ')][1]" .
            "//span[@property='dc:date']/@content"
        );

        if (
            $usdLabels === false || $usdLabels->length !== 1 ||
            $rateNodes === false || $rateNodes->length !== 1 ||
            $dateNodes === false || $dateNodes->length !== 1
        ) {
            throw new RuntimeException(
                'BCV USD rate or explicit Fecha Valor was missing or ambiguous.'
            );
        }

        $rate = self::parseRate($rateNodes->item(0)->textContent);
        $effectiveDate = trim($dateNodes->item(0)->nodeValue);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T/', $effectiveDate)) {
            throw new RuntimeException('BCV Fecha Valor is not an ISO date-time.');
        }

        try {
            $parsedEffectiveDate = new DateTimeImmutable($effectiveDate);
            if ($parsedEffectiveDate->format('Y-m-d') !== substr($effectiveDate, 0, 10)) {
                throw new RuntimeException('BCV Fecha Valor contains an invalid calendar date.');
            }
            $effectiveDate = $parsedEffectiveDate
                ->setTimezone(new DateTimeZone(self::TIME_ZONE))
                ->format('Y-m-d');
        } catch (\Exception $exception) {
            if ($exception instanceof RuntimeException) {
                throw $exception;
            }
            throw new RuntimeException('BCV Fecha Valor is invalid.', 0, $exception);
        }

        return [
            'fecha' => $effectiveDate,
            'tasa_cambio' => $rate,
        ];
    }

    private static function parseRate($value)
    {
        $value = html_entity_decode(trim($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\s+/u', '', $value);
        if (!is_string($value)) {
            throw new RuntimeException('BCV USD rate contains invalid text encoding.');
        }

        if (preg_match('/^\d{1,3}(?:\.\d{3})+,\d{1,8}$/', $value)) {
            $normalized = str_replace('.', '', $value);
            $normalized = str_replace(',', '.', $normalized);
        } elseif (preg_match('/^\d+,\d{1,8}$/', $value)) {
            $normalized = str_replace(',', '.', $value);
        } elseif (preg_match('/^\d{1,3}(?:,\d{3})+\.\d{1,8}$/', $value)) {
            $normalized = str_replace(',', '', $value);
        } elseif (preg_match('/^\d+(?:\.\d{1,8})?$/', $value)) {
            $normalized = $value;
        } else {
            throw new RuntimeException('BCV USD rate has an unsupported numeric format.');
        }

        if ((float)$normalized <= 0) {
            throw new RuntimeException('BCV USD rate must be greater than zero.');
        }

        $integerPart = explode('.', $normalized, 2)[0];
        if (strlen($integerPart) > 7) {
            throw new RuntimeException('BCV USD rate exceeds the tasa_cambio column precision.');
        }

        return $normalized;
    }

    private function normalizeStoredRate($value)
    {
        return number_format((float)$value, 8, '.', '');
    }

    private function acquireWriteLock()
    {
        $lockDirectory = Yii::getAlias('@runtime/locks');
        if (!is_dir($lockDirectory) && !mkdir($lockDirectory, 0775, true) && !is_dir($lockDirectory)) {
            throw new RuntimeException('Could not create the exchange-rate lock directory.');
        }

        $lock = fopen($lockDirectory . DIRECTORY_SEPARATOR . 'tasa-cambio.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            if (is_resource($lock)) {
                fclose($lock);
            }
            throw new RuntimeException('Could not acquire the exchange-rate write lock.');
        }

        return $lock;
    }
}
