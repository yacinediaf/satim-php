<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Config;

/**
 * Gateway environments. Each case is backed by its API base URL.
 */
enum Environment: string
{
    case Test = 'https://test2.satim.dz/payment/rest';
    case Production = 'https://cib.satim.dz/payment/rest';

    public function baseUrl(): string
    {
        return $this->value;
    }
}
