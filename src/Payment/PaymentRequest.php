<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Payment;

use YacineDiaf\Satim\Config\Currency;
use YacineDiaf\Satim\Config\Language;
use YacineDiaf\Satim\Exception\InvalidArgumentException;

/**
 * An immutable payment registration request.
 *
 * Every rule is enforced when the object is built, so an instance is always valid.
 * The with*() methods return a new instance and never modify the current one.
 */
final readonly class PaymentRequest
{
    public const MAX_DESCRIPTION_LENGTH = 598;
    public const MIN_SESSION_TIMEOUT = 600;
    public const MAX_SESSION_TIMEOUT = 86400;

    /**
     * @param array<array-key, string> $userDefinedFields
     *
     * @throws InvalidArgumentException
     */
    private function __construct(
        public int $amount,
        public string $returnUrl,
        public ?string $failUrl,
        public ?string $description,
        public ?string $orderNumber,
        public Currency $currency,
        public Language $language,
        public ?int $sessionTimeoutSecs,
        public array $userDefinedFields,
    ) {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be a positive integer.');
        }

        if (filter_var($returnUrl, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('Invalid return URL.');
        }

        if ($failUrl !== null && filter_var($failUrl, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('Invalid fail URL.');
        }

        if ($description !== null && mb_strlen($description) > self::MAX_DESCRIPTION_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'Description must be at most %d characters.',
                self::MAX_DESCRIPTION_LENGTH,
            ));
        }

        if ($orderNumber !== null && preg_match('/^\d{10}$/', $orderNumber) !== 1) {
            throw new InvalidArgumentException('Order number must be exactly 10 digits (Satim requirement).');
        }

        if ($sessionTimeoutSecs !== null && ($sessionTimeoutSecs < self::MIN_SESSION_TIMEOUT || $sessionTimeoutSecs > self::MAX_SESSION_TIMEOUT)) {
            throw new InvalidArgumentException(sprintf(
                'Session timeout must be between %d and %d seconds.',
                self::MIN_SESSION_TIMEOUT,
                self::MAX_SESSION_TIMEOUT,
            ));
        }

        foreach (array_keys($userDefinedFields) as $key) {
            if (! is_string($key)) {
                throw new InvalidArgumentException('User defined field key must be a string.');
            }
        }
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function create(int $amount, string $returnUrl): self
    {
        return new self($amount, $returnUrl, null, null, null, Currency::DZD, Language::FR, null, []);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function withFailUrl(string $failUrl): self
    {
        return new self(
            amount: $this->amount,
            returnUrl: $this->returnUrl,
            failUrl: $failUrl,
            description: $this->description,
            orderNumber: $this->orderNumber,
            currency: $this->currency,
            language: $this->language,
            sessionTimeoutSecs: $this->sessionTimeoutSecs,
            userDefinedFields: $this->userDefinedFields,
        );
    }

    /**
     * @throws InvalidArgumentException
     */
    public function withDescription(string $description): self
    {
        return new self(
            amount: $this->amount,
            returnUrl: $this->returnUrl,
            failUrl: $this->failUrl,
            description: $description,
            orderNumber: $this->orderNumber,
            currency: $this->currency,
            language: $this->language,
            sessionTimeoutSecs: $this->sessionTimeoutSecs,
            userDefinedFields: $this->userDefinedFields,
        );
    }

    /**
     * @throws InvalidArgumentException
     */
    public function withOrderNumber(string $orderNumber): self
    {
        return new self(
            amount: $this->amount,
            returnUrl: $this->returnUrl,
            failUrl: $this->failUrl,
            description: $this->description,
            orderNumber: $orderNumber,
            currency: $this->currency,
            language: $this->language,
            sessionTimeoutSecs: $this->sessionTimeoutSecs,
            userDefinedFields: $this->userDefinedFields,
        );
    }

    public function withCurrency(Currency $currency): self
    {
        return new self(
            amount: $this->amount,
            returnUrl: $this->returnUrl,
            failUrl: $this->failUrl,
            description: $this->description,
            orderNumber: $this->orderNumber,
            currency: $currency,
            language: $this->language,
            sessionTimeoutSecs: $this->sessionTimeoutSecs,
            userDefinedFields: $this->userDefinedFields,
        );
    }

    public function withLanguage(Language $language): self
    {
        return new self(
            amount: $this->amount,
            returnUrl: $this->returnUrl,
            failUrl: $this->failUrl,
            description: $this->description,
            orderNumber: $this->orderNumber,
            currency: $this->currency,
            language: $language,
            sessionTimeoutSecs: $this->sessionTimeoutSecs,
            userDefinedFields: $this->userDefinedFields,
        );
    }

    /**
     * @throws InvalidArgumentException
     */
    public function withSessionTimeout(int $seconds): self
    {
        return new self(
            amount: $this->amount,
            returnUrl: $this->returnUrl,
            failUrl: $this->failUrl,
            description: $this->description,
            orderNumber: $this->orderNumber,
            currency: $this->currency,
            language: $this->language,
            sessionTimeoutSecs: $seconds,
            userDefinedFields: $this->userDefinedFields,
        );
    }

    /**
     * Adds or replaces one user defined field.
     *
     * @throws InvalidArgumentException
     */
    public function withUserDefinedField(string $key, string $value): self
    {
        return $this->withUserDefinedFields([...$this->userDefinedFields, $key => $value]);
    }

    /**
     * Replaces all user defined fields.
     *
     * @param array<array-key, string> $fields
     *
     * @throws InvalidArgumentException
     */
    public function withUserDefinedFields(array $fields): self
    {
        return new self(
            amount: $this->amount,
            returnUrl: $this->returnUrl,
            failUrl: $this->failUrl,
            description: $this->description,
            orderNumber: $this->orderNumber,
            currency: $this->currency,
            language: $this->language,
            sessionTimeoutSecs: $this->sessionTimeoutSecs,
            userDefinedFields: $fields,
        );
    }
}
