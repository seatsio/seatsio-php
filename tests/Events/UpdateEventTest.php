<?php

namespace Seatsio\Events;

use Seatsio\Charts\Category;
use Seatsio\LocalDate;
use Seatsio\Seasons\SeasonCreationParams;
use Seatsio\SeatsioClientTest;
use stdClass;

class UpdateEventTest extends SeatsioClientTest
{

    public function testUpdateIsInThePast()
    {
        $chart = $this->seatsioClient->charts->create();
        $season = $this->seatsioClient->seasons->create($chart->key, (new SeasonCreationParams())->setEventKeys(['event1', 'event2']));

        $this->seatsioClient->events->update('event1', UpdateEventParams::create()->setIsInThePast(true));
        $retrievedEvent = $this->seatsioClient->events->retrieve('event1');
        self::assertTrue($retrievedEvent->isInThePast);
        self::assertNotNull($retrievedEvent->updatedOn);
    }

    public function testUpdateEventKey()
    {
        $chart = $this->seatsioClient->charts->create();
        $event = $this->seatsioClient->events->create($chart->key);

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setKey('newKey'));

        $retrievedEvent = $this->seatsioClient->events->retrieve('newKey');
        self::assertEquals($chart->key, $retrievedEvent->chartKey);
        self::assertEquals('newKey', $retrievedEvent->key);
    }

    public function testUpdateName()
    {
        $chart = $this->seatsioClient->charts->create();
        $event = $this->seatsioClient->events->create($chart->key);

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setName('My event'));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals('My event', $retrievedEvent->name);
    }

    public function testUpdateDate()
    {
        $chart = $this->seatsioClient->charts->create();
        $event = $this->seatsioClient->events->create($chart->key);

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setDate(LocalDate::create(2020, 1, 5)));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals(LocalDate::create(2020, 1, 5), $retrievedEvent->date);
    }

    public function testUpdateTableBookingConfig()
    {
        $chartKey = $this->createTestChartWithTables();
        $event = $this->seatsioClient->events->create($chartKey);

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setTableBookingConfig(TableBookingConfig::custom(["T1" => "BY_TABLE", "T2" => "BY_SEAT"])));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals($chartKey, $retrievedEvent->chartKey);
        self::assertEquals($event->key, $retrievedEvent->key);
        self::assertEquals(TableBookingConfig::custom(["T1" => "BY_TABLE", "T2" => "BY_SEAT"]), $retrievedEvent->tableBookingConfig);
    }

    public function testUpdateObjectCategories()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setObjectCategories(["A-1" => 9]));

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setObjectCategories(["A-2" => 10]));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals(["A-2" => 10], $retrievedEvent->objectCategories);
    }

    public function testRemoveObjectCategories()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setObjectCategories(["A-1" => 9]));

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setObjectCategories(new stdClass()));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertNull($retrievedEvent->objectCategories);
    }

    public function testUpdateCategories()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey);
        $eventCategories = [new Category("eventCategory", "event-level category", "#AAABBB")];

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setCategories($eventCategories));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals(4, count($retrievedEvent->categories));
        $eventCategory = current(array_filter($retrievedEvent->categories, function ($category) {
            return $category->key == 'eventCategory';
        }));
        self::assertNotNull($eventCategory);
        self::assertEquals('eventCategory', $eventCategory->key);
        self::assertEquals('event-level category', $eventCategory->label);
        self::assertEquals('#AAABBB', $eventCategory->color);
        self::assertEquals(false, $eventCategory->accessible);

    }

    public function testRemoveCategories()
    {
        $chartKey = $this->createTestChart();
        $eventCategories = [new Category("eventCategory", "event-level category", "#AAABBB")];
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setCategories($eventCategories));

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setCategories([]));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals(3, count($retrievedEvent->categories));
        $eventCategory = current(array_filter($retrievedEvent->categories, function ($category) {
            return $category->key == 'eventCategory';
        }));
        self::assertFalse($eventCategory);
    }

    public function testUpdatePriceModifiers()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()
            ->setPriceModifiers([new PriceModifier("gold", "Gold", "#FFD700")])
            ->setObjectPriceModifiers(["A-2" => "gold"]));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals([new PriceModifier("gold", "Gold", "#FFD700")], $retrievedEvent->priceModifiers);
        self::assertEquals(["A-2" => "gold"], $retrievedEvent->objectPriceModifiers);
    }

    public function testRemoveObjectPriceModifiers()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setObjectPriceModifiers(new stdClass()));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEmpty($retrievedEvent->objectPriceModifiers);
        self::assertEquals([new PriceModifier("aisle", "Aisle", "#00AAFF")], $retrievedEvent->priceModifiers);
    }

    public function testPriceModifiersAreKeptWhenNotPassedIn()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setName("another name"));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals([new PriceModifier("aisle", "Aisle", "#00AAFF")], $retrievedEvent->priceModifiers);
        self::assertEquals(["A-1" => "aisle"], $retrievedEvent->objectPriceModifiers);
    }

    public function testOwnObjectPriceModifiersOfEventInSeason()
    {
        $chartKey = $this->createTestChart();
        $this->seatsioClient->seasons->create($chartKey, (new SeasonCreationParams())
            ->setEventKeys(["event1"])
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF"), new PriceModifier("gold", "Gold", "#FFD700")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));

        $this->seatsioClient->events->update("event1", UpdateEventParams::create()->setObjectPriceModifiers(["A-2" => "gold"]));

        $retrievedEvent = $this->seatsioClient->events->retrieve("event1");
        self::assertEquals(["A-1" => "aisle", "A-2" => "gold"], $retrievedEvent->objectPriceModifiers);
        self::assertEquals(["A-2" => "gold"], $retrievedEvent->ownObjectPriceModifiers);
    }

    public function testRemoveObjectPriceModifiersWithEmptyArray()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setObjectPriceModifiers([]));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEmpty($retrievedEvent->objectPriceModifiers);
    }

    public function testRemoveObjectPriceModifiersWithNull()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));

        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setObjectPriceModifiers(null));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEmpty($retrievedEvent->objectPriceModifiers);
    }

    public function testRemovePriceModifiers()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));

        $this->seatsioClient->events->removePriceModifiers($event->key);

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals([], $retrievedEvent->priceModifiers);
        self::assertEmpty($retrievedEvent->objectPriceModifiers);
    }

    public function testRemoveObjectPriceModifiersKeepsPriceModifiers()
    {
        $chartKey = $this->createTestChart();
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));

        $this->seatsioClient->events->removeObjectPriceModifiers($event->key);

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEmpty($retrievedEvent->objectPriceModifiers);
        self::assertEquals([new PriceModifier("aisle", "Aisle", "#00AAFF")], $retrievedEvent->priceModifiers);
    }

    public function testRemovePriceModifiersOfEventInSeasonKeepsTheSeasonsPriceModifiers()
    {
        $chartKey = $this->createTestChart();
        $season = $this->seatsioClient->seasons->create($chartKey, (new SeasonCreationParams())
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));
        $event = $this->seatsioClient->seasons->createEvents($season->key, null, 1)[0];
        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setObjectPriceModifiers(["A-1" => EventObjectInfo::$NO_PRICE_MODIFIER]));

        $this->seatsioClient->events->removePriceModifiers($event->key);

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals([new PriceModifier("aisle", "Aisle", "#00AAFF")], $retrievedEvent->priceModifiers);
        self::assertEquals(["A-1" => "aisle"], $retrievedEvent->objectPriceModifiers);
        self::assertEmpty($retrievedEvent->ownObjectPriceModifiers);
    }

    public function testRemoveObjectPriceModifiersOfEventInSeasonKeepsTheSeasonsAssignments()
    {
        $chartKey = $this->createTestChart();
        $season = $this->seatsioClient->seasons->create($chartKey, (new SeasonCreationParams())
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));
        $event = $this->seatsioClient->seasons->createEvents($season->key, null, 1)[0];
        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setObjectPriceModifiers(["A-1" => EventObjectInfo::$NO_PRICE_MODIFIER]));

        $this->seatsioClient->events->removeObjectPriceModifiers($event->key);

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);
        self::assertEquals(["A-1" => "aisle"], $retrievedEvent->objectPriceModifiers);
        self::assertEmpty($retrievedEvent->ownObjectPriceModifiers);
    }

    public function testSeasonDataHasTheSeasonsObjectPriceModifiers()
    {
        $chartKey = $this->createTestChart();
        $season = $this->seatsioClient->seasons->create($chartKey, (new SeasonCreationParams())
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF"), new PriceModifier("gold", "Gold", "#FFD700")])
            ->setObjectPriceModifiers(["A-1" => "aisle"]));
        $event = $this->seatsioClient->seasons->createEvents($season->key, null, 1)[0];
        $this->seatsioClient->events->update($event->key, UpdateEventParams::create()->setObjectPriceModifiers(["A-2" => "gold"]));

        $retrievedEvent = $this->seatsioClient->events->retrieve($event->key);

        self::assertEquals(["A-1" => "aisle"], $retrievedEvent->season->objectPriceModifiers);
    }
}
