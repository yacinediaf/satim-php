<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Exception;

/**
 * A value supplied by the caller breaks a validation rule.
 */
final class InvalidArgumentException extends \InvalidArgumentException implements SatimException {}
