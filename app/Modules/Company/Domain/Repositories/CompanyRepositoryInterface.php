<?php

declare(strict_types=1);

namespace App\Modules\Company\Domain\Repositories;

use App\Modules\Company\Domain\Entities\Company;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Subdomain;

interface CompanyRepositoryInterface
{
    public function add(Company $company): void;

    public function save(Company $company): void;

    public function findById(CompanyId $id): ?Company;

    public function findByIdForUpdate(CompanyId $id): ?Company;

    public function existsBySubdomain(Subdomain $subdomain): bool;
}
