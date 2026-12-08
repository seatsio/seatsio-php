<?php

namespace Reports\Events;

use Seatsio\Events\CreateEventParams;
use Seatsio\Events\EventObjectInfo;
use Seatsio\Events\ObjectProperties;
use Seatsio\Events\PriceModifier;
use Seatsio\Seasons\SeasonCreationParams;
use Seatsio\SeatsioClientTest;

class EventReportsDeepSummaryTest extends SeatsioClientTest
{

    public function testWithSeasonBookingsNotPropagatedCanBeUsedToFetchAReportForAnEventInASeason()
    {
        $chartKey = $this->createTestChart();
        $season = $this->seatsioClient->seasons->create($chartKey, (new SeasonCreationParams())->setNumberOfEvents(1));
        $event = $season->events[0];
        $this->seatsioClient->events->book($season->key, ["A-1", "A-2"]);

        $report = $this->seatsioClient->eventReports->withSeasonBookingsNotPropagated()->deepSummaryByStatus($event->key);

        self::assertEquals(232, $report[EventObjectInfo::$FREE]["count"]);
    }

    public function testDeepSummaryByStatus()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1")));

        $report = $this->seatsioClient->eventReports->deepSummaryByStatus($event->key);

        self::assertEquals($report[EventObjectInfo::$BOOKED]["count"], 1);
        self::assertEquals($report[EventObjectInfo::$BOOKED]["bySection"]["NO_SECTION"]["count"], 1);
        self::assertEquals($report[EventObjectInfo::$BOOKED]["bySection"]["NO_SECTION"]["byAvailability"]["not_available"], 1);
    }

    public function testDeepSummaryByObjectType()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->deepSummaryByObjectType($event->key);

        self::assertEquals($report["seat"]["count"], 32);
        self::assertEquals($report["seat"]["bySection"]["NO_SECTION"]["count"], 32);
        self::assertEquals($report["seat"]["bySection"]["NO_SECTION"]["byAvailability"]["available"], 32);
    }

    public function testDeepSummaryByCategoryKey()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1")));

        $report = $this->seatsioClient->eventReports->deepSummaryByCategoryKey($event->key);

        self::assertEquals($report["9"]["count"], 116);
        self::assertEquals($report["9"]["bySection"]["NO_SECTION"]["count"], 116);
        self::assertEquals($report["9"]["bySection"]["NO_SECTION"]["byAvailability"]["not_available"], 1);
    }

    public function testDeepSummaryByCategoryLabel()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1")));

        $report = $this->seatsioClient->eventReports->deepSummaryByCategoryLabel($event->key);

        self::assertEquals($report["Cat1"]["count"], 116);
        self::assertEquals($report["Cat1"]["bySection"]["NO_SECTION"]["count"], 116);
        self::assertEquals($report["Cat1"]["bySection"]["NO_SECTION"]["byAvailability"]["not_available"], 1);
    }

    public function testDeepSummaryBySection()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1")));

        $report = $this->seatsioClient->eventReports->deepSummaryBySection($event->key);

        self::assertEquals($report["NO_SECTION"]["count"], 232);
        self::assertEquals($report["NO_SECTION"]["byCategoryLabel"]["Cat1"]["count"], 116);
        self::assertEquals($report["NO_SECTION"]["byCategoryLabel"]["Cat1"]["byAvailability"]["not_available"], 1);
    }

    public function testDeepSummaryByZone()
    {
        $chartKey = $this->createTestChartWithZones();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->deepSummaryByZone($event->key);

        self::assertEquals($report["midtrack"]["count"], 6032);
        self::assertEquals($report["midtrack"]["byCategoryLabel"]["Mid Track Stand"]["count"], 6032);
    }

    public function testDeepSummaryByAvailability()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1")));

        $report = $this->seatsioClient->eventReports->deepSummaryByAvailability($event->key);

        self::assertEquals($report["not_available"]["count"], 1);
        self::assertEquals($report["not_available"]["byCategoryLabel"]["Cat1"]["count"], 1);
        self::assertEquals($report["not_available"]["byCategoryLabel"]["Cat1"]["bySection"]["NO_SECTION"], 1);
    }

    public function testDeepSummaryByAvailabilityReason()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1")));

        $report = $this->seatsioClient->eventReports->deepSummaryByAvailabilityReason($event->key);

        self::assertEquals($report["booked"]["count"], 1);
        self::assertEquals($report["booked"]["byCategoryLabel"]["Cat1"]["count"], 1);
        self::assertEquals($report["booked"]["byCategoryLabel"]["Cat1"]["bySection"]["NO_SECTION"], 1);
    }

    public function testDeepSummaryByChannel()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1")));

        $report = $this->seatsioClient->eventReports->deepSummaryByChannel($event->key);

        self::assertEquals($report["NO_CHANNEL"]["count"], 232);
        self::assertEquals($report["NO_CHANNEL"]["byCategoryLabel"]["Cat1"]["count"], 116);
        self::assertEquals($report["NO_CHANNEL"]["byCategoryLabel"]["Cat1"]["bySection"]["NO_SECTION"], 116);
    }

    public function testDeepSummaryByPriceModifier()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1")));

        $report = $this->seatsioClient->eventReports->deepSummaryByPriceModifier($event->key);

        self::assertEquals(1, $report["aisle"]["count"]);
        self::assertEquals(1, $report["aisle"]["bySection"]["NO_SECTION"]["count"]);
        self::assertEquals(1, $report["aisle"]["bySection"]["NO_SECTION"]["byAvailability"]["not_available"]);
        self::assertEquals(231, $report["NO_PRICE_MODIFIER"]["count"]);
    }

    public function testDeepSummaryReportsAreBrokenDownByPriceModifierWhenPriceModifiersAreEnabled()
    {
        $this->useTestCompanyWithPriceModifiersEnabled();
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1")));

        $report = $this->seatsioClient->eventReports->deepSummaryByCategoryKey($event->key);

        self::assertEquals(1, $report["9"]["byPriceModifier"]["aisle"]["count"]);
        self::assertEquals(1, $report["9"]["byPriceModifier"]["aisle"]["byAvailability"]["not_available"]);
    }
}
