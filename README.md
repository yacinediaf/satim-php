# satim-php

A PHP client for the [Satim.dz](https://satim.dz) payment gateway, used for CIB and EDAHABIA card payments in Algeria.

- PHP 8.2+
- Immutable request and response objects
- Guzzle HTTP client with TLS verification enabled and automatic retry on connection failures
- Typed exceptions that share a common `SatimException` interface
- 100% test coverage, PHPStan level max, Pint and Rector

## Installation

```bash
composer require yacinediaf/satim-php
```

## Quick start

```php
use YacineDiaf\Satim\Config\Credentials;
use YacineDiaf\Satim\Config\Currency;
use YacineDiaf\Satim\Config\Environment;
use YacineDiaf\Satim\Config\Language;
use YacineDiaf\Satim\Payment\PaymentRequest;
use YacineDiaf\Satim\Satim;

$satim = Satim::create(
    new Credentials('username', 'password', 'terminal-id'),
    Environment::Test,
    Language::FR,
);

// 1. Register the order (amounts are in DZD).
$request = PaymentRequest::create(1000, 'https://example.com/success')
    ->withFailUrl('https://example.com/fail')
    ->withDescription('Product purchase')
    ->withOrderNumber('1234567890')
    ->withLanguage(Language::AR)
    ->withSessionTimeout(600)
    ->withUserDefinedField('customer_id', '12345');

$registration = $satim->register($request);

$registration->orderId;     // the Satim order ID, store it with your order
$registration->orderNumber; // your order number, the one you gave or the one generated for you
$registration->formUrl;     // send the customer to this URL to pay

// In your controller, redirect the customer:
// header('Location: ' . $registration->formUrl); exit;

// 2. After the customer returns from the payment page, confirm the order.
$confirmation = $satim->confirm($orderId);

if ($confirmation->isSuccessful()) {
    echo $confirmation->successMessage();
} else {
    echo $confirmation->errorMessage();
}

// 3. Check the status at any time.
$status = $satim->status($orderId)->status(); // PaymentStatus enum

// 4. Refund (amount in DZD, must be positive).
$refund = $satim->refund($orderId, 500);
$refund->isRefunded();
```

## Operations

| Method | Gateway endpoint | Returns |
|---|---|---|
| `register(PaymentRequest $request)` | `register.do` | `RegisterResponse` |
| `confirm(string $orderId)` | `confirmOrder.do` | `OrderResponse` |
| `status(string $orderId)` | `getOrderStatus.do` | `OrderResponse` |
| `refund(string $orderId, int $amount)` | `refund.do` | `OrderResponse` |

## Payment request rules

| Option | Rule | Default |
|---|---|---|
| amount | Positive integer, in DZD. Sent as centimes. | required |
| returnUrl | Valid URL | required |
| failUrl | Valid URL | returnUrl |
| description | At most 598 characters | none |
| orderNumber | Exactly 10 digits, as a string | random |
| currency | `Currency::DZD`, `USD` or `EUR` | `DZD` |
| language | `Language::FR`, `AR` or `EN` | `FR` |
| sessionTimeout | 600 to 86400 seconds | none |
| userDefinedFields | String keys. A `force_terminal_id` key overrides the configured terminal. | none |

## Order status

`OrderResponse::status()` returns a `PaymentStatus` enum:

| Status | Meaning |
|---|---|
| `Successful` | OrderStatus `2` or `0` |
| `Refunded` | OrderStatus `4` |
| `Rejected` | Declined message, actionCode `2003`, or OrderStatus `3` with an error |
| `Cancelled` | Cancelled message, or actionCode `10` |
| `Expired` | actionCode `-2007` |
| `Failed` | Anything else, including pending orders |

Each state also has a boolean method: `isSuccessful()`, `isRefunded()`, `isRejected()`, `isCancelled()`, `isExpired()` and `isFailed()`.

The raw gateway error is available through `gatewayCode()` and `gatewayMessage()`, and the full decoded response through `raw()`.

## Errors

Every exception implements `YacineDiaf\Satim\Exception\SatimException`.

| Exception | When |
|---|---|
| `InvalidArgumentException` | A request value breaks a validation rule, or an order ID is missing |
| `InvalidCredentialsException` | Gateway error 5 (access denied) |
| `InvalidOrderException` | Gateway error 6 (unknown order) |
| `GatewayException` | `register()` was refused. Exposes `gatewayCode` and `gatewayMessage`. |
| `TransportException` | The gateway could not be reached after retries |
| `UnexpectedResponseException` | HTTP error, invalid JSON, or a missing field in the response |

```php
use YacineDiaf\Satim\Exception\SatimException;

try {
    $satim->register($request);
} catch (SatimException $e) {
    // log and show a generic message
}
```

## Testing

Tests use Guzzle's `MockHandler`, so no network call is made:

```php
use GuzzleHttp\Handler\MockHandler;
use YacineDiaf\Satim\Http\GatewayClient;

$gateway = GatewayClient::create(Environment::Test, GatewayClient::defaultHandlerStack(new MockHandler([
    new \GuzzleHttp\Psr7\Response(200, [], json_encode(['errorCode' => '0', 'OrderStatus' => '2'])),
])));
$satim = new Satim(new Credentials('u', 'p', 't'), $gateway);
```

## Security notes

- Keep credentials in environment variables or a secrets manager, never in source control.
- The password is masked in `var_dump()` output, but exception messages and logs should still be reviewed.
- Always confirm the order server-side on the return URL. Do not trust query parameters from the browser.

## Development

```bash
composer install
composer test        # lint, types, refactor check and unit tests with coverage
composer lint        # apply Pint fixes
composer refactor    # apply Rector fixes
```

## License

MIT. See [LICENSE.md](LICENSE.md). This project started as a fork of `PiteurStudio/satim-php`, and the original copyright is retained.
