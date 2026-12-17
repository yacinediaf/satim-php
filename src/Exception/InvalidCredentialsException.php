<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Exception;

/**
 * The gateway rejected the username, password or terminal ID.
 */
final class InvalidCredentialsException extends \RuntimeException implements SatimException {}
