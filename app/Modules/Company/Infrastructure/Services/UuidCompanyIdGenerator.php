<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Services;

use App\Modules\Company\Application\Contracts\CompanyIdGeneratorInterface;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use Illuminate\Support\Str;

final class UuidCompanyIdGenerator implements CompanyIdGeneratorInterface
{
    public function generate(): CompanyId
    {
        return new CompanyId(
            (string) Str::uuid()
        );
    }
}
