<?php

declare(strict_types=1);

namespace Fivizo;

class PaymentsResource
{
    private Fivizo $client;

    public function __construct(Fivizo $client)
    {
        $this->client = $client;
    }

    public function create(array $params, ?string $idempotencyKey = null): array
    {
        return $this->client->request('POST', '/api/v1/payments', $params, $idempotencyKey);
    }

    public function retrieve(string $refCode, bool $sync = false): array
    {
        $qs = $sync ? '?sync=1' : '';
        return $this->client->request(
            'GET',
            '/api/v1/payments/' . rawurlencode($refCode) . $qs
        );
    }

    public function cancel(string $refCode, ?string $idempotencyKey = null): array
    {
        return $this->client->request(
            'POST',
            '/api/v1/payments/' . rawurlencode($refCode) . '/cancel',
            [],
            $idempotencyKey
        );
    }
}
