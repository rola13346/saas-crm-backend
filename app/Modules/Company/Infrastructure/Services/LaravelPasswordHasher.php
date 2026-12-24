<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Services;

use App\Modules\Company\Application\Contracts\PasswordHasherInterface;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

final class LaravelPasswordHasher implements PasswordHasherInterface
{
    public function hash(
        #[SensitiveParameter] string $password
    ): string {
        return Hash::make($password);
    }
}
