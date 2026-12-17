<?php

declare(strict_types=1);

use YacineDiaf\Satim\Response\OrderResponse;
use YacineDiaf\Satim\Response\PaymentStatus;

test('the status is resolved from the gateway fields', function (array $raw, PaymentStatus $expected): void {
    expect((new OrderResponse($raw))->status())->toBe($expected);
})->with([
    'successful with OrderStatus 2' => [['errorCode' => '0', 'OrderStatus' => '2'], PaymentStatus::Successful],
    'successful with OrderStatus 0' => [['errorCode' => '0', 'OrderStatus' => '0'], PaymentStatus::Successful],
    'refunded with OrderStatus 4' => [['errorCode' => '0', 'OrderStatus' => '4'], PaymentStatus::Refunded],
    'declined message' => [['errorCode' => '1', 'errorMessage' => 'Payment is declined'], PaymentStatus::Rejected],
    'action code 2003' => [['errorCode' => '1', 'actionCode' => '2003'], PaymentStatus::Rejected],
    'OrderStatus 3 with an error' => [['errorCode' => '1', 'OrderStatus' => '3'], PaymentStatus::Rejected],
    'OrderStatus 3 without an error is not a rejection' => [['errorCode' => '0', 'OrderStatus' => '3'], PaymentStatus::Failed],
    'cancelled message' => [['errorCode' => '1', 'errorMessage' => 'Payment is cancelled'], PaymentStatus::Cancelled],
    'action code 10' => [['errorCode' => '1', 'actionCode' => '10'], PaymentStatus::Cancelled],
    'action code -2007' => [['errorCode' => '0', 'actionCode' => '-2007'], PaymentStatus::Expired],
    'pending order' => [['errorCode' => '0', 'OrderStatus' => '1'], PaymentStatus::Failed],
    'empty response' => [[], PaymentStatus::Failed],
]);

test('a cancellation is not reported when the error code is zero', function (): void {
    $response = new OrderResponse(['errorCode' => '0', 'errorMessage' => 'Payment is cancelled']);

    expect($response->isCancelled())->toBeFalse()
        ->and($response->isRejected())->toBeFalse();
});

test('a rejection is not reported when the error code is zero', function (): void {
    $response = new OrderResponse(['errorCode' => '0', 'ErrorMessage' => 'Payment is declined']);

    expect($response->isRejected())->toBeFalse();
});

test('the success flags are exposed', function (): void {
    $response = new OrderResponse(['errorCode' => '0', 'OrderStatus' => '2']);

    expect($response->isSuccessful())->toBeTrue()
        ->and($response->isRefunded())->toBeFalse()
        ->and($response->isFailed())->toBeFalse();
});

test('a refund is not counted as a failure', function (): void {
    $response = new OrderResponse(['OrderStatus' => '4']);

    expect($response->isRefunded())->toBeTrue()
        ->and($response->isFailed())->toBeFalse();
});

test('a pending order is a failure', function (): void {
    expect((new OrderResponse(['OrderStatus' => '1']))->isFailed())->toBeTrue();
});

test('the success message prefers the response description', function (): void {
    $response = new OrderResponse([
        'OrderStatus' => '2',
        'params' => ['respCode_desc' => 'Approved'],
        'actionCodeDescription' => 'Action description',
    ]);

    expect($response->successMessage())->toBe('Approved');
});

test('the success message falls back to the action description, then to a default', function (): void {
    $withAction = new OrderResponse(['OrderStatus' => '2', 'actionCodeDescription' => 'Action description']);
    $withNothing = new OrderResponse(['OrderStatus' => '2', 'params' => ['respCode_desc' => '']]);

    expect($withAction->successMessage())->toBe('Action description')
        ->and($withNothing->successMessage())->toBe('Payment was successful');
});

test('the success message returns the error message when the payment did not succeed', function (): void {
    $response = new OrderResponse(['errorCode' => '1', 'errorMessage' => 'Payment is cancelled']);

    expect($response->successMessage())->toBe('Payment failed');
});

test('the error message for a rejection is the bilingual rejection notice', function (): void {
    $response = new OrderResponse(['errorCode' => '1', 'actionCode' => '2003']);

    expect($response->errorMessage())->toContain('Your transaction was rejected');
});

test('the error message for a refund says the payment was refunded', function (): void {
    expect((new OrderResponse(['OrderStatus' => '4']))->errorMessage())->toBe('Payment was refunded');
});

test('the error message uses the response description, then the action description, then a default', function (): void {
    $withParam = new OrderResponse(['errorCode' => '1', 'params' => ['respCode_desc' => 'Insufficient funds']]);
    $withAction = new OrderResponse(['errorCode' => '1', 'actionCodeDescription' => 'Session expired']);
    $withNothing = new OrderResponse(['errorCode' => '1']);

    expect($withParam->errorMessage())->toBe('Insufficient funds')
        ->and($withAction->errorMessage())->toBe('Session expired')
        ->and($withNothing->errorMessage())->toBe('Payment failed');
});

test('the card and order accessors read the matching fields', function (): void {
    $response = new OrderResponse([
        'orderId' => 'ORD-1',
        'Ip' => '10.0.0.1',
        'cardholderName' => 'JOHN DOE',
        'expiration' => '2030-12',
        'Pan' => '600000******0001',
        'approvalCode' => 'A1B2',
    ]);

    expect($response->orderId())->toBe('ORD-1')
        ->and($response->ipAddress())->toBe('10.0.0.1')
        ->and($response->cardHolderName())->toBe('JOHN DOE')
        ->and($response->cardExpiry())->toBe('2030-12')
        ->and($response->cardPan())->toBe('600000******0001')
        ->and($response->approvalCode())->toBe('A1B2')
        ->and($response->raw())->toHaveKey('orderId');
});

test('the raw gateway error is exposed whatever the key casing', function (): void {
    $lower = new OrderResponse(['errorCode' => '2', 'errorMessage' => 'Payment is declined']);
    $upper = new OrderResponse(['ErrorCode' => 2, 'ErrorMessage' => 'Payment is declined']);
    $none = new OrderResponse([]);

    expect($lower->gatewayCode())->toBe('2')
        ->and($lower->gatewayMessage())->toBe('Payment is declined')
        ->and($upper->gatewayCode())->toBe('2')
        ->and($upper->gatewayMessage())->toBe('Payment is declined')
        ->and($none->gatewayCode())->toBeNull()
        ->and($none->gatewayMessage())->toBeNull();
});

test('accessors return null for missing or non scalar fields', function (): void {
    $response = new OrderResponse(['Pan' => ['not', 'scalar']]);

    expect($response->orderId())->toBeNull()
        ->and($response->cardPan())->toBeNull();
});
