<?php

declare(strict_types=1);

use YacineDiaf\Satim\Config\Credentials;
use YacineDiaf\Satim\Config\Currency;
use YacineDiaf\Satim\Config\Environment;
use YacineDiaf\Satim\Config\Language;
use YacineDiaf\Satim\Exception\GatewayException;
use YacineDiaf\Satim\Exception\InvalidArgumentException;
use YacineDiaf\Satim\Exception\UnexpectedResponseException;
use YacineDiaf\Satim\Payment\PaymentRequest;
use YacineDiaf\Satim\Satim;

test('register sends the documented payload and returns the order details', function (): void {
    $history = [];
    $satim = satimWith([
        gatewayResponse(['errorCode' => '0', 'orderId' => 'ORD-1', 'formUrl' => 'https://pay.test/form']),
    ], $history);

    $request = PaymentRequest::create(1000, 'https://shop.test/success')
        ->withFailUrl('https://shop.test/fail')
        ->withDescription('Product purchase')
        ->withOrderNumber('1234567890')
        ->withLanguage(Language::AR)
        ->withSessionTimeout(600)
        ->withUserDefinedField('customer_id', '12345');

    $response = $satim->register($request);
    $sent = sentForm($history);

    expect($sent['path'])->toBe('/payment/rest/register.do')
        ->and($sent['form'])->toMatchArray([
            'userName' => 'user',
            'password' => 'secret',
            'orderNumber' => '1234567890',
            'amount' => '100000',
            'currency' => '012',
            'returnUrl' => 'https://shop.test/success',
            'failUrl' => 'https://shop.test/fail',
            'language' => 'AR',
            'description' => 'Product purchase',
            'sessionTimeoutSecs' => '600',
        ])
        ->and(json_decode($sent['form']['jsonParams'], true))->toBe([
            'force_terminal_id' => 'TERM-1',
            'customer_id' => '12345',
        ])
        ->and($response->orderId)->toBe('ORD-1')
        ->and($response->orderNumber)->toBe('1234567890')
        ->and($response->formUrl)->toBe('https://pay.test/form')
        ->and($response->raw())->toHaveKey('formUrl');
});

test('register uses the return URL as fail URL when none is set', function (): void {
    $history = [];
    $satim = satimWith([gatewayResponse(['errorCode' => '0', 'orderId' => 'ORD-1', 'formUrl' => 'https://pay.test/f'])], $history);

    $satim->register(PaymentRequest::create(500, 'https://shop.test/ok'));
    $form = sentForm($history)['form'];

    expect($form['failUrl'])->toBe('https://shop.test/ok')
        ->and($form)->not->toHaveKey('description')
        ->and($form)->not->toHaveKey('sessionTimeoutSecs')
        ->and($form['currency'])->toBe('012');
});

test('register generates a 10 digit order number when none is given', function (): void {
    $history = [];
    $satim = satimWith([gatewayResponse(['errorCode' => '0', 'orderId' => 'ORD-1', 'formUrl' => 'https://pay.test/f'])], $history);

    $response = $satim->register(PaymentRequest::create(500, 'https://shop.test/ok'));
    $sentOrderNumber = sentForm($history)['form']['orderNumber'];

    expect($sentOrderNumber)->toMatch('/^\d{10}$/')
        ->and($response->orderNumber)->toBe($sentOrderNumber);
});

test('a user defined force_terminal_id overrides the configured terminal', function (): void {
    $history = [];
    $satim = satimWith([gatewayResponse(['errorCode' => '0', 'orderId' => 'ORD-1', 'formUrl' => 'https://pay.test/f'])], $history);

    $satim->register(PaymentRequest::create(500, 'https://shop.test/ok')->withUserDefinedField('force_terminal_id', 'OTHER'));
    $jsonParams = json_decode(sentForm($history)['form']['jsonParams'], true);

    expect($jsonParams)->toBe(['force_terminal_id' => 'OTHER']);
});

test('a currency is sent as its ISO numeric code', function (Currency $currency, string $code): void {
    $history = [];
    $satim = satimWith([gatewayResponse(['errorCode' => '0', 'orderId' => 'ORD-1', 'formUrl' => 'https://pay.test/f'])], $history);

    $satim->register(PaymentRequest::create(500, 'https://shop.test/ok')->withCurrency($currency));

    expect(sentForm($history)['form']['currency'])->toBe($code);
})->with([
    [Currency::DZD, '012'],
    [Currency::USD, '840'],
    [Currency::EUR, '978'],
]);

