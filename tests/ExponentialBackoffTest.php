<?php

namespace Seatsio;

class ExponentialBackoffTest extends SeatsioClientTest
{
    private const SHORTEST_TOTAL_JITTERED_BACKOFF_SECONDS = (200 + 400 + 800 + 1600 + 3200) / 1000;

    public function testAbortsEventuallyIfServerKeepsReturning429()
    {
        $start = microtime(true);
        try {
            $client = new SeatsioClient(Region::withUrl(self::httpbinUrl()), "aSecretKey");
            $client->client->get("/status/429")->getBody();
            throw new \Exception("Should have failed");
        } catch (RateLimitExceededException $exception) {
            self::assertEquals("GET " . self::httpbinUrl() . "/status/429 resulted in a `429 Too Many Requests` response. Body: ", $exception->getMessage());
            $waitTime = microtime(true) - $start;
            self::assertGreaterThanOrEqual(self::SHORTEST_TOTAL_JITTERED_BACKOFF_SECONDS, $waitTime);
            self::assertLessThan(25, $waitTime);
        }
    }

    public function testAbortsDirectlyIfServerReturnsOtherErrorThan429()
    {
        $start = time();
        try {
            $client = new SeatsioClient(Region::withUrl(self::httpbinUrl()), "aSecretKey");
            $client->client->get("/status/400")->getBody();
            throw new \Exception("Should have failed");
        } catch (SeatsioException $exception) {
            self::assertEquals("GET " . self::httpbinUrl() . "/status/400 resulted in a `400 Bad Request` response. Body: ", $exception->getMessage());
            $waitTime = time() - $start;
            self::assertLessThan(2, $waitTime);
        }
    }

    public function testAbortsDirectlyIfServerReturns429ButMaxRetries0()
    {
        $start = time();
        try {
            $client = new SeatsioClient(Region::withUrl(self::httpbinUrl()), "aSecretKey", null, 0);
            $client->client->get("/status/429")->getBody();
            throw new \Exception("Should have failed");
        } catch (SeatsioException $exception) {
            self::assertEquals("GET " . self::httpbinUrl() . "/status/429 resulted in a `429 Too Many Requests` response. Body: ", $exception->getMessage());
            $waitTime = time() - $start;
            self::assertLessThan(2, $waitTime);
        }
    }

    public function testReturnsSuccessfullyWhenTheServerSendsA429FirstAndThenASuccessfulResponse()
    {
        $client = new SeatsioClient(Region::withUrl(self::httpbinUrl()), "aSecretKey");
        for ($i = 0; $i < 20; ++$i) {
            $res = $client->client->get("/status/429:0.25,204:0.75")->getBody();
            self::assertEquals('', $res);
        }
    }

}
