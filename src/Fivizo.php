<?php

declare(strict_types=1);

namespace Fivizo;

class Fivizo
{
    public PaymentsResource $payments;
    private string $apiKey;
    private string $baseUrl;
    private int $timeout;
    private int $maxRetries;

    public function __construct(string $apiKey, array $options = [])
    {
        $cleanKey = trim($apiKey);
        if ($cleanKey === '') {
            throw new FivizoException('Fivizo apiKey (sk_live_... or sk_test_...) is required', 401);
        }
        $this->apiKey = $cleanKey;
        $this->baseUrl = rtrim((string) ($options['base_url'] ?? 'https://payment.fivizo.com'), '/');
        $this->timeout = (int) ($options['timeout'] ?? 30);
        $this->maxRetries = (int) ($options['max_retries'] ?? 2);
        $this->payments = new PaymentsResource($this);
    }

    public function request(
        string $method,
        string $path,
        array $body = [],
        ?string $idempotencyKey = null
    ): array {
        $lastError = 'Network error calling Fivizo API';
        for ($attempt = 0; $attempt <= $this->maxRetries; $attempt++) {
            $ch = curl_init($this->baseUrl . $path);
            $headers = ['Authorization: Bearer ' . $this->apiKey];
            if ($method === 'POST') {
                $headers[] = 'Content-Type: application/json';
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
            }
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_HTTPHEADER => $headers,
            ]);

            $raw = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($raw === false) {
                $lastError = $curlErr ?: 'cURL transport error';
                if ($attempt < $this->maxRetries) {
                    usleep(300_000 * ($attempt + 1));
                    continue;
                }
                throw new FivizoException($lastError, 500);
            }

            $decoded = json_decode((string) $raw, true);
            $payload = is_array($decoded) ? $decoded : [];

            if ($status >= 200 && $status < 300) {
                return $payload;
            }

            $msg = (string) ($payload['error'] ?? $payload['message'] ?? "Request failed ({$status})");
            $code = isset($payload['code']) ? (string) $payload['code'] : null;
            $limit = isset($payload['limit']) && is_array($payload['limit']) ? $payload['limit'] : null;

            if (($status === 429 || $status >= 500) && $attempt < $this->maxRetries) {
                usleep(300_000 * ($attempt + 1));
                continue;
            }

            throw new FivizoException($msg, $status, $code, $limit);
        }

        throw new FivizoException($lastError, 500);
    }
}
