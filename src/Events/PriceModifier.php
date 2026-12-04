<?php

namespace Seatsio\Events;

use JsonSerializable;

class PriceModifier implements JsonSerializable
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

    public function jsonSerialize(): array
    {
        $json = ['key' => $this->key, 'name' => $this->name];
        if ($this->color !== null) {
            $json['color'] = $this->color;
        }
        return $json;
    }
}
