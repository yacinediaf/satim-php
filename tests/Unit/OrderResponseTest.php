<?php

declare(strict_types=1);

use YacineDiaf\Satim\Response\OrderResponse;
use YacineDiaf\Satim\Response\OrderStatus;
use YacineDiaf\Satim\Response\PaymentStatus;

test('the OrderStatus enum matches the gateway codes', function (): void {
    expect(OrderStatus::Registered->value)->toBe(0)
        ->and(OrderStatus::Deposited->value)->toBe(2)
        ->and(OrderStatus::Refunded->value)->toBe(4)
        ->and(OrderStatus::Declined->value)->toBe(6)
        ->and(OrderStatus::DeclinedFallback->value)->toBe(-1)
        ->and(OrderStatus::tryFrom(1))->toBeNull()
        ->and(OrderStatus::tryFrom(3))->toBeNull();
});

test('the status is resolved from the gateway fields', function (array $raw, PaymentStatus $expected): void {
    expect((new OrderResponse($raw))->status())->toBe($expected);
})->with([
    'deposited (2)' => [['errorCode' => '0', 'OrderStatus' => '2'], PaymentStatus::Successful],
    'deposited as an integer' => [['errorCode' => 0, 'OrderStatus' => 2], PaymentStatus::Successful],
    'refunded (4)' => [['errorCode' => '0', 'OrderStatus' => '4'], PaymentStatus::Refunded],
    'registered, not paid (0)' => [['errorCode' => '0', 'OrderStatus' => '0'], PaymentStatus::Pending],
    'registered with an expired session' => [['errorCode' => '0', 'OrderStatus' => '0', 'actionCode' => '-2007'], PaymentStatus::Expired],
    'declined (6) without a request error' => [['errorCode' => '0', 'OrderStatus' => '6'], PaymentStatus::Rejected],
    'declined fallback (-1)' => [['errorCode' => '0', 'OrderStatus' => '-1'], PaymentStatus::Rejected],
    'declined message' => [['errorCode' => '1', 'errorMessage' => 'Payment is declined'], PaymentStatus::Rejected],
    'action code 2003' => [['errorCode' => '1', 'actionCode' => '2003'], PaymentStatus::Rejected],
    'cancelled message' => [['errorCode' => '1', 'errorMessage' => 'Payment is cancelled'], PaymentStatus::Cancelled],
    'action code 10' => [['errorCode' => '1', 'actionCode' => '10'], PaymentStatus::Cancelled],
    'unmapped status 1' => [['errorCode' => '0', 'OrderStatus' => '1'], PaymentStatus::Failed],
    'unmapped status 3' => [['errorCode' => '0', 'OrderStatus' => '3'], PaymentStatus::Failed],
    'non-numeric status' => [['errorCode' => '0', 'OrderStatus' => 'abc'], PaymentStatus::Failed],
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

test('a pending order is neither successful nor failed', function (): void {
    $response = new OrderResponse(['errorCode' => '0', 'OrderStatus' => '0']);

    expect($response->isPending())->toBeTrue()
        ->and($response->isSuccessful())->toBeFalse()
        ->and($response->isFailed())->toBeFalse()
        ->and($response->errorMessage())->toBe('Payment is pending');
});

test('each unsuccessful final state counts as a failure', function (array $raw): void {
    expect((new OrderResponse($raw))->isFailed())->toBeTrue();
})->with([
    'rejected' => [['errorCode' => '0', 'OrderStatus' => '6']],
    'cancelled' => [['errorCode' => '1', 'actionCode' => '10']],
    'expired' => [['errorCode' => '0', 'actionCode' => '-2007']],
    'unknown status' => [['errorCode' => '0', 'OrderStatus' => '3']],
]);

test('the flags follow the resolved status', function (): void {
    $rejected = new OrderResponse(['errorCode' => '0', 'OrderStatus' => '6']);
    $cancelled = new OrderResponse(['errorCode' => '1', 'actionCode' => '10']);
    $expired = new OrderResponse(['errorCode' => '0', 'actionCode' => '-2007']);

    expect($rejected->isRejected())->toBeTrue()
        ->and($rejected->isCancelled())->toBeFalse()
        ->and($cancelled->isCancelled())->toBeTrue()
        ->and($expired->isExpired())->toBeTrue()
        ->and($expired->isRejected())->toBeFalse();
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
        'params' => ['respCode' => '00'],
    ]);

    expect($response->orderId())->toBe('ORD-1')
        ->and($response->ipAddress())->toBe('10.0.0.1')
        ->and($response->cardHolderName())->toBe('JOHN DOE')
        ->and($response->cardExpiry())->toBe('2030-12')
        ->and($response->cardPan())->toBe('600000******0001')
        ->and($response->approvalCode())->toBe('A1B2')
        ->and($response->respCode())->toBe('00')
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
        ->and($response->cardPan())->toBeNull()
        ->and($response->respCode())->toBeNull();
});

test('the amount and action code accessors read the matching fields', function (): void {
    $response = new OrderResponse([
        'amount' => '150000',
        'actionCode' => '-2007',
        'actionCodeDescription' => 'Session expired',
    ]);

    expect($response->amount())->toBe('150000')
        ->and($response->actionCode())->toBe(-2007)
        ->and($response->actionCodeDescription())->toBe('Session expired')
        ->and((new OrderResponse(['actionCode' => 0]))->actionCode())->toBe(0)
        ->and((new OrderResponse(['actionCode' => 'abc']))->actionCode())->toBeNull()
        ->and((new OrderResponse([]))->actionCode())->toBeNull()
        ->and((new OrderResponse([]))->amount())->toBeNull()
        ->and((new OrderResponse([]))->actionCodeDescription())->toBeNull();
});
