<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Response;

/**
 * Reads the gateway error fields, whose key casing varies between endpoints
 * (errorCode and ErrorCode, errorMessage and ErrorMessage).
 *
 * @internal
 */
final class ErrorFields
{
    /**
     * @param array<array-key, mixed> $data
     */
    public static function code(array $data): ?string
    {
        return self::scalar($data['errorCode'] ?? $data['ErrorCode'] ?? null);
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function message(array $data): ?string
    {
        return self::scalar($data['errorMessage'] ?? $data['ErrorMessage'] ?? null);
    }

    private static function scalar(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }
}
