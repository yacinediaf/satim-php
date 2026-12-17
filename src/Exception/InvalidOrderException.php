<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Exception;

/**
 * The gateway does not know the order ID.
 */
final class InvalidOrderException extends \RuntimeException implements SatimException {}
