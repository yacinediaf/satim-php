# Changelog

All notable changes to this package are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.2.0] - 2026-12-27

### Added

- `OrderResponse::message()`, returning `params.respCode_desc` when present, otherwise `actionCodeDescription`, or null, following SATIM's convention.

### Removed

- `OrderResponse::successMessage()` and `OrderResponse::errorMessage()`, along with their built-in fallback texts (including the bilingual rejection notice). Use `message()` instead.

## [0.1.3] - 2026-12-24

### Changed

- Guzzle 8 is now supported: the `guzzlehttp/guzzle` requirement is `^7.8 || ^8.0`.

## [0.1.2] - 2026-12-24

### Added

- `OrderResponse::amount()`, `OrderResponse::actionCode()` and `OrderResponse::actionCodeDescription()` accessors.

### Changed

- `OrderStatus` is now an int-backed enum: `OrderStatus::Deposited->value` is `2` instead of `'2'`.

## [0.1.1] - 2026-12-22

### Added

- `OrderResponse::respCode()` accessor, read from `params.respCode`.

## [0.1.0] - 2026-12-22

### Changed

- `Environment::Test` now points to `https://test2.satim.dz/payment/rest`.
- `confirm()` and `status()` now call `public/acknowledgeTransaction.do`, which confirms the order and returns its status. As a result, `status()` also acknowledges the order.

## [0.1.0-rc.2] - 2026-12-17

### Added

- `OrderStatus` enum naming the gateway OrderStatus codes the package maps.
- `PaymentStatus::Pending` and `OrderResponse::isPending()` for orders registered but not paid yet.

### Changed

- Payment statuses follow the gateway's OrderStatus table. OrderStatus `6` and `-1` (declined) are now reported as rejected, and statuses `1` and `3` are no longer mapped.
- The status flags (`isSuccessful()`, `isRejected()` and the others) are derived from `status()`, so they can no longer contradict each other.
- `isFailed()` no longer counts pending orders as failed.

### Fixed

- OrderStatus `0` (registered, not paid) was reported as a successful payment.

## [0.1.0-rc.1] - 2026-12-17

### Added

- `Satim` client with `register()`, `confirm()`, `status()` and `refund()` operations.
- `Satim::create()` factory for the test and production environments.
- Immutable `PaymentRequest` value object with validation on construction and `with*()` methods.
- `Credentials` value object that masks the password in debug output.
- `Environment`, `Currency` and `Language` enums.
- `RegisterResponse` result object, carrying the Satim order ID, the merchant order number (given or generated) and the payment form URL.
- `OrderResponse` result object, with status helpers, card and order accessors, and the raw gateway error code and message.
- `PaymentStatus` enum resolving an order to successful, refunded, rejected, cancelled, expired or failed.
- `GatewayClient` on Guzzle, with a 10 second timeout, TLS verification enabled, and retries on connection failures.
- Typed exceptions implementing the `SatimException` interface.

[Unreleased]: https://github.com/yacinediaf/satim-php/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/yacinediaf/satim-php/compare/v0.1.3...v0.2.0
[0.1.3]: https://github.com/yacinediaf/satim-php/compare/v0.1.2...v0.1.3
[0.1.2]: https://github.com/yacinediaf/satim-php/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/yacinediaf/satim-php/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/yacinediaf/satim-php/compare/v0.1.0-rc.2...v0.1.0
[0.1.0-rc.2]: https://github.com/yacinediaf/satim-php/compare/v0.1.0-rc.1...v0.1.0-rc.2
[0.1.0-rc.1]: https://github.com/yacinediaf/satim-php/releases/tag/v0.1.0-rc.1
