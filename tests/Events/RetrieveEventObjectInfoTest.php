<?php

namespace Seatsio\Events;

use Seatsio\SeatsioClientTest;

class RetrieveEventObjectInfoTest extends SeatsioClientTest
{

    public function test()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);

        $objectInfo = $this->seatsioClient->events->retrieveObjectInfo($event->key, "A-1");
        self::assertEquals(EventObjectInfo::$FREE, $objectInfo->status);
        self::assertNull($objectInfo->ticketType);
        self::assertNull($objectInfo->extraData);
        self::assertTrue($objectInfo->forSale);
    }

    public function testPriceModifier()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));

        $objectInfo = $this->seatsioClient->events->retrieveObjectInfo($event->key, "A-1");

        self::assertEquals("aisle", $objectInfo->priceModifierKey);
        self::assertEquals("Aisle", $objectInfo->priceModifierName);
    }
}
