<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Http;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use YacineDiaf\Satim\Config\Environment;
use YacineDiaf\Satim\Exception\InvalidCredentialsException;
use YacineDiaf\Satim\Exception\InvalidOrderException;
use YacineDiaf\Satim\Exception\TransportException;
use YacineDiaf\Satim\Exception\UnexpectedResponseException;

/**
 * The only class that talks to the Satim HTTP API.
 *
 * TLS certificate verification is always enabled.
 */
final readonly class GatewayClient
{
    public const TIMEOUT_SECONDS = 10;
    public const MAX_ATTEMPTS = 3;

    public function __construct(
        private Environment $environment,
        private ClientInterface $http,
        private LoggerInterface $logger = new NullLogger(),
    ) {}

    public static function create(
        Environment $environment,
        ?HandlerStack $stack = null,
        ?LoggerInterface $logger = null,
    ): self {
        $http = new Client([
            'handler' => $stack ?? self::defaultHandlerStack(),
            'timeout' => self::TIMEOUT_SECONDS,
            'connect_timeout' => self::TIMEOUT_SECONDS,
            'verify' => true,
        ]);

        return new self($environment, $http, $logger ?? new NullLogger());
    }

    /**
     * Handler stack that retries connection failures, up to MAX_ATTEMPTS attempts in total.
     */
    public static function defaultHandlerStack(?callable $handler = null): HandlerStack
    {
        $stack = HandlerStack::create($handler);
        $stack->push(Middleware::retry(
            static fn (
                int $retries,
                RequestInterface $request,
                ?ResponseInterface $response = null,
                ?\Throwable $exception = null,
            ): bool => $retries < self::MAX_ATTEMPTS - 1 && $exception instanceof ConnectException,
            static fn (int $retries): int => 200 * (2 ** $retries),
        ), 'satim-retry');

        return $stack;
    }

    /**
     * Posts a form request to the gateway and returns the decoded JSON body.
     *
     * Business errors 5 and 6 are mapped to exceptions. Every other gateway code is
     * returned as data, so status checks can still inspect declined or cancelled orders.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<array-key, mixed>
     *
     * @throws TransportException
     * @throws UnexpectedResponseException
     * @throws InvalidOrderException
     * @throws InvalidCredentialsException
     */
    public function post(string $endpoint, array $payload): array
    {
        try {
            $response = $this->http->request('POST', $this->environment->baseUrl() . $endpoint, [
                'form_params' => $payload,
                'http_errors' => false,
            ]);
        } catch (GuzzleException $exception) {
            $this->logger->error('Satim request failed.', ['endpoint' => $endpoint]);

            throw new TransportException('Network error: ' . $exception->getMessage(), 0, $exception);
        }

        $status = $response->getStatusCode();

        if ($status >= 300) {
            throw new UnexpectedResponseException(sprintf('API Error: HTTP %d', $status));
        }

        $data = json_decode((string) $response->getBody(), true);

        if (! is_array($data)) {
            throw new UnexpectedResponseException('Invalid JSON response from Satim.');
        }

        $code = self::errorCode($data);
        $message = self::errorMessage($data);

        if ($code === '6' && $message === 'Unknown order id') {
            throw new InvalidOrderException('Invalid order ID.');
        }

        if ($code === '5' && $message === 'Access denied') {
            throw new InvalidCredentialsException('Invalid username or password or terminal ID.');
        }

        return $data;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function errorCode(array $data): ?string
    {
        $code = $data['errorCode'] ?? $data['ErrorCode'] ?? null;

        return is_scalar($code) ? (string) $code : null;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function errorMessage(array $data): ?string
    {
        $message = $data['errorMessage'] ?? $data['ErrorMessage'] ?? null;

        return is_scalar($message) ? (string) $message : null;
    }
}
