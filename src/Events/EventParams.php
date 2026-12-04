<?php

namespace Seatsio\Events;

abstract class EventParams
{
    /**
     * @var string
     */
    public $eventKey;

    /**
     * @var string
     */
    public $name;

    /**
     * @var bool|object|array
     */
    public $tableBookingConfig;

    /**
     * @var array
     */
    public $objectCategories;

    /**
     * @var array
     */
    public $categories;

    /**
     * @var array|object
     */
    public $objectPriceModifiers;

    /**
     * @var \Seatsio\Events\PriceModifier[]
     */
    public $priceModifiers;

    public function setKey(string $key): self
    {
        $this->eventKey = $key;
        return $this;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function setTableBookingConfig(TableBookingConfig $tableBookingConfig): self
    {
        $this->tableBookingConfig = $tableBookingConfig;
        return $this;
    }

    public function setObjectCategories($objectCategories): self
    {
        $this->objectCategories = $objectCategories;
        return $this;
    }

    /**
     * @param \Seatsio\Charts\Category[] $categories
     */
    public function setCategories(array $categories): self
    {
        $this->categories = $categories;
        return $this;
    }

    /**
     * @param array|object $objectPriceModifiers map of object label to price modifier key. Pass an empty object to remove all assignments.
     */
    public function setObjectPriceModifiers($objectPriceModifiers): self
    {
        $this->objectPriceModifiers = $objectPriceModifiers;
        return $this;
    }

    /**
     * @param \Seatsio\Events\PriceModifier[] $priceModifiers
     */
    public function setPriceModifiers(array $priceModifiers): self
    {
        $this->priceModifiers = $priceModifiers;
        return $this;
    }
}
