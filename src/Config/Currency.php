<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Config;

/**
 * Currencies accepted by Satim.
 */
enum Currency: string
{
    case DZD = 'DZD';
    case USD = 'USD';
    case EUR = 'EUR';

    /**
     * The ISO 4217 numeric code sent to the gateway.
     */
    public function isoNumericCode(): string
    {
        return match ($this) {
            self::DZD => '012',
            self::USD => '840',
            self::EUR => '978',
        };
    }
}
