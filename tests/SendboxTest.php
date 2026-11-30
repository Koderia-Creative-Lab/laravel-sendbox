<?php

namespace Koderia\Sendbox\Tests;

use Illuminate\Support\Facades\Http;
use Koderia\Sendbox\SendboxClient;
use Tests\TestCase;

class SendboxTest extends TestCase
{
    protected SendboxClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = new SendboxClient([
            'api_token'  => 'SB_TEST_TOKEN',
            'api_secret' => 'SB_TEST_SECRET',
            'url'        => 'https://live.sendbox.co/v1',
            'logging'    => false,
        ]);
    }

    public function test_get_shipping_quote_success(): void
    {
        Http::fake([
            'https://live.sendbox.co/v1/shipping/shipment_delivery_quote' => Http::response([
                'amount' => 3500,
                'rates'  => [
                    ['courier_id' => 'courier_1', 'name' => 'GIGL', 'fee' => 3500],
                    ['courier_id' => 'courier_2', 'name' => 'DHL', 'fee' => 5500],
                ],
            ], 200),
        ]);

        $response = $this->client->getShippingQuote([
            'origin_city'      => 'Lagos',
            'destination_city' => 'Abuja',
            'weight'           => 2,
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertEquals(3500, $response->getAmount());
        $this->assertCount(2, $response->getRates());
        $this->assertEquals('GIGL', $response->getFirstRate()['name']);
    }

    public function test_create_shipment_success(): void
    {
        Http::fake([
            'https://live.sendbox.co/v1/shipping/shipments' => Http::response([
                'code'   => 'SBX123456',
                'status' => 'pending',
            ], 200),
        ]);

        $response = $this->client->createShipment([
            'origin_name'         => 'Sender',
            'destination_name'    => 'Recipient',
            'selected_courier_id' => 'courier_1',
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertEquals('SBX123456', $response->getTrackingCode());
    }

    public function test_track_shipment_success(): void
    {
        Http::fake([
            'https://live.sendbox.co/v1/shipping/tracking' => Http::response([
                'code'        => 'SBX123456',
                'status_code' => 'in_transit',
            ], 200),
        ]);

        $response = $this->client->trackShipment('SBX123456');

        $this->assertTrue($response->isSuccessful());
        $this->assertEquals('in_transit', $response->getData()['status_code']);
    }

    public function test_bill_shipment_success(): void
    {
        Http::fake([
            'https://live.sendbox.co/v1/shipping/bill_shipment' => Http::response([
                'code'   => 'SBX123456',
                'billed' => true,
            ], 200),
        ]);

        $response = $this->client->billShipment('SBX123456');

        $this->assertTrue($response->isSuccessful());
        $this->assertTrue($response->getData()['billed']);
    }

    public function test_handles_api_error_gracefully(): void
    {
        Http::fake([
            'https://live.sendbox.co/v1/shipping/shipment_delivery_quote' => Http::response([
                'message' => 'Invalid destination state',
            ], 422),
        ]);

        $response = $this->client->getShippingQuote(['origin_city' => 'Lagos']);

        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->failed());
        $this->assertEquals(422, $response->statusCode);
        $this->assertEquals('Invalid destination state', $response->getErrorMessage());
    }
}
