<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Response;

/**
 * The result of confirm(), status() and refund().
 *
 * Status flags follow the Satim gateway rules: OrderStatus 2 or 0 is a success,
 * 4 is a refund, 3 signals a rejection, and actionCode and error messages identify
 * cancellations and expirations.
 */
final readonly class OrderResponse
{
    private const REJECTED_MESSAGE = '« Votre transaction a été rejetée/ Your transaction was rejected/ تم رفض معاملتك »';
    private const REFUNDED_MESSAGE = 'Payment was refunded';
    private const SUCCESS_MESSAGE = 'Payment was successful';
    private const FAILED_MESSAGE = 'Payment failed';

    /**
     * @param array<array-key, mixed> $raw the decoded gateway response
     */
    public function __construct(private array $raw) {}

    /**
     * @return array<array-key, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }

    public function orderId(): ?string
    {
        return $this->field('orderId');
    }

    public function ipAddress(): ?string
    {
        return $this->field('Ip');
    }

    public function cardHolderName(): ?string
    {
        return $this->field('cardholderName');
    }

    public function cardExpiry(): ?string
    {
        return $this->field('expiration');
    }

    public function cardPan(): ?string
    {
        return $this->field('Pan');
    }

    public function approvalCode(): ?string
    {
        return $this->field('approvalCode');
    }

    /**
     * The raw gateway error code (errorCode or ErrorCode). The gateway sends "0" when there
     * is no error, and null is returned when the field is absent.
     */
    public function gatewayCode(): ?string
    {
        return ErrorFields::code($this->raw);
    }

    /**
     * The raw gateway error message (errorMessage or ErrorMessage).
     */
    public function gatewayMessage(): ?string
    {
        return ErrorFields::message($this->raw);
    }

    public function status(): PaymentStatus
    {
        return match (true) {
            $this->isSuccessful() => PaymentStatus::Successful,
            $this->isRefunded() => PaymentStatus::Refunded,
            $this->isRejected() => PaymentStatus::Rejected,
            $this->isCancelled() => PaymentStatus::Cancelled,
            $this->isExpired() => PaymentStatus::Expired,
            default => PaymentStatus::Failed,
        };
    }

    public function isSuccessful(): bool
    {
        return in_array($this->field('OrderStatus'), ['2', '0'], true);
    }

    public function isRefunded(): bool
    {
        return $this->field('OrderStatus') === '4';
    }

    public function isRejected(): bool
    {
        if ($this->gatewayCode() === '0') {
            return false;
        }

        if (str_contains($this->gatewayMessage() ?? '', 'Payment is declined')) {
            return true;
        }

        if ($this->field('actionCode') === '2003') {
            return true;
        }

        return $this->field('OrderStatus') === '3';
    }

    public function isCancelled(): bool
    {
        if ($this->gatewayCode() === '0') {
            return false;
        }

        return str_contains($this->gatewayMessage() ?? '', 'Payment is cancelled')
            || $this->field('actionCode') === '10';
    }

    public function isExpired(): bool
    {
        return $this->field('actionCode') === '-2007';
    }

    /**
     * True for every state that is neither a success nor a refund.
     */
    public function isFailed(): bool
    {
        return ! $this->isSuccessful() && ! $this->isRefunded();
    }

    public function successMessage(): string
    {
        if (! $this->isSuccessful()) {
            return $this->errorMessage();
        }

        return self::firstNonEmpty($this->param('respCode_desc'), $this->field('actionCodeDescription'))
            ?? self::SUCCESS_MESSAGE;
    }

    public function errorMessage(): string
    {
        if ($this->isRejected()) {
            return self::REJECTED_MESSAGE;
        }

        if ($this->isRefunded()) {
            return self::REFUNDED_MESSAGE;
        }

        return self::firstNonEmpty($this->param('respCode_desc'), $this->field('actionCodeDescription'))
            ?? self::FAILED_MESSAGE;
    }

    private function field(string $key): ?string
    {
        return self::scalar($this->raw[$key] ?? null);
    }

    private function param(string $key): ?string
    {
        $params = $this->raw['params'] ?? null;

        return is_array($params) ? self::scalar($params[$key] ?? null) : null;
    }

    private static function scalar(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }

    private static function firstNonEmpty(?string ...$values): ?string
    {
        foreach ($values as $value) {
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
