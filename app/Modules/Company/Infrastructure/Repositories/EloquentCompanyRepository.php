<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Repositories;

use App\Modules\Company\Domain\Entities\Company;
use App\Modules\Company\Domain\Repositories\CompanyRepositoryInterface;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Subdomain;
use App\Modules\Company\Infrastructure\Mappers\CompanyMapper;
use App\Modules\Company\Infrastructure\Models\Tenant;
use Illuminate\Support\Facades\DB;

final class EloquentCompanyRepository implements CompanyRepositoryInterface
{
    public function __construct(
        private readonly CompanyMapper $mapper,
    ) {}

    public function add(Company $company): void
    {
        DB::connection(
            config('tenancy.database.central_connection')
        )->transaction(function () use ($company) {

            $tenant = new Tenant;

            $tenant->forceFill(
                $this->mapper->toPersistence($company)
            );

            $tenant->save();

            $tenant->domains()->create([
                'domain' => $company->subdomain->value,
            ]);
        });
    }

    public function save(Company $company): void
    {
        $tenant = Tenant::query()->findOrFail(
            $company->id->value
        );

        $attributes = $this->mapper->toPersistence($company);

        unset($attributes['id']);

        $tenant->forceFill($attributes);

        $tenant->save();
    }

    public function findById(CompanyId $id): ?Company
    {
        $tenant = Tenant::query()
            ->with('domains')
            ->find($id->value);

        if ($tenant === null) {
            return null;
        }

        $subdomain = $tenant->domains->sole()->domain;

        return $this->mapper->toDomain(
            $tenant,
            $subdomain,
        );
    }

    public function existsBySubdomain(
        Subdomain $subdomain
    ): bool {
        return Tenant::query()
            ->whereHas('domains', function ($query) use ($subdomain) {
                $query->where('domain', $subdomain->value);
            })
            ->exists();
    }

    public function findByIdForUpdate(CompanyId $id): ?Company
    {
        $tenant = Tenant::query()
            ->with('domains')
            ->lockForUpdate()
            ->find($id->value);

        if ($tenant === null) {
            return null;
        }

        return $this->mapper->toDomain(
            $tenant,
            $tenant->domains->sole()->domain
        );
    }
}
