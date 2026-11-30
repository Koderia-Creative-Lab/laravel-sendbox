<?php

namespace Koderia\Sendbox;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Koderia\Sendbox\DTO\SendboxResponse;
use Throwable;

class SendboxClient
{
    protected ?string $apiToken;
    protected ?string $apiSecret;
    protected string $baseUrl;
    protected int $timeout;
    protected bool $logging;

    public function __construct(array $config = [])
    {
        $this->apiToken = $config['api_token'] ?? null;
        $this->apiSecret = $config['api_secret'] ?? null;
        $this->baseUrl = rtrim((string) ($config['url'] ?? 'https://live.sendbox.co/v1'), '/');
        $this->timeout = (int) ($config['timeout'] ?? 30);
        $this->logging = (bool) ($config['logging'] ?? true);
    }

    /**
     * Request a shipping delivery quote.
     */
    public function getShippingQuote(array $payload): SendboxResponse
    {
        return $this->post('/shipping/shipment_delivery_quote', $payload);
    }

    /**
     * Create a new shipment.
     */
    public function createShipment(array $payload): SendboxResponse
    {
        return $this->post('/shipping/shipments', $payload);
    }

    /**
     * Track an existing shipment by code.
     */
    public function trackShipment(string $shipmentCode): SendboxResponse
    {
        return $this->post('/shipping/tracking', ['code' => $shipmentCode]);
    }

    /**
     * Bill/pay for a shipment by code.
     */
    public function billShipment(string $shipmentCode): SendboxResponse
    {
        return $this->post('/shipping/bill_shipment', ['code' => $shipmentCode]);
    }

    /**
     * Execute a POST request against the Sendbox API.
     */
    protected function post(string $path, array $payload): SendboxResponse
    {
        $url = $this->baseUrl . $path;

        $this->logInfo("Sendbox request to {$path}", ['payload' => $payload]);

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => (string) $this->apiToken,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ])
                ->post($url, $payload);

            $data = $response->json() ?: (json_decode($response->body(), true) ?: []);

            if ($response->successful()) {
                $this->logInfo("Sendbox response from {$path}", ['response' => $data]);
                return SendboxResponse::success($data, $response->status());
            }

            $errorMessage = $data['message'] ?? $data['error'] ?? "Sendbox API error ({$response->status()})";
            $this->logError("Sendbox error from {$path}: {$errorMessage}", ['response' => $data]);

            return SendboxResponse::failure($errorMessage, $data, $response->status());
        } catch (Throwable $e) {
            $this->logError("Sendbox exception on {$path}: {$e->getMessage()}");
            return SendboxResponse::failure($e->getMessage(), [], 500);
        }
    }

    protected function logInfo(string $message, array $context = []): void
    {
        if ($this->logging) {
            Log::info($message, $context);
        }
    }

    protected function logError(string $message, array $context = []): void
    {
        if ($this->logging) {
            Log::error($message, $context);
        }
    }
}
