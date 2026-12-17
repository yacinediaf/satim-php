<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Exception;

/**
 * The gateway answered with an HTTP error, an invalid body or an unexpected shape.
 */
final class UnexpectedResponseException extends \RuntimeException implements SatimException {}
