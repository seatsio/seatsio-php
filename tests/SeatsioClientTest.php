<?php

namespace Seatsio;

use GuzzleHttp\Client;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Seatsio\Events\Event;

abstract class SeatsioClientTest extends TestCase
{

    /** @var SeatsioClient */
    protected $seatsioClient;

    protected $user;
    protected $workspace;

    protected function setUp(): void
    {
        $company = $this->createTestCompany();
        $this->user = $company->admin;
        $this->workspace = $company->workspace;
        $this->seatsioClient = self::createSeatsioClient($this->user->secretKey);
    }

    /**
     * @return SeatsioClient
     */
    protected static function createSeatsioClient($secretKey, $workspaceKey = null)
    {
        return new SeatsioClient(Region::withUrl(self::baseUrl()), $secretKey, $workspaceKey);
    }

    protected static function baseUrl(): string
    {
        return getenv('API_URL') ?: 'http://localhost:9001';
    }

    protected static function httpbinUrl(): string
    {
        return getenv('HTTPBIN_URL') ?: 'https://httpbingo.org';
    }

    private function createTestCompany(array $settings = [])
    {
        $client = new Client();
        $options = ['auth' => [$this->systemApiSecret(), '']];
        if (!empty($settings)) {
            $options['json'] = $settings;
        }
        $res = $client->post(self::baseUrl() . '/system/private/create-test-company', $options);
        return GuzzleResponseDecoder::decodeToObject($res);
    }

    protected function useTestCompanyWithPriceModifiersEnabled(): void
    {
        $company = $this->createTestCompany(['priceModifiersEnabled' => true]);
        $this->user = $company->admin;
        $this->workspace = $company->workspace;
        $this->seatsioClient = self::createSeatsioClient($this->user->secretKey);
    }

    protected function useTestCompanyWithIdempotencyEnabled(): void
    {
        $company = $this->createTestCompany(['idempotencyEnabled' => true]);
        $this->user = $company->admin;
        $this->workspace = $company->workspace;
        $this->seatsioClient = self::createSeatsioClient($this->user->secretKey);
    }

    protected function randomEmail()
    {
        return self::uuid() . '@mailinator.com';
    }

    protected function createTestChart()
    {
        return $this->createTestChartFromFile('sampleChart.json');
    }

    protected function createTestChartWithTables()
    {
        return $this->createTestChartFromFile('sampleChartWithTables.json');
    }

    protected function createTestChartWithSections()
    {
        return $this->createTestChartFromFile('sampleChartWithSections.json');
    }

    protected function createTestChartWithFloors()
    {
        return $this->createTestChartFromFile('sampleChartWithFloors.json');
    }

    protected function createTestChartWithZones()
    {
        return $this->createTestChartFromFile('sampleChartWithZones.json');
    }

    protected function createTestChartWithErrors()
    {
        return $this->createTestChartFromFile('sampleChartWithErrors.json');
    }

    private function createTestChartFromFile($file)
    {
        $client = new Client();
        $requestBody = file_get_contents(dirname(__FILE__) . '/' . $file);
        $chartKey = self::uuid();
        $client->post(
            self::baseUrl() . '/system/public/charts/' . $chartKey,
            [
                'body' => $requestBody,
                'auth' => [$this->user->secretKey, '']
            ]
        );
        return $chartKey;
    }

    protected function uuid()
    {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            // 32 bits for "time_low"
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),

            // 16 bits for "time_mid"
            mt_rand(0, 0xffff),

            // 16 bits for "time_hi_and_version",
            // four most significant bits holds version number 4
            mt_rand(0, 0x0fff) | 0x4000,

            // 16 bits, 8 bits for "clk_seq_hi_res",
            // 8 bits for "clk_seq_low",
            // two most significant bits holds zero and one for variant DCE1.1
            mt_rand(0, 0x3fff) | 0x8000,

            // 48 bits for "node"
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }

    protected static function sort($array)
    {
        sort($array);
        return $array;
    }

    protected function waitForStatusChanges(Event $event, $numStatusChanges)
    {
        $start = time();
        while (true) {
            $page = $this->seatsioClient->events->statusChanges($event->key)->firstPage();
            if (count($page->items) != $numStatusChanges) {
                if (time() - $start > 10) {
                    throw new \Exception("No status changes for event " . $event->key);
                } else {
                    sleep(1);
                }
            } else {
                return;
            }
        }
    }

    private function systemApiSecret() {
        $secret = getenv('CORE_V2_API_SECRET');
        if ($secret === false || $secret === '') {
            return 'superSecretSystemApi';
        }
        return $secret;
    }
}
