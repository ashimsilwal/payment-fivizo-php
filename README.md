# fivizo/payment-fivizo-sdk

Official PHP SDK by **Fivizo Tech and Marketing** ([payment.fivizo.com](https://payment.fivizo.com)).

- **Free Fonepay API & 0% Charge Per Transaction:** Integrate Fonepay Dynamic QR, eSewa ePay v2, and Khalti ePayment v2 through one unified REST API with **0% per-transaction markup**.
- **Zero Fund Custody:** Fivizo only verifies payments on our server — **we never hold your funds**. Every rupee settles directly into your own respective merchant bank or wallet account.
- **Security Architecture:** AES-256-GCM credential vault, SHA-256 hashed API keys (`sk_live_...` / `sk_test_...`), server-only verification with replay & Refund Guard, and constant-time HMAC-SHA256 `v1` webhook verification (`Webhooks::verify`).

## Installation

```bash
composer require fivizo/payment-fivizo-sdk
```

## Quickstart

```php
<?php

use Fivizo\Fivizo;

$fivizo = new Fivizo($_ENV['FIVIZO_SECRET_KEY']);

$res = $fivizo->payments->create([
    'provider'   => 'auto',
    'amount'     => 1500,
    'order_id'   => 'ORD-10042',
    'return_url' => 'https://yourstore.com/payment/success',
], ['idempotency_key' => 'order-10042']);

echo $res['payment']['checkout_url'];
```

Full documentation: https://payment.fivizo.com/docs/sdks/php
