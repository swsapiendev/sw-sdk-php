<?php

namespace tests;

require_once __DIR__ . '/../SWSDK.php';

use DateTime;
use PHPUnit\Framework\SkippedTestError;
use SWServices\Stamp\EmisionTimbrado;
use SWServices\Storage\StorageService;

/**
 * Utilidades compartidas por las pruebas de integracion.
 *
 * - stamped(): timbra un comprobante en el ambiente de pruebas bajo demanda y comparte su UUID
 *   entre las suites, para no depender de UUID fijos que pueden no existir en la cuenta.
 *   Se genera una sola vez por ejecucion de PHPUnit.
 * - params(): parametros de conexion tomados de SDKTEST_TOKEN (o SDKTEST_USER y SDKTEST_PASSWORD).
 */
final class Utilities
{
    private const URL = 'https://services.test.sw.com.mx';
    private const URL_API = 'https://api.test.sw.com.mx';

    /** Segundos maximos de espera a que Storage refleje el comprobante. */
    private const WAIT_SECONDS = 90;
    private const WAIT_INTERVAL = 3;

    private static $stamped = null;

    /**
     * UUID de un comprobante timbrado y ya visible en Storage.
     */
    public static function stamped(): string
    {
        if (self::$stamped === null) {
            $uuid = self::stamp();
            self::waitForStorage($uuid);
            self::$stamped = $uuid;
        }
        return self::$stamped;
    }

    /**
     * Parametros de conexion tomados del entorno. Omite la prueba si no hay credenciales.
     */
    public static function params(): array
    {
        $params = ['url' => self::URL, 'urlApi' => self::URL_API];
        if (getenv('SDKTEST_TOKEN')) {
            $params['token'] = getenv('SDKTEST_TOKEN');
        } elseif (getenv('SDKTEST_USER') && getenv('SDKTEST_PASSWORD')) {
            $params['user'] = getenv('SDKTEST_USER');
            $params['password'] = getenv('SDKTEST_PASSWORD');
        } else {
            throw new SkippedTestError('Se requiere SDKTEST_TOKEN o SDKTEST_USER y SDKTEST_PASSWORD.');
        }
        return $params;
    }

    private static function stamp(): string
    {
        date_default_timezone_set('America/Mexico_City');
        $xml = simplexml_load_file(__DIR__ . '/Resources/cfdi40.xml');
        $xml['Fecha'] = (new DateTime('-1 hour'))->format('Y-m-d\TH:i:s');
        // Un folio distinto por comprobante evita el rechazo por XML repetido.
        $xml['Folio'] = substr(uniqid(), -8);

        EmisionTimbrado::Set(self::params());
        $result = EmisionTimbrado::EmisionTimbradoV4($xml->asXML());
        if (($result->status ?? null) !== 'success' || empty($result->data->uuid)) {
            throw new \RuntimeException('No se pudo timbrar el comprobante de prueba: '
                . ($result->message ?? '') . ' ' . ($result->messageDetail ?? ''));
        }
        return $result->data->uuid;
    }

    private static function waitForStorage(string $uuid): void
    {
        $deadline = time() + self::WAIT_SECONDS;
        do {
            // StorageResponse imprime el mensaje cuando el UUID aun no existe.
            ob_start();
            $xml = StorageService::Set(self::params())::getXml($uuid)::getXml();
            ob_end_clean();
            if (!empty($xml)) {
                return;
            }
            sleep(self::WAIT_INTERVAL);
        } while (time() < $deadline);

        throw new \RuntimeException("El comprobante $uuid no aparecio en Storage en " . self::WAIT_SECONDS . ' s.');
    }
}
