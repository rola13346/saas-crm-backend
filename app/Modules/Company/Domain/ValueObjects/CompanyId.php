<?php

declare(strict_types=1);

namespace App\Modules\Company\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class CompanyId
{
    public string $value;

    public function __construct(string $value)
    {
        if (! preg_match(
            '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i',
            $value
        )) {
            throw new InvalidArgumentException(
                'Invalid company UUID format.'
            );
        }

        $this->value = strtolower($value);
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
