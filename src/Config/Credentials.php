<?php

declare(strict_types=1);

namespace YacineDiaf\Satim\Config;

use YacineDiaf\Satim\Exception\InvalidArgumentException;

/**
 * Merchant credentials used to authenticate against the Satim API.
 */
final readonly class Credentials
{
    /** @var list<string> */
    private const KEYS = ['username', 'password', 'terminal_id'];

    public function __construct(
        public string $username,
        public string $password,
        public string $terminalId,
    ) {
        foreach (['username' => $username, 'password' => $password, 'terminal_id' => $terminalId] as $name => $value) {
            if ($value === '') {
                throw new InvalidArgumentException(sprintf('The value for %s cannot be empty.', $name));
            }
        }
    }

    /**
     * @param array<array-key, mixed> $data expects the keys username, password and terminal_id
     *
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        $unexpected = array_diff(array_keys($data), self::KEYS);

        if ($unexpected !== []) {
            throw new InvalidArgumentException('Unexpected keys found: ' . implode(', ', $unexpected));
        }

        $missing = array_diff(self::KEYS, array_keys($data));

        if ($missing !== []) {
            throw new InvalidArgumentException('Missing required data: ' . implode(', ', $missing));
        }

        return new self(
            self::string($data, 'username'),
            self::string($data, 'password'),
            self::string($data, 'terminal_id'),
        );
    }

    /**
     * Keeps the password out of var_dump() and print_r() output.
     *
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return [
            'username' => $this->username,
            'password' => '***',
            'terminalId' => $this->terminalId,
        ];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key];

        if (! is_string($value)) {
            throw new InvalidArgumentException(sprintf('The value for %s must be a string.', $key));
        }

        return $value;
    }
}
