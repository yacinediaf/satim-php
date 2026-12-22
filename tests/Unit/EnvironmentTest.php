<?php

declare(strict_types=1);

use YacineDiaf\Satim\Config\Environment;

test('each environment exposes its gateway base URL', function (Environment $environment, string $url): void {
    expect($environment->baseUrl())->toBe($url);
})->with([
    [Environment::Test, 'https://test2.satim.dz/payment/rest'],
    [Environment::Production, 'https://cib.satim.dz/payment/rest'],
]);
