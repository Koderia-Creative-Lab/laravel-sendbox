<?php

namespace Koderia\Sendbox\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Koderia\Sendbox\DTO\SendboxResponse getShippingQuote(array $payload)
 * @method static \Koderia\Sendbox\DTO\SendboxResponse createShipment(array $payload)
 * @method static \Koderia\Sendbox\DTO\SendboxResponse trackShipment(string $shipmentCode)
 * @method static \Koderia\Sendbox\DTO\SendboxResponse billShipment(string $shipmentCode)
 *
 * @see \Koderia\Sendbox\SendboxClient
 */
class Sendbox extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'sendbox';
    }
}
