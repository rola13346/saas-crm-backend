<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Contracts;

interface PasswordHasherInterface
{
    public function hash(string $password): string;
}
