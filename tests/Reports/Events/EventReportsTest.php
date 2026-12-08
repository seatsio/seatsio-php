<?php

namespace Reports\Events;

use Seatsio\Common\IDs;
use Seatsio\Events\Channel;
use Seatsio\Events\ChannelCreationParams;
use Seatsio\Events\CreateEventParams;
use Seatsio\Events\EventObjectInfo;
use Seatsio\Events\ObjectProperties;
use Seatsio\Events\PriceModifier;
use Seatsio\Events\TableBookingConfig;
use Seatsio\Seasons\SeasonCreationParams;
use Seatsio\SeatsioClientTest;
use RuntimeException;

class EventReportsTest extends SeatsioClientTest
{

    public function testWithSeasonBookingsNotPropagatedReturnsANewInstanceRatherThanMutatingTheOriginal()
    {
        $withoutPropagation = $this->seatsioClient->eventReports->withSeasonBookingsNotPropagated();

        self::assertNotSame($this->seatsioClient->eventReports, $withoutPropagation);

        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $reportFromOriginal = $this->seatsioClient->eventReports->byLabel($event->key);
        self::assertCount(1, $reportFromOriginal["A-1"]);
    }

    public function testWithSeasonBookingsNotPropagatedCanBeUsedToFetchAReportForAnEventInASeason()
    {
        $chartKey = $this->createTestChart();
        $season = $this->seatsioClient->seasons->create($chartKey, (new SeasonCreationParams())->setNumberOfEvents(1));
        $event = $season->events[0];
        $this->seatsioClient->events->book($season->key, ["A-1", "A-2"]);
        $this->seatsioClient->events->book($event->key, ["A-3"]);

        $report = $this->seatsioClient->eventReports->withSeasonBookingsNotPropagated()->byLabel($event->key);

        self::assertNotEquals(EventObjectInfo::$BOOKED, $report["A-1"][0]->status);
        self::assertEquals(EventObjectInfo::$BOOKED, $report["A-3"][0]->status);
    }

