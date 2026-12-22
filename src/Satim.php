<?php

declare(strict_types=1);

namespace YacineDiaf\Satim;

use YacineDiaf\Satim\Config\Credentials;
use YacineDiaf\Satim\Config\Environment;
use YacineDiaf\Satim\Config\Language;
use YacineDiaf\Satim\Exception\GatewayException;
use YacineDiaf\Satim\Exception\InvalidArgumentException;
use YacineDiaf\Satim\Http\GatewayClient;
use YacineDiaf\Satim\Payment\PaymentRequest;
use YacineDiaf\Satim\Response\ErrorFields;
use YacineDiaf\Satim\Response\OrderResponse;
use YacineDiaf\Satim\Response\RegisterResponse;

/**
 * Entry point of the Satim.dz API.
 *
 * The client itself is immutable: every operation returns a dedicated response object
 * instead of storing state on the client.
 */
final readonly class Satim
{
    public function __construct(
        private Credentials $credentials,
        private GatewayClient $gateway,
        private Language $language = Language::FR,
    ) {}

    public static function create(
        Credentials $credentials,
        Environment $environment,
        Language $language = Language::FR,
    ): self {
        return new self($credentials, GatewayClient::create($environment), $language);
    }

    /**
     * Registers a payment order (register.do).
     *
     * @throws GatewayException when the gateway refuses the registration
     */
    public function register(PaymentRequest $request): RegisterResponse
    {
        $orderNumber = $request->orderNumber ?? $this->generateOrderNumber();

        $payload = [
            ...$this->authentication(),
            'orderNumber' => $orderNumber,
            'amount' => $request->amount * 100,
            'currency' => $request->currency->isoNumericCode(),
            'returnUrl' => $request->returnUrl,
            'failUrl' => $request->failUrl ?? $request->returnUrl,
            'language' => $request->language->value,
            'jsonParams' => json_encode(
                array_merge(['force_terminal_id' => $this->credentials->terminalId], $request->userDefinedFields),
                JSON_THROW_ON_ERROR,
            ),
        ];

        if ($request->description !== null) {
            $payload['description'] = $request->description;
        }

        if ($request->sessionTimeoutSecs !== null) {
            $payload['sessionTimeoutSecs'] = $request->sessionTimeoutSecs;
        }

        $data = $this->gateway->post('/register.do', $payload);

        $code = ErrorFields::code($data);

        if ($code !== '0') {
            $message = ErrorFields::message($data) ?? 'Unknown error';

            throw new GatewayException(sprintf('Order registration failed: %s', $message), $code, $message);
        }

        return RegisterResponse::fromArray($data, $orderNumber);
    }

    /**
     * Confirms an order (public/acknowledgeTransaction.do).
     */
    public function confirm(string $orderId): OrderResponse
    {
        return $this->orderRequest('/public/acknowledgeTransaction.do', $orderId, 'Order ID is required for confirmation.');
    }

    /**
     * Fetches the status of an order (public/acknowledgeTransaction.do).
     * The gateway also acknowledges the order on this call.
     */
    public function status(string $orderId): OrderResponse
    {
        return $this->orderRequest('/public/acknowledgeTransaction.do', $orderId, 'Order ID is required for status check.');
    }

    /**
     * Refunds an order (refund.do). The amount is expressed in DZD.
     */
    public function refund(string $orderId, int $amount): OrderResponse
    {
        $this->assertOrderId($orderId, 'Order ID is required for refund.');

        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be a positive integer.');
        }

        return new OrderResponse($this->gateway->post('/refund.do', [
            ...$this->authentication(),
            'orderId' => $orderId,
            'amount' => $amount * 100,
            'language' => $this->language->value,
        ]));
    }

    private function orderRequest(string $endpoint, string $orderId, string $missingMessage): OrderResponse
    {
        $this->assertOrderId($orderId, $missingMessage);

        return new OrderResponse($this->gateway->post($endpoint, [
            ...$this->authentication(),
            'orderId' => $orderId,
            'language' => $this->language->value,
        ]));
    }

    private function assertOrderId(string $orderId, string $message): void
    {
        if ($orderId === '') {
            throw new InvalidArgumentException($message);
        }
    }

    /**
     * @return array{userName: string, password: string}
     */
    private function authentication(): array
    {
        return [
            'userName' => $this->credentials->username,
            'password' => $this->credentials->password,
        ];
    }

    private function generateOrderNumber(): string
    {
        return (string) random_int(1_000_000_000, 9_999_999_999);
    }
}
