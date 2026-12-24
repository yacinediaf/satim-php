<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Response;

/**
 * The result of confirm(), status() and refund().
 *
 * The payment status follows the gateway's OrderStatus table (see OrderStatus):
 * deposited is a success, refunded is a refund, declined is a rejection and registered
 * is still pending. The actionCode and the gateway error message identify expirations,
 * and declines or cancellations that the OrderStatus does not report.
 */
final readonly class OrderResponse
{
    private const REJECTED_MESSAGE = '« Votre transaction a été rejetée/ Your transaction was rejected/ تم رفض معاملتك »';
    private const REFUNDED_MESSAGE = 'Payment was refunded';
    private const PENDING_MESSAGE = 'Payment is pending';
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

    public function amount(): ?string
    {
        return $this->field('amount');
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

    public function respCode(): ?string
    {
        return $this->param('respCode');
    }

    public function actionCode(): ?int
    {
        return $this->intField('actionCode');
    }

    public function actionCodeDescription(): ?string
    {
        return $this->field('actionCodeDescription');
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

    /**
     * Resolves the payment status. The first matching rule wins.
     */
    public function status(): PaymentStatus
    {
        $code = $this->intField('OrderStatus');
        $orderStatus = $code === null ? null : OrderStatus::tryFrom($code);

        return match (true) {
            $orderStatus === OrderStatus::Deposited => PaymentStatus::Successful,
            $orderStatus === OrderStatus::Refunded => PaymentStatus::Refunded,
            $this->field('actionCode') === '-2007' => PaymentStatus::Expired,
            $orderStatus === OrderStatus::Declined,
            $orderStatus === OrderStatus::DeclinedFallback,
            $this->gatewayReports('Payment is declined', '2003') => PaymentStatus::Rejected,
            $this->gatewayReports('Payment is cancelled', '10') => PaymentStatus::Cancelled,
            $orderStatus === OrderStatus::Registered => PaymentStatus::Pending,
            default => PaymentStatus::Failed,
        };
    }

    public function isSuccessful(): bool
    {
        return $this->status() === PaymentStatus::Successful;
    }

    /**
     * True while the order is registered but not paid yet.
     */
    public function isPending(): bool
    {
        return $this->status() === PaymentStatus::Pending;
    }

    public function isRefunded(): bool
    {
        return $this->status() === PaymentStatus::Refunded;
    }

    public function isRejected(): bool
    {
        return $this->status() === PaymentStatus::Rejected;
    }

    public function isCancelled(): bool
    {
        return $this->status() === PaymentStatus::Cancelled;
    }

    public function isExpired(): bool
    {
        return $this->status() === PaymentStatus::Expired;
    }

    /**
     * True when the payment ended without success: rejected, cancelled, expired or failed.
     * A pending order is not a failure yet.
     */
    public function isFailed(): bool
    {
        return in_array($this->status(), [
            PaymentStatus::Rejected,
            PaymentStatus::Cancelled,
            PaymentStatus::Expired,
            PaymentStatus::Failed,
        ], true);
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
        return match ($this->status()) {
            PaymentStatus::Rejected => self::REJECTED_MESSAGE,
            PaymentStatus::Refunded => self::REFUNDED_MESSAGE,
            PaymentStatus::Pending => self::PENDING_MESSAGE,
            default => self::firstNonEmpty($this->param('respCode_desc'), $this->field('actionCodeDescription'))
                ?? self::FAILED_MESSAGE,
        };
    }

    /**
     * True when the gateway reported an error whose message contains $message, or whose
     * actionCode is $actionCode. Ignored when the error code is "0" (no error).
     */
    private function gatewayReports(string $message, string $actionCode): bool
    {
        if ($this->gatewayCode() === '0') {
            return false;
        }

        return str_contains($this->gatewayMessage() ?? '', $message)
            || $this->field('actionCode') === $actionCode;
    }

    private function field(string $key): ?string
    {
        return self::scalar($this->raw[$key] ?? null);
    }

    private function intField(string $key): ?int
    {
        return filter_var($this->field($key), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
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
