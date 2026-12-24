<?php

namespace tests;

use PHPUnit\Framework\TestCase;
use SWServices\Storage\StorageService as StorageService;
use Exception;

require_once __DIR__ . '/Utilities.php';

final class StorageTest extends TestCase
{
    /**
     * Comprobante de la cuenta de pruebas con PDF y acuse de cancelacion. Se mantiene fijo porque
     * ambos se generan de forma asincrona y pueden tardar varios minutos en aparecer en Storage.
     */
    private const UUID_PDF_Y_ACUSE = 'c334dbf0-652a-459c-9ece-f03db945c31d';

    /** UUID de un comprobante timbrado en pruebas, compartido por las pruebas de exito. */
    private static $uuid;

    public static function setUpBeforeClass(): void
    {
        self::$uuid = Utilities::stamped();
    }

    public function testGetAllDataToken_Success()
    {
        $params = array(
            "url" => "https://services.test.sw.com.mx",
            "urlApi" => "https://api.test.sw.com.mx",
            "user" => getenv('SDKTEST_USER'),
            "password" => getenv('SDKTEST_PASSWORD')
        );
        try {
            $resend = StorageService::Set($params);
            $result = $resend::getXml(self::$uuid);
            $resultSpect = "success";
            $this->assertEquals($resultSpect, $result::getStatus());
        } catch (\PHPUnit\Framework\AssertionFailedError $e) {
        	throw $e;
        } catch (Exception $e) {
            echo $e->getMessage();
        }
    }

    public function testGetAllDataUser_Success()
    {
        $params = array(
            "url" => "https://services.test.sw.com.mx",
            "urlApi" => "https://api.test.sw.com.mx",
            "user" => getenv('SDKTEST_USER'),
            "password" => getenv('SDKTEST_PASSWORD')
        );
        try {
            $resend = StorageService::Set($params);
            $result = $resend::getXml(self::$uuid);
            $resultSpect = "success";
            $this->assertEquals($resultSpect, $result::getStatus());
        } catch (\PHPUnit\Framework\AssertionFailedError $e) {
        	throw $e;
        } catch (Exception $e) {
            echo $e->getMessage();
        }
    }
    public function testGetXml_Success()
    {
        $params = array(
            "urlApi" => "https://api.test.sw.com.mx",
            "token" => getenv('SDKTEST_TOKEN')
        );
        try {
            $resend = StorageService::Set($params);
            $result = $resend::getXml(self::$uuid);
            $resultSpect = "success";
            $this->assertNotEmpty($result::getXml(), "url xml vacío");
            $this->assertEquals($resultSpect, $result::getStatus());
        } catch (\PHPUnit\Framework\AssertionFailedError $e) {
        	throw $e;
        } catch (Exception $e) {
            echo $e->getMessage();
        }
    }
    public function testGetPdf_Success()
    {
        $params = array(
            "urlApi" => "https://api.test.sw.com.mx",
            "token" => getenv('SDKTEST_TOKEN')
        );
        try {
            $resend = StorageService::Set($params);
            $result = $resend::getXml(self::UUID_PDF_Y_ACUSE);
            $resultSpect = "success";
            $this->assertNotEmpty($result::getPdf(), "UUID inválido o no pertenece a la cuenta.");
            $this->assertEquals($resultSpect, $result::getStatus());
        } catch (\PHPUnit\Framework\AssertionFailedError $e) {
        	throw $e;
        } catch (Exception $e) {
            echo $e->getMessage();
        }
    }
    public function testGetXmlCancelation_Success()
    {
        $params = array(
            "url" => "https://services.test.sw.com.mx",
            "urlApi" => "https://api.test.sw.com.mx",
            "user" => getenv('SDKTEST_USER'),
            "password" => getenv('SDKTEST_PASSWORD')
        );
        try {
            $resend = StorageService::Set($params);
            $result = $resend::getXml(self::UUID_PDF_Y_ACUSE);
            $resultSpect = "success";
            $this->assertNotEmpty($result::getUrlCancelacion(), "UUID inválido o no pertenece a la cuenta.");
            $this->assertEquals($resultSpect, $result::getStatus());
        } catch (\PHPUnit\Framework\AssertionFailedError $e) {
        	throw $e;
        } catch (Exception $e) {
            echo $e->getMessage();
        }
    }
    public function testGetAllDataToken_Error()
    {
        $params = array(
            "urlApi" => "https://api.test.sw.com.mx",
            "token" => 'token_invalido'
        );
        // StorageResponse descarta el status de error; comprobamos la respuesta del request real.
        $storage = new class($params) extends \SWServices\Storage\StorageRequest {
            public static function getErrorResponse($uuid)
            {
                return parent::postStorage($uuid);
            }
        };
        $result = $storage::getErrorResponse("4714f6f7-ccb4-4eb5-8ba6-3a523092e2b4");
        $this->assertNotEmpty($result);
        $this->assertSame('error', $result->status);
    }

    public function testGetAllDataUser_Error()
    {
        $params = array(
            "url" => "https://services.test.sw.com.mx",
            "urlApi" => "https://api.test.sw.com.mx",
            "user" => getenv('SDKTEST_USER'),
            "password" => "asasa"
        );
        try {
            $resend = StorageService::Set($params);
            $result = $resend::getXml("4714f6f7-ccb4-4eb5-8ba6-3a523092e2b4");
            $this->assertNotEmpty($result, "Authentication error: AU2000 - El usuario y/o contraseña son inválidos, no se puede autenticar el servicio.");
        } catch (\PHPUnit\Framework\AssertionFailedError $e) {
        	throw $e;
        } catch (Exception $e) {
            $this->expectException(\Exception::class);
            $this->expectExceptionMessageMatches('/AU2000/');
            $resend = StorageService::Set($params);
            $result = $resend::getXml("4714f6f7-ccb4-4eb5-8ba6-3a523092e2b4");
        }
    }
}
