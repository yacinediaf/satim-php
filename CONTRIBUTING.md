# Contributing

Thank you for considering a contribution.

## Setup

```bash
composer install
```

## Quality gate

Every change must pass the full gate before it is submitted:

```bash
composer test
```

This runs Pint (style), PHPStan at level max with strict rules (types), Rector (dry run) and Pest with 100% line coverage on `src/`.

To fix style and refactoring issues automatically:

```bash
composer lint
composer refactor
```

## Guidelines

- Follow PSR-1, PSR-12 and the rules in `pint.json`.
- Every PHP file starts with `declare(strict_types=1);`.
- Keep the value objects immutable and validate in the constructor.
- Business rules belong in the tests. Add a test for every new rule.
- Never log or print credentials or card data.

## Pull requests

Describe the change and link related issues. Update `CHANGELOG.md` under `[Unreleased]`.
