<?php

declare(strict_types=1);

use YacineDiaf\Satim\Config\Currency;
use YacineDiaf\Satim\Config\Language;
use YacineDiaf\Satim\Exception\InvalidArgumentException;
use YacineDiaf\Satim\Payment\PaymentRequest;

test('a request has the documented defaults', function (): void {
    $request = PaymentRequest::create(1000, 'https://shop.test/success');

    expect($request->amount)->toBe(1000)
        ->and($request->returnUrl)->toBe('https://shop.test/success')
        ->and($request->failUrl)->toBeNull()
        ->and($request->description)->toBeNull()
        ->and($request->orderNumber)->toBeNull()
        ->and($request->currency)->toBe(Currency::DZD)
        ->and($request->language)->toBe(Language::FR)
        ->and($request->sessionTimeoutSecs)->toBeNull()
        ->and($request->userDefinedFields)->toBe([]);
});

test('the amount must be a positive integer', function (int $amount): void {
    PaymentRequest::create($amount, 'https://shop.test/success');
})->with([0, -1])->throws(InvalidArgumentException::class, 'Amount must be a positive integer.');

test('the return URL must be a valid URL', function (): void {
    PaymentRequest::create(1000, 'not a url');
})->throws(InvalidArgumentException::class, 'Invalid return URL.');

test('the fail URL must be a valid URL', function (): void {
    PaymentRequest::create(1000, 'https://shop.test/success')->withFailUrl('nope');
})->throws(InvalidArgumentException::class, 'Invalid fail URL.');

test('a valid fail URL is kept', function (): void {
    $request = PaymentRequest::create(1000, 'https://shop.test/success')
        ->withFailUrl('https://shop.test/fail');

    expect($request->failUrl)->toBe('https://shop.test/fail');
});

test('the description is limited to 598 characters, not bytes', function (): void {
    $accepted = str_repeat('é', 598);
    $rejected = str_repeat('é', 599);

    expect(PaymentRequest::create(1000, 'https://shop.test/ok')->withDescription($accepted)->description)
        ->toBe($accepted);

    PaymentRequest::create(1000, 'https://shop.test/ok')->withDescription($rejected);
})->throws(InvalidArgumentException::class, 'Description must be at most 598 characters.');

test('the order number must be exactly 10 digits', function (string $orderNumber): void {
    PaymentRequest::create(1000, 'https://shop.test/ok')->withOrderNumber($orderNumber);
})->with(['123456789', '12345678901', '12345abcde'])
    ->throws(InvalidArgumentException::class, 'Order number must be exactly 10 digits (Satim requirement).');

test('a 10 digit order number keeps its leading zeros', function (): void {
    $request = PaymentRequest::create(1000, 'https://shop.test/ok')->withOrderNumber('0123456789');

    expect($request->orderNumber)->toBe('0123456789');
});

test('the session timeout is bounded between 600 and 86400 seconds', function (int $seconds): void {
    PaymentRequest::create(1000, 'https://shop.test/ok')->withSessionTimeout($seconds);
})->with([599, 86401])
    ->throws(InvalidArgumentException::class, 'Session timeout must be between 600 and 86400 seconds.');

test('the session timeout bounds are inclusive', function (int $seconds): void {
    $request = PaymentRequest::create(1000, 'https://shop.test/ok')->withSessionTimeout($seconds);

    expect($request->sessionTimeoutSecs)->toBe($seconds);
})->with([600, 86400]);

test('a user defined field with a numeric key is rejected', function (): void {
    PaymentRequest::create(1000, 'https://shop.test/ok')->withUserDefinedField('123', 'value');
})->throws(InvalidArgumentException::class, 'User defined field key must be a string.');

test('a user defined field value must be valid UTF-8', function (): void {
    PaymentRequest::create(1000, 'https://shop.test/ok')->withUserDefinedField('note', "\xB1\x31");
})->throws(InvalidArgumentException::class, 'User defined field values must be valid UTF-8.');

test('user defined fields can be added and replaced', function (): void {
    $request = PaymentRequest::create(1000, 'https://shop.test/ok')
        ->withUserDefinedField('customer_id', '1')
        ->withUserDefinedField('customer_id', '2')
        ->withUserDefinedField('campaign', 'spring');

    expect($request->userDefinedFields)->toBe(['customer_id' => '2', 'campaign' => 'spring']);
});

test('user defined fields can be replaced as a whole', function (): void {
    $request = PaymentRequest::create(1000, 'https://shop.test/ok')
        ->withUserDefinedField('customer_id', '1')
        ->withUserDefinedFields(['campaign' => 'spring']);

    expect($request->userDefinedFields)->toBe(['campaign' => 'spring']);
});

test('with methods return a new instance and leave the original untouched', function (): void {
    $original = PaymentRequest::create(1000, 'https://shop.test/ok');
    $changed = $original
        ->withDescription('Product purchase')
        ->withCurrency(Currency::EUR)
        ->withLanguage(Language::AR);

    expect($changed)->not->toBe($original)
        ->and($original->description)->toBeNull()
        ->and($original->currency)->toBe(Currency::DZD)
        ->and($changed->description)->toBe('Product purchase')
        ->and($changed->currency)->toBe(Currency::EUR)
        ->and($changed->language)->toBe(Language::AR);
});
