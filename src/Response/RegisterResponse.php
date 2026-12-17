<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Response;

use YacineDiaf\Satim\Exception\UnexpectedResponseException;

/**
 * The result of a successful register() call.
 */
final readonly class RegisterResponse
{
    /**
     * @param string $orderId the order ID assigned by Satim
     * @param string $orderNumber the merchant order number sent with the request (given or generated)
     * @param array<array-key, mixed> $raw
     */
    public function __construct(
        public string $orderId,
        public string $orderNumber,
        public string $formUrl,
        private array $raw,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws UnexpectedResponseException
     */
    public static function fromArray(array $data, string $orderNumber): self
    {
        $orderId = $data['orderId'] ?? null;
        $formUrl = $data['formUrl'] ?? null;

        if (! is_string($orderId) || $orderId === '' || ! is_string($formUrl) || $formUrl === '') {
            throw new UnexpectedResponseException('Register response is missing orderId or formUrl.');
        }

        return new self($orderId, $orderNumber, $formUrl, $data);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }
}
