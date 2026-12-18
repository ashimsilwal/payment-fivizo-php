<?php

declare(strict_types=1);

namespace Fivizo;

class Webhooks
{
    public static function verifySignature(
        string $rawBody,
        ?string $signatureHeader,
        string $webhookSecret
    ): bool {
        if (!$signatureHeader || !$webhookSecret) {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);
        return hash_equals(strtolower(trim($expected)), strtolower(trim($signatureHeader)));
    }

    public static function constructEvent(
        string $rawBody,
        ?string $signatureHeader,
        string $webhookSecret
    ): array {
        if (!self::verifySignature($rawBody, $signatureHeader, $webhookSecret)) {
            throw new FivizoException('Invalid X-Fivizo-Signature webhook signature', 401);
        }
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            throw new FivizoException('Invalid JSON webhook payload', 400);
        }
        return $decoded;
    }
}
