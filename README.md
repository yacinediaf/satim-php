![Satim](images/satim.png)

# satim-php

A PHP client for the [Satim.dz](https://satim.dz) payment gateway, used for CIB and EDAHABIA card payments in Algeria.

- PHP 8.2+
- Immutable request and response objects
- Guzzle HTTP client with TLS verification enabled and automatic retry on connection failures
- Typed exceptions that share a common `SatimException` interface
- 100% test coverage, PHPStan level max, Pint and Rector

## Installation

```bash
composer require yacinediaf/satim-php:^0.1
```

The current version is `v0.1.3`.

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
    ->withFailUrl('https://example.com/fail') // optional: fallback to the returnUrl
    ->withDescription('Product purchase') // optional
    ->withOrderNumber('1234567890') // optional: it generates random number for you in case if you do not explicitly add one 
    ->withLanguage(Language::AR) // the language on which the satim form gonna be
    ->withSessionTimeout(600) // optional
    ->withUserDefinedField('customer_id', '12345'); // optional

$registration = $satim->register($request);

$registration->orderId;     // the Satim order ID, store it with your order
$registration->orderNumber; // your order number, the one you gave or the one generated for you
$registration->formUrl;     // send the customer to this URL to pay


// 2. After the customer returns from the payment page, confirm the order BY passing the orderId obtained by SATIM to the confirm().
$confirmation = $satim->confirm($orderId);

$confirmation->isSuccessful(); // true when the amount was deposited

// The message to show the customer, as SATIM requires: params.respCode_desc,
// otherwise actionCodeDescription. Null when the gateway sent neither.
echo $confirmation->message();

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
| `confirm(string $orderId)` | `public/acknowledgeTransaction.do` | `OrderResponse` |
| `status(string $orderId)` | `public/acknowledgeTransaction.do` | `OrderResponse` |
| `refund(string $orderId, int $amount)` | `refund.do` | `OrderResponse` |

`confirm()` and `status()` call the same endpoint: the gateway acknowledges the order and returns its status. Calling `status()` therefore also acknowledges the order.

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

`OrderResponse::status()` returns a `PaymentStatus` enum, resolved from the gateway's OrderStatus code (the `OrderStatus` enum). The first matching rule wins:

| Status | When |
|---|---|
| `Successful` | OrderStatus `2`: amount deposited |
| `Refunded` | OrderStatus `4`: transaction refunded |
| `Expired` | actionCode `-2007`: payment session expired |
| `Rejected` | OrderStatus `6` or `-1` (declined), or a gateway error with a declined message or actionCode `2003` |
| `Cancelled` | A gateway error with a cancelled message or actionCode `10` |
| `Pending` | OrderStatus `0`: registered, not paid yet |
| `Failed` | Anything else, including unmapped or missing statuses |

Each state also has a boolean method: `isSuccessful()`, `isPending()`, `isRefunded()`, `isRejected()`, `isCancelled()` and `isExpired()`. `isFailed()` is true for every unsuccessful final state (rejected, cancelled, expired or failed), but not for a pending order.

`message()` returns the text SATIM asks merchants to show the customer: `params.respCode_desc` when present, otherwise `actionCodeDescription`, or null when the gateway sent neither. The package adds no message of its own.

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