    public function testReportItemProperties()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, (new CreateEventParams())->setChannels([
            (new ChannelCreationParams())->setChannelKey("channel1")->setName("channel 1")->setColor("#FF0000")->setIndex(1)->setObjects(["A-1", "A-2"])
        ]));
        $extraData = ["foo" => "bar"];
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("A-1"))->setTicketType("ticketType1")->setExtraData($extraData), null, "order1", null, true);

        $report = $this->seatsioClient->eventReports->byLabel($event->key);

        $reportItem = $report["A-1"][0];
        self::assertEquals(EventObjectInfo::$BOOKED, $reportItem->status);
        self::assertEquals("A-1", $reportItem->label);
        self::assertEquals(someLabels("1", "seat", "A", "row"), $reportItem->labels);
        self::assertEquals(new IDs("1", "A", null), $reportItem->ids);
        self::assertEquals("Cat1", $reportItem->categoryLabel);
        self::assertEquals(9, $reportItem->categoryKey);
        self::assertEquals("ticketType1", $reportItem->ticketType);
        self::assertEquals("order1", $reportItem->orderId);
        self::assertEquals("seat", $reportItem->objectType);
        self::assertNull($reportItem->areaType);
        self::assertNull($reportItem->tableType);
        self::assertTrue($reportItem->forSale);
        self::assertNull($reportItem->section);
        self::assertNull($reportItem->entrance);
        self::assertEquals((object)$extraData, $reportItem->extraData);
        self::assertFalse($reportItem->isAccessible);
        self::assertFalse($reportItem->hasRestrictedView);
        self::assertFalse($reportItem->isCompanionSeat);
        self::assertFalse($reportItem->hasLiftUpArmrests);
        self::assertFalse($reportItem->isHearingImpaired);
        self::assertFalse($reportItem->isSemiAmbulatorySeat);
        self::assertFalse($reportItem->hasSignLanguageInterpretation);
        self::assertFalse($reportItem->isPlusSize);
        self::assertFalse($reportItem->isAvailable);
        self::assertEquals(EventObjectInfo::$BOOKED, $reportItem->availabilityReason);
        self::assertNull($reportItem->displayedObjectType);
        self::assertNull($reportItem->parentDisplayedObjectType);
        self::assertNull($reportItem->leftNeighbour);
        self::assertEquals("A-2", $reportItem->rightNeighbour);
        self::assertEquals("channel1", $reportItem->channel);
        self::assertNotNull($reportItem->distanceToFocalPoint);
        self::assertEquals(0, $reportItem->seasonStatusOverriddenQuantity);
        self::assertNull($reportItem->resaleListingId);

        $gaItem = $report["GA1"][0];
        self::assertFalse($gaItem->variableOccupancy);
        self::assertEquals(1, $gaItem->minOccupancy);
        self::assertNull($gaItem->maxOccupancy);
    }

    public function testHoldToken()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $holdToken = $this->seatsioClient->holdTokens->create();
        $this->seatsioClient->events->hold($event->key, "A-1", $holdToken->holdToken);

        $report = $this->seatsioClient->eventReports->byLabel($event->key);

        $reportItem = $report["A-1"][0];
        self::assertEquals($holdToken->holdToken, $reportItem->holdToken);
    }

    public function testResaleListingId()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->putUpForResale($event->key, "A-1", "listing1");

        $report = $this->seatsioClient->eventReports->byLabel($event->key);

        $reportItem = $report["A-1"][0];
        self::assertEquals("listing1", $reportItem->resaleListingId);
    }

    public function testSeasonStatusOverriddenQuantity()
    {
        $chartKey = $this->createTestChart();
        $season = $this->seatsioClient->seasons->create($chartKey, (new SeasonCreationParams())->setNumberOfEvents(1));
        $event = $season->events[0];
        $this->seatsioClient->events->overrideSeasonStatus($event->key, ["A-1"]);

        $report = $this->seatsioClient->eventReports->byLabel($event->key);

        $reportItem = $report["A-1"][0];
        self::assertEquals(1, $reportItem->seasonStatusOverriddenQuantity);
    }

    public function testReportItemPropertiesForGA()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, (new ObjectProperties("GA1"))->setQuantity(5));
        $holdToken = $this->seatsioClient->holdTokens->create();
        $this->seatsioClient->events->hold($event->key, (new ObjectProperties("GA1"))->setQuantity(3), $holdToken->holdToken);

        $report = $this->seatsioClient->eventReports->byLabel($event->key);

        $reportItem = $report["GA1"][0];
        self::assertEquals(100, $reportItem->capacity);
        self::assertEquals(5, $reportItem->numBooked);
        self::assertEquals(3, $reportItem->numHeld);
        self::assertEquals(92, $reportItem->numFree);
        self::assertEquals("generalAdmission", $reportItem->objectType);
        self::assertEquals("generalAdmission", $reportItem->areaType);
        self::assertNull($reportItem->tableType);
        self::assertEquals(false, $reportItem->bookAsAWhole);
        self::assertNull($reportItem->isAccessible);
        self::assertNull($reportItem->hasRestrictedView);
        self::assertNull($reportItem->isCompanionSeat);
        self::assertNull($reportItem->hasLiftUpArmrests);
        self::assertNull($reportItem->isHearingImpaired);
        self::assertNull($reportItem->isSemiAmbulatorySeat);
        self::assertNull($reportItem->hasSignLanguageInterpretation);
        self::assertNull($reportItem->isPlusSize);
        self::assertNull($reportItem->displayedObjectType);
        self::assertNull($reportItem->parentDisplayedObjectType);
    }

    public function testReportItemPropertiesForTable()
    {
        $chartKey = $this->createTestChartWithTables();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setTableBookingConfig(TableBookingConfig::allByTable()));

        $report = $this->seatsioClient->eventReports->byLabel($event->key);

        $reportItem = $report["T1"][0];
        self::assertEquals(false, $reportItem->bookAsAWhole);
        self::assertEquals(6, $reportItem->numSeats);
        self::assertEquals("bookByTable", $reportItem->tableType);
    }

    public function testByStatus()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->changeObjectStatus($event->key, "A-1", "lolzor");
        $this->seatsioClient->events->changeObjectStatus($event->key, "A-2", "lolzor");
        $this->seatsioClient->events->changeObjectStatus($event->key, "A-3", EventObjectInfo::$BOOKED);

        $report = $this->seatsioClient->eventReports->byStatus($event->key);
        self::assertCount(2, $report["lolzor"]);
        self::assertCount(1, $report[EventObjectInfo::$BOOKED]);
        self::assertCount(31, $report[EventObjectInfo::$FREE]);
    }

    public function testByStatusWithSeasonBookingsNotPropagated()
    {
        $chartKey = $this->createTestChart();
        $season = $this->seatsioClient->seasons->create($chartKey, (new SeasonCreationParams())->setNumberOfEvents(1));
        $event = $season->events[0];
        $this->seatsioClient->events->book($season->key, ["A-1", "A-2"]);
        $this->seatsioClient->events->book($event->key, ["A-3"]);

        $reportWithPropagation = $this->seatsioClient->eventReports->byStatus($season->key);
        $reportWithoutPropagation = $this->seatsioClient->eventReports->withSeasonBookingsNotPropagated()->byStatus($season->key);

        self::assertEquals(EventObjectInfo::$BOOKED, self::findByLabel($reportWithPropagation, "A-3")->status);
        self::assertNotEquals(EventObjectInfo::$BOOKED, self::findByLabel($reportWithoutPropagation, "A-3")->status);
    }

    public function testByStatus_emptyChart()
    {
        $chartKey = $this->seatsioClient->charts->create()->key;
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byStatus($event->key);
        self::assertEquals([], $report);
    }

    public function testBySpecificStatus()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->changeObjectStatus($event->key, "A-1", "lolzor");
        $this->seatsioClient->events->changeObjectStatus($event->key, "A-2", "lolzor");
        $this->seatsioClient->events->changeObjectStatus($event->key, "A-3", EventObjectInfo::$BOOKED);

        $report = $this->seatsioClient->eventReports->byStatus($event->key, "lolzor");
        self::assertCount(2, $report);
    }

    public function testByObjectType()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byObjectType($event->key);
        self::assertCount(32, $report["seat"]);
        self::assertCount(2, $report["generalAdmission"]);
        self::assertCount(0, $report["table"]);
        self::assertCount(0, $report["booth"]);
    }

    public function testBySpecificObjectType()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byObjectType($event->key, "seat");
        self::assertCount(32, $report);
    }

    public function testBySpecificNonExistingStatus()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byStatus($event->key, "lolzor");
        self::assertEquals([], $report);
    }

    public function testByCategoryLabel()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byCategoryLabel($event->key);
        self::assertCount(17, $report["Cat1"]);
        self::assertCount(17, $report["Cat2"]);
    }

    public function testBySpecificCategoryLabel()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byCategoryLabel($event->key, "Cat1");
        self::assertCount(17, $report);
    }

    public function testByCategoryKey()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byCategoryKey($event->key);
        self::assertCount(17, $report[9]);
        self::assertCount(17, $report[10]);
    }

    public function testBySpecificCategoryKey()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byCategoryKey($event->key, 9);
        self::assertCount(17, $report);
    }

    public function testByLabel()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byLabel($event->key);
        self::assertCount(1, $report["A-1"]);
        self::assertCount(1, $report["A-2"]);
    }

    public function testBySpecificLabel()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byLabel($event->key, "A-1");
        self::assertCount(1, $report);
    }

    public function testByOrderId()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, "A-1", null, "order1");
        $this->seatsioClient->events->book($event->key, "A-2", null, "order1");
        $this->seatsioClient->events->book($event->key, "A-3", null, "order2");

        $report = $this->seatsioClient->eventReports->byOrderId($event->key);
        self::assertCount(2, $report["order1"]);
        self::assertCount(1, $report["order2"]);
        self::assertCount(31, $report["NO_ORDER_ID"]);
    }

    public function testBySpecificOrderId()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, "A-1", null, "order1");
        $this->seatsioClient->events->book($event->key, "A-2", null, "order1");
        $this->seatsioClient->events->book($event->key, "A-3", null, "order2");

        $report = $this->seatsioClient->eventReports->byOrderId($event->key, "order1");
        self::assertCount(2, $report);
    }

    public function testBySection()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->bySection($event->key);
        self::assertCount(34, $report["NO_SECTION"]);
    }

    public function testBySpecificSection()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->bySection($event->key, "NO_SECTION");
        self::assertCount(34, $report);
    }

    public function testByZone()
    {
        $chartKey = $this->createTestChartWithZones();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byZone($event->key);
        self::assertCount(6032, $report["midtrack"]);
        self::assertEquals("midtrack", $report["midtrack"][0]->zone);
    }

    public function testBySpecificZone()
    {
        $chartKey = $this->createTestChartWithZones();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byZone($event->key, "midtrack");
        self::assertCount(6032, $report);
    }

    public function testByAvailability()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, "A-1");
        $this->seatsioClient->events->book($event->key, "A-2");

        $report = $this->seatsioClient->eventReports->byAvailability($event->key);
        self::assertCount(32, $report["available"]);
        self::assertCount(2, $report["not_available"]);
    }

    public function testByAvailabilityReason()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $this->seatsioClient->events->book($event->key, "A-1");
        $this->seatsioClient->events->book($event->key, "A-2");

        $report = $this->seatsioClient->eventReports->byAvailabilityReason($event->key);
        self::assertCount(32, $report["available"]);
        self::assertCount(2, $report["booked"]);
    }

    public function testBySpecificAvailability()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byAvailability($event->key, "available");
        self::assertCount(34, $report);
    }

    public function testBySpecificAvailabilityReason()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $report = $this->seatsioClient->eventReports->byAvailabilityReason($event->key, "available");
        self::assertCount(34, $report);
    }

    public function testByChannel()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, (new CreateEventParams())->setChannels([
            (new ChannelCreationParams())->setChannelKey("channel1")->setName("channel 1")->setColor("#FF0000")->setIndex(1)->setObjects(["A-1", "A-2"])
        ]));

        $report = $this->seatsioClient->eventReports->byChannel($event->key);

        self::assertCount(2, $report["channel1"]);
        self::assertCount(32, $report["NO_CHANNEL"]);
    }

    public function testBySpecificChannel()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, (new CreateEventParams())->setChannels([
            (new ChannelCreationParams())->setChannelKey("channel1")->setName("channel 1")->setColor("#FF0000")->setIndex(1)->setObjects(["A-1", "A-2"])
        ]));

        $report = $this->seatsioClient->eventReports->byChannel($event->key, 'channel1');

        self::assertCount(2, $report);
    }

    private static function findByLabel(array $report, string $label): EventObjectInfo
    {
        foreach ($report as $items) {
            foreach ($items as $item) {
                if ($item->label === $label) {
                    return $item;
                }
            }
        }
        throw new RuntimeException("no item found with label $label");
    }

    public function testReportItemPriceModifier()
    {
        $event = $this->createEventWithPriceModifiers();

        $report = $this->seatsioClient->eventReports->byLabel($event->key);

        self::assertEquals("aisle", $report["A-1"][0]->priceModifierKey);
        self::assertEquals("Aisle", $report["A-1"][0]->priceModifierName);
        self::assertNull($report["A-3"][0]->priceModifierKey);
        self::assertNull($report["A-3"][0]->priceModifierName);
    }

    public function testByPriceModifier()
    {
        $event = $this->createEventWithPriceModifiers();

        $report = $this->seatsioClient->eventReports->byPriceModifier($event->key);

        self::assertCount(1, $report["aisle"]);
        self::assertEquals("A-1", $report["aisle"][0]->label);
        self::assertCount(1, $report["gold"]);
        self::assertCount(32, $report["NO_PRICE_MODIFIER"]);
    }

    public function testBySpecificPriceModifier()
    {
        $event = $this->createEventWithPriceModifiers();

        $report = $this->seatsioClient->eventReports->byPriceModifier($event->key, "aisle");

        self::assertCount(1, $report);
        self::assertEquals("A-1", $report[0]->label);
    }

    public function testByNoPriceModifier()
    {
        $event = $this->createEventWithPriceModifiers();

        $report = $this->seatsioClient->eventReports->byPriceModifier($event->key, "NO_PRICE_MODIFIER");

        self::assertCount(32, $report);
    }

    private function createEventWithPriceModifiers()
    {
        $chartKey = $this->createTestChart();
        return $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF"), new PriceModifier("gold", "Gold", "#FFD700")])
            ->setObjectPriceModifiers(["A-1" => "aisle", "A-2" => "gold"]));
    }
}
