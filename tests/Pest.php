<?php

declare(strict_types=1);

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use YacineDiaf\Satim\Config\Credentials;
use YacineDiaf\Satim\Config\Environment;
use YacineDiaf\Satim\Http\GatewayClient;
use YacineDiaf\Satim\Satim;

/**
 * Builds a Satim client whose HTTP calls are answered by the given responses.
 *
 * @param array<int, mixed> $responses
 * @param array<int, array<string, mixed>> $history
 */
function satimWith(array $responses, array &$history = []): Satim
{
    $stack = GatewayClient::defaultHandlerStack(new MockHandler($responses));
    $stack->push(Middleware::history($history));

    return new Satim(
        new Credentials('user', 'secret', 'TERM-1'),
        GatewayClient::create(Environment::Test, $stack),
    );
}

/**
 * Builds a gateway client whose HTTP calls are answered by the given responses.
 *
 * @param array<int, mixed> $responses
 */
function clientWith(array $responses): GatewayClient
{
    return GatewayClient::create(
        Environment::Test,
        GatewayClient::defaultHandlerStack(new MockHandler($responses)),
    );
}

/**
 * @param array<string, mixed> $data
 */
function gatewayResponse(array $data, int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], json_encode($data, JSON_THROW_ON_ERROR));
}

/**
 * Returns the path and the decoded form body of a request recorded by the history middleware.
 *
 * @param array<int, array<string, mixed>> $history
 *
 * @return array{path: string, form: array<string, string>}
 */
function sentForm(array $history, int $index = 0): array
{
    /** @var RequestInterface $request */
    $request = $history[$index]['request'];
    parse_str((string) $request->getBody(), $form);

    return ['path' => $request->getUri()->getPath(), 'form' => $form];
}