test('a gateway refusal during register raises a gateway exception', function (): void {
    $satim = satimWith([gatewayResponse(['errorCode' => '1', 'errorMessage' => 'Bad request'])]);

    $satim->register(PaymentRequest::create(500, 'https://shop.test/ok'));
})->throws(GatewayException::class, 'Order registration failed: Bad request');

test('the gateway exception exposes the gateway code and message', function (): void {
    $satim = satimWith([gatewayResponse(['errorCode' => '7', 'ErrorMessage' => 'Refused'])]);

    try {
        $satim->register(PaymentRequest::create(500, 'https://shop.test/ok'));
        $this->fail('The exception was not thrown.');
    } catch (GatewayException $exception) {
        expect($exception->gatewayCode)->toBe('7')
            ->and($exception->gatewayMessage)->toBe('Refused');
    }
});

test('a register refusal without a message uses the default message', function (): void {
    $satim = satimWith([gatewayResponse(['errorCode' => '1'])]);

    $satim->register(PaymentRequest::create(500, 'https://shop.test/ok'));
})->throws(GatewayException::class, 'Order registration failed: Unknown error');

test('a register response without an order ID or form URL is rejected', function (): void {
    $satim = satimWith([gatewayResponse(['errorCode' => '0'])]);

    $satim->register(PaymentRequest::create(500, 'https://shop.test/ok'));
})->throws(UnexpectedResponseException::class, 'Register response is missing orderId or formUrl.');

test('confirm posts the order ID and language to acknowledgeTransaction.do', function (): void {
    $history = [];
    $satim = satimWith([gatewayResponse(['errorCode' => '0', 'OrderStatus' => '2'])], $history);

    $response = $satim->confirm('ORD-1');
    $sent = sentForm($history);

    expect($sent['path'])->toBe('/payment/rest/public/acknowledgeTransaction.do')
        ->and($sent['form'])->toBe([
            'userName' => 'user',
            'password' => 'secret',
            'orderId' => 'ORD-1',
            'language' => 'FR',
        ])
        ->and($response->isSuccessful())->toBeTrue();
});

test('status posts the order ID to acknowledgeTransaction.do', function (): void {
    $history = [];
    $satim = satimWith([gatewayResponse(['errorCode' => '0', 'OrderStatus' => '4'])], $history);

    $response = $satim->status('ORD-1');

    expect(sentForm($history)['path'])->toBe('/payment/rest/public/acknowledgeTransaction.do')
        ->and($response->isRefunded())->toBeTrue();
});

test('the order ID requirement message is specific to each operation', function (string $method, string $message): void {
    $satim = satimWith([]);

    try {
        $satim->{$method}('');
        $this->fail('The exception was not thrown.');
    } catch (InvalidArgumentException $exception) {
        expect($exception->getMessage())->toBe($message);
    }
})->with([
    ['confirm', 'Order ID is required for confirmation.'],
    ['status', 'Order ID is required for status check.'],
]);

test('refund posts the amount in centimes to refund.do', function (): void {
    $history = [];
    $satim = satimWith([gatewayResponse(['errorCode' => '0', 'OrderStatus' => '4'])], $history);

    $response = $satim->refund('ORD-1', 250);
    $sent = sentForm($history);

    expect($sent['path'])->toBe('/payment/rest/refund.do')
        ->and($sent['form']['orderId'])->toBe('ORD-1')
        ->and($sent['form']['amount'])->toBe('25000')
        ->and($sent['form']['language'])->toBe('FR')
        ->and($response->isRefunded())->toBeTrue();
});

test('refund requires an order ID', function (): void {
    satimWith([])->refund('', 100);
})->throws(InvalidArgumentException::class, 'Order ID is required for refund.');

test('refund requires a positive amount', function (): void {
    satimWith([])->refund('ORD-1', 0);
})->throws(InvalidArgumentException::class, 'Amount must be a positive integer.');

test('the client can be created for the production environment', function (): void {
    $satim = Satim::create(new Credentials('user', 'secret', 'TERM-1'), Environment::Production);

    expect($satim)->toBeInstanceOf(Satim::class);
});
