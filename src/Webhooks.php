<?php

declare(strict_types=1);

namespace Fivizo;

class Webhooks
{
    public static function verifySignature(
        string $rawBody,
        ?string $signatureHeader,
        string $webhookSecret,
        int $toleranceSeconds = 300
    ): bool {
        if (!$signatureHeader || !$webhookSecret) {
            return false;
        }
        $header = trim($signatureHeader);
        if (str_contains($header, 'v1=')) {
            $parts = [];
            foreach (explode(',', $header) as $kv) {
                $eq = strpos($kv, '=');
                if ($eq !== false) {
                    $parts[trim(substr($kv, 0, $eq))] = trim(substr($kv, $eq + 1));
                }
            }
            if (!isset($parts['t'], $parts['v1']) || !ctype_digit($parts['t'])) {
                return false;
            }
            $ts = (int) $parts['t'];
            if (abs(time() - $ts) > $toleranceSeconds) {
                return false;
            }
            $expected = hash_hmac('sha256', $ts . '.' . $rawBody, $webhookSecret);
            return hash_equals(strtolower($expected), strtolower($parts['v1']));
        }
        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);
        return hash_equals(strtolower($expected), strtolower($header));
    }

    public static function constructEvent(
        string $rawBody,
        ?string $signatureHeader,
        string $webhookSecret,
        int $toleranceSeconds = 300
    ): array {
        if (!self::verifySignature($rawBody, $signatureHeader, $webhookSecret, $toleranceSeconds)) {
            throw new FivizoException('Invalid or expired X-Fivizo-Signature webhook signature', 401);
        }
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            throw new FivizoException('Invalid JSON webhook payload', 400);
        }
        return $decoded;
    }
}
