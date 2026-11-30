<?php

namespace Koderia\Sendbox\DTO;

class SendboxResponse
{
    public function __construct(
        public readonly bool $successful,
        public readonly array $data = [],
        public readonly int $statusCode = 200,
        public readonly ?string $errorMessage = null
    ) {}

    public static function success(array $data, int $statusCode = 200): self
    {
        return new self(
            successful: true,
            data: $data,
            statusCode: $statusCode,
            errorMessage: null
        );
    }

    public static function failure(string $errorMessage, array $data = [], int $statusCode = 400): self
    {
        return new self(
            successful: false,
            data: $data,
            statusCode: $statusCode,
            errorMessage: $errorMessage
        );
    }

    public function isSuccessful(): bool
    {
        return $this->successful;
    }

    public function failed(): bool
    {
        return !$this->successful;
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function getRates(): array
    {
        return $this->data['rates'] ?? [];
    }

    public function getFirstRate(): ?array
    {
        $rates = $this->getRates();
        if (isset($rates[0]) && is_array($rates[0])) {
            return $rates[0];
        }

        return is_array($rates) && !empty($rates) ? $rates : null;
    }

    public function getAmount(): float|int
    {
        return $this->data['amount'] ?? ($this->getFirstRate()['fee'] ?? 0);
    }

    public function getTrackingCode(): ?string
    {
        return $this->data['code'] ?? ($this->data['tracking_code'] ?? null);
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function toArray(): array
    {
        return [
            'successful'    => $this->successful,
            'status_code'   => $this->statusCode,
            'error_message' => $this->errorMessage,
            'data'          => $this->data,
        ];
    }
}
