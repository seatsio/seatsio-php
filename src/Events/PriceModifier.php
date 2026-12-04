<?php

namespace Seatsio\Events;

class PriceModifier
{
    /**
     * @var string
     */
    public $key;

    /**
     * @var string
     */
    public $name;

    /**
     * @var string|null
     */
    public $color;

    public function __construct(string $key, string $name, ?string $color = null)
    {
        $this->key = $key;
        $this->name = $name;
        $this->color = $color;
    }

    public function toArray(): array
    {
        $result = ['key' => $this->key, 'name' => $this->name];
        if ($this->color !== null) {
            $result['color'] = $this->color;
        }
        return $result;
    }
}
