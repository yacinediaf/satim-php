<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use YacineDiaf\Satim\Config\Environment;
use YacineDiaf\Satim\Exception\InvalidCredentialsException;
use YacineDiaf\Satim\Exception\InvalidOrderException;
use YacineDiaf\Satim\Exception\TransportException;
use YacineDiaf\Satim\Exception\UnexpectedResponseException;
use YacineDiaf\Satim\Http\GatewayClient;

function clientWith(array $responses): GatewayClient
{
    return GatewayClient::create(
        Environment::Test,
        GatewayClient::defaultHandlerStack(new MockHandler($responses)),
    );
}

test('a successful call returns the decoded body', function (): void {
    $client = clientWith([gatewayResponse(['errorCode' => '0', 'orderId' => 'ORD-1'])]);

    expect($client->post('/getOrderStatus.do', []))->toBe(['errorCode' => '0', 'orderId' => 'ORD-1']);
});

test('the default client can be created without a custom stack', function (): void {
    expect(GatewayClient::create(Environment::Production))->toBeInstanceOf(GatewayClient::class);
});

test('an HTTP error status raises an unexpected response exception', function (int $status): void {
    clientWith([gatewayResponse([], $status)])->post('/x.do', []);
})->with([302, 500])->throws(UnexpectedResponseException::class);

test('the HTTP error message carries the status code', function (): void {
    clientWith([gatewayResponse([], 503)])->post('/x.do', []);
})->throws(UnexpectedResponseException::class, 'API Error: HTTP 503');

test('a body that is not a JSON object raises an unexpected response exception', function (): void {
    clientWith([new Response(200, [], 'not json')])->post('/x.do', []);
})->throws(UnexpectedResponseException::class, 'Invalid JSON response from Satim.');

test('gateway error 6 maps to an invalid order exception', function (array $body): void {
    clientWith([gatewayResponse($body)])->post('/x.do', []);
})->with([
    'lower case keys' => [['errorCode' => '6', 'errorMessage' => 'Unknown order id']],
    'upper case keys' => [['ErrorCode' => '6', 'ErrorMessage' => 'Unknown order id']],
])->throws(InvalidOrderException::class, 'Invalid order ID.');

test('gateway error 5 maps to an invalid credentials exception', function (): void {
    clientWith([gatewayResponse(['ErrorCode' => '5', 'ErrorMessage' => 'Access denied'])])->post('/x.do', []);
})->throws(InvalidCredentialsException::class, 'Invalid username or password or terminal ID.');

test('other gateway codes are returned so that status checks can read them', function (): void {
    $body = ['errorCode' => '2001', 'errorMessage' => 'Payment is declined'];

    expect(clientWith([gatewayResponse($body)])->post('/x.do', []))->toBe($body);
});

test('a code that is not a scalar is ignored', function (): void {
    $body = ['errorCode' => ['unexpected']];

    expect(clientWith([gatewayResponse($body)])->post('/x.do', []))->toBe($body);
});

test('a connection failure that persists raises a transport exception', function (): void {
    $failure = new ConnectException('Connection refused', new Request('POST', 'https://test.satim.dz'));

    clientWith([$failure, $failure, $failure])->post('/x.do', []);
})->throws(TransportException::class, 'Network error: Connection refused');

test('a connection failure is retried and the call can still succeed', function (): void {
    $failure = new ConnectException('Connection reset', new Request('POST', 'https://test.satim.dz'));
    $client = clientWith([$failure, gatewayResponse(['errorCode' => '0'])]);

    expect($client->post('/x.do', []))->toBe(['errorCode' => '0']);
});
