# Changelog

All notable changes to this package are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.0] - 2026-12-17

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

[Unreleased]: https://github.com/yacinediaf/satim-php/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/yacinediaf/satim-php/releases/tag/v0.1.0
