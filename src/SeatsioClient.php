<?php

namespace Seatsio;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use Seatsio\Charts\Charts;
use Seatsio\EventLog\EventLog;
use Seatsio\Events\Events;
use Seatsio\HoldTokens\HoldTokens;
use Seatsio\Http\Retries;
use Seatsio\Http\RetryClock;
use Seatsio\Reports\Charts\ChartReports;
use Seatsio\Reports\Events\EventReports;
use Seatsio\Reports\Usage\UsageReports;
use Seatsio\Seasons\Seasons;
use Seatsio\TicketBuyers\TicketBuyers;
use Seatsio\Workspaces\Workspaces;

class SeatsioClient
{
    public $client;

    /**
     * @var Charts
     */
    public $charts;

    /**
     * @var Events
     */
    public $events;

    /**
     * @var Seasons
     */
    public $seasons;

    /**
     * @var EventReports
     */
    public $eventReports;

    /**
     * @var ChartReports
     */
    public $chartReports;

    /**
     * @var UsageReports
     */
    public $usageReports;

    /**
     * @var Workspaces
     */
    public $workspaces;

    /**
     * @var HoldTokens
     */
    public $holdTokens;

    /**
     * @var EventLog
     */
    public $eventLog;

    /**
     * @var TicketBuyers
     */
    public $ticketBuyers;

    public function __construct(Region $region, string $secretKey, ?string $workspaceKey = null, int $maxRetries = 5)
    {
        $client = new Client($this->clientConfig($secretKey, $workspaceKey, $region->url(), $maxRetries));
        $this->client = $client;
        $this->charts = new Charts($client);
        $this->events = new Events($client);
        $this->seasons = new Seasons($client, $this);
        $this->eventReports = new EventReports($client);
        $this->chartReports = new ChartReports($client);
        $this->usageReports = new UsageReports($client);
        $this->workspaces = new Workspaces($client);
        $this->holdTokens = new HoldTokens($client);
        $this->eventLog = new EventLog($client);
        $this->ticketBuyers = new TicketBuyers($client);
    }

    private function clientConfig($secretKey, $workspaceKey, $baseUrl, $maxRetries)
    {
        $stack = HandlerStack::create($this->handler());
        $stack->push(new Retries($maxRetries, $this->retryClock()));
        $config = [
            'base_uri' => $baseUrl,
            'auth' => [$secretKey, ''],
            'http_errors' => false,
            'handler' => $stack,
            'timeout' => 10,
            'headers' => [
                'Accept-Encoding' => 'gzip',
                'X-Client-Lib' => 'php'
            ]
        ];
        if ($workspaceKey) {
            $config['headers']['X-Workspace-Key'] = $workspaceKey;
        }
        return $config;
    }

    protected function handler(): ?callable
    {
        return null;
    }

    protected function retryClock(): RetryClock
    {
        return new RetryClock();
    }

}
