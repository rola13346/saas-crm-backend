<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Contracts;

use App\Modules\Company\Domain\ValueObjects\CompanyId;

interface CompanyIdGeneratorInterface
{
    public function generate(): CompanyId;
}
