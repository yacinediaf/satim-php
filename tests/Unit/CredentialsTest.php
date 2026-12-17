<?php

declare(strict_types=1);

use YacineDiaf\Satim\Config\Credentials;
use YacineDiaf\Satim\Exception\InvalidArgumentException;

test('credentials are built from a valid array', function (): void {
    $credentials = Credentials::fromArray([
        'username' => 'user',
        'password' => 'secret',
        'terminal_id' => 'TERM-1',
    ]);

    expect($credentials->username)->toBe('user')
        ->and($credentials->password)->toBe('secret')
        ->and($credentials->terminalId)->toBe('TERM-1');
});

test('unexpected keys are rejected', function (): void {
    Credentials::fromArray([
        'username' => 'user',
        'password' => 'secret',
        'terminal_id' => 'TERM-1',
        'extra' => 'value',
    ]);
})->throws(InvalidArgumentException::class, 'Unexpected keys found: extra');

test('missing keys are rejected', function (): void {
    Credentials::fromArray(['username' => 'user']);
})->throws(InvalidArgumentException::class, 'Missing required data: password, terminal_id');

test('non string values are rejected', function (): void {
    Credentials::fromArray([
        'username' => 'user',
        'password' => 1234,
        'terminal_id' => 'TERM-1',
    ]);
})->throws(InvalidArgumentException::class, 'The value for password must be a string.');

test('empty values are rejected', function (): void {
    new Credentials('user', '', 'TERM-1');
})->throws(InvalidArgumentException::class, 'The value for password cannot be empty.');

test('the password is masked in debug output', function (): void {
    $debug = (new Credentials('user', 'secret', 'TERM-1'))->__debugInfo();

    expect($debug)->toBe([
        'username' => 'user',
        'password' => '***',
        'terminalId' => 'TERM-1',
    ]);
});
