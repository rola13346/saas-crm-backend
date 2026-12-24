<?php

declare(strict_types=1);

namespace App\Modules\Company\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class Email
{
    public function __construct(
        public string $value,
    ) {
        if (
            strlen($value) > 255 ||
            ! filter_var($value, FILTER_VALIDATE_EMAIL)
        ) {
            throw new InvalidArgumentException(
                'Invalid email address.'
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
