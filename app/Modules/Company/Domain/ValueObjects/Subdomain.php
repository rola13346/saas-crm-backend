<?php

declare(strict_types=1);

namespace App\Modules\Company\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class Subdomain
{
    public function __construct(
        public string $value,
    ) {
        $this->validate($value);
    }

    private function validate(string $value): void
    {
        if (strlen($value) < 3 || strlen($value) > 63) {
            throw new InvalidArgumentException(
                'Subdomain must be between 3 and 63 characters.'
            );
        }

        if (! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $value)) {
            throw new InvalidArgumentException(
                'Invalid subdomain format.'
            );
        }
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
