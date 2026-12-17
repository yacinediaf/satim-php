<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Exception;

/**
 * The gateway refused an operation and returned its own error code and message.
 */
final class GatewayException extends \RuntimeException implements SatimException
{
    public function __construct(
        string $message,
        public readonly ?string $gatewayCode = null,
        public readonly ?string $gatewayMessage = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
