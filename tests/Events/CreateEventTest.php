<?php

namespace Seatsio\Events;

use Seatsio\Charts\Category;
use Seatsio\Events\Channel;
use Seatsio\Events\ChannelCreationParams;
use Seatsio\LocalDate;
use Seatsio\SeatsioClientTest;

class CreateEventTest extends SeatsioClientTest
{

    public function testOnlyChartKeyIsRequired()
    {
        $chartKey = $this->createTestChart();

        $event = $this->seatsioClient->events->create($chartKey);

        self::assertNotNull($event->key);
        self::assertNotNull($event->id);
        self::assertNull($event->name);
        self::assertNull($event->date);
        self::assertEquals($chartKey, $event->chartKey);
        self::assertEquals(TableBookingConfig::inherit(), $event->tableBookingConfig);
        self::assertTrue($event->supportsBestAvailable);
        self::assertNotNull($event->createdOn);
        self::assertNull($event->forSaleConfig);
        self::assertNull($event->updatedOn);
    }

    public function testEventKeyCanBePassedIn()
    {
        $chartKey = $this->createTestChart();

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setKey('eventje'));

        self::assertEquals('eventje', $event->key);
    }

    public function testTableBookingConfigCustomCanBePassedIn()
    {
        $chartKey = $this->createTestChartWithTables();

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setTableBookingConfig(TableBookingConfig::custom(["T1" => "BY_TABLE", "T2" => "BY_SEAT"])));

        self::assertNotNull($event->key);
        self::assertEquals(TableBookingConfig::custom(["T1" => "BY_TABLE", "T2" => "BY_SEAT"]), $event->tableBookingConfig);
    }

    public function testTableBookingConfigInheritCanBePassedIn()
    {
        $chartKey = $this->createTestChartWithTables();

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setTableBookingConfig(TableBookingConfig::inherit()));

        self::assertNotNull($event->key);
        self::assertEquals(TableBookingConfig::inherit(), $event->tableBookingConfig);
    }

    public function testObjectCategoriesCanBePassedIn()
    {
        $chartKey = $this->createTestChart();

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setObjectCategories(["A-1" => 10]));

        self::assertEquals(["A-1" => 10], $event->objectCategories);
    }

    public function testCategoriesCanBePassedIn()
    {
        $chartKey = $this->createTestChart();

        $category = new Category("eventCategory", "event-level category", "#AAABBB");
        $categories = [
            $category
        ];
        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setCategories($categories));

        self::assertEquals(4, count($event->categories));
        $eventCategory = current(array_filter($event->categories, function ($category) {
            return $category->key == 'eventCategory';
        }));
        self::assertNotNull($eventCategory);
        self::assertEquals('eventCategory', $eventCategory->key);
        self::assertEquals('event-level category', $eventCategory->label);
        self::assertEquals('#AAABBB', $eventCategory->color);
        self::assertEquals(false, $eventCategory->accessible);
    }

    public function testNameCanBePassedIn()
    {
        $chartKey = $this->createTestChart();

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setName('My event'));

        self::assertEquals('My event', $event->name);
    }

    public function testDateCanBePassedIn()
    {
        $chartKey = $this->createTestChart();

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setDate(LocalDate::create(2022, 1, 5)));

        self::assertEquals(LocalDate::create(2022, 1, 5), $event->date);
    }

    public function testChannelsCanBePassedIn()
    {
        $chartKey = $this->createTestChart();
        $channels = [
            (new ChannelCreationParams())->setChannelKey("channelKey1")->setName("channel 1")->setColor("#FF0000")->setIndex(1)->setObjects(["A-1", "A-2"])->setAreaPlaces(["GA1" => 3]),
            (new ChannelCreationParams())->setChannelKey("channelKey2")->setName("channel 2")->setColor("#00FFFF")->setIndex(2)->setObjects([])
        ];

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setChannels($channels));

        $eventChannels = $event->channels;
        self::assertEquals([
            new Channel("channelKey1", $eventChannels[0]->id, "channel 1", "#FF0000", 1, ["A-1", "A-2"], ["GA1" => 3]),
            new Channel("channelKey2", $eventChannels[1]->id, "channel 2", "#00FFFF", 2, [], [])
        ], $eventChannels);
    }

    public function testForSaleConfigCanBePassedIn()
    {
        $chartKey = $this->createTestChart();
        $forSaleConfig = new ForSaleConfig(true, ["A-1"], ["GA1" => 3], ["Cat1"]);

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()->setForSaleConfig($forSaleConfig));

        self::assertEquals($forSaleConfig, $event->forSaleConfig);
    }

    public function testPriceModifiersCanBePassedIn()
    {
        $chartKey = $this->createTestChart();

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([new PriceModifier("aisle", "Aisle", "#00AAFF"), new PriceModifier("gold", "Gold")])
            ->setObjectPriceModifiers(["A-1" => "aisle", "A-2" => "gold"]));

        self::assertCount(2, $event->priceModifiers);
        self::assertEquals(new PriceModifier("aisle", "Aisle", "#00AAFF"), $event->priceModifiers[0]);
        self::assertEquals("gold", $event->priceModifiers[1]->key);
        self::assertEquals("Gold", $event->priceModifiers[1]->name);
        self::assertNotNull($event->priceModifiers[1]->color);
        self::assertEquals(["A-1" => "aisle", "A-2" => "gold"], $event->objectPriceModifiers);
    }

    public function testNoPriceModifiersByDefault()
    {
        $chartKey = $this->createTestChart();

        $event = $this->seatsioClient->events->create($chartKey);

        self::assertEquals([], $event->priceModifiers);
        self::assertEmpty($event->objectPriceModifiers);
    }

    public function testPriceModifiersWithNonSequentialKeysAreSentAsList()
    {
        $chartKey = $this->createTestChart();

        $event = $this->seatsioClient->events->create($chartKey, CreateEventParams::create()
            ->setPriceModifiers([1 => new PriceModifier("aisle", "Aisle", "#00AAFF")]));

        self::assertEquals([new PriceModifier("aisle", "Aisle", "#00AAFF")], $event->priceModifiers);
    }
}
