<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Mappers;

use App\Modules\Company\Domain\Entities\Company;
use App\Modules\Company\Domain\Enums\CompanyStatus;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Email;
use App\Modules\Company\Domain\ValueObjects\Subdomain;
use App\Modules\Company\Infrastructure\Models\Tenant;
use App\Modules\Company\Infrastructure\States\Active;
use App\Modules\Company\Infrastructure\States\Failed;
use App\Modules\Company\Infrastructure\States\Pending;
use App\Modules\Company\Infrastructure\States\Provisioning;
use DateTimeImmutable;
use UnexpectedValueException;

final class CompanyMapper
{
    public function toDomain(
        Tenant $tenant,
        string $subdomain,
    ): Company {
        if (
            $tenant->terms_accepted_at === null ||
            $tenant->registration_expires_at === null ||
            $tenant->admin_name === null ||
            $tenant->admin_email === null
        ) {
            throw new UnexpectedValueException(
                'Incomplete company registration data.'
            );
        }

        return Company::reconstitute(
            id: new CompanyId($tenant->id),
            name: $tenant->name,
            email: new Email($tenant->email),
            phone: $tenant->phone,
            country: $tenant->country,
            subdomain: new Subdomain($subdomain),
            adminName: $tenant->admin_name,
            adminEmail: new Email($tenant->admin_email),
            adminPasswordHash: $tenant->admin_password_hash,
            termsAcceptedAt: DateTimeImmutable::createFromInterface(
                $tenant->terms_accepted_at
            ),
            registrationExpiresAt: DateTimeImmutable::createFromInterface(
                $tenant->registration_expires_at
            ),
            status: CompanyStatus::from(
                $tenant->getRawOriginal('status')
            ),
            emailVerifiedAt: $tenant->email_verified_at
                ? DateTimeImmutable::createFromInterface(
                    $tenant->email_verified_at
                )
                : null,
            activatedAt: $tenant->activated_at
                ? DateTimeImmutable::createFromInterface(
                    $tenant->activated_at
                )
                : null,
        );
    }

    public function toPersistence(Company $company): array
    {
        return [
            'id' => $company->id->value,
            'name' => $company->name,
            'email' => $company->email->value,
            'phone' => $company->phone,
            'country' => $company->country,
            'admin_name' => $company->adminName,
            'admin_email' => $company->adminEmail->value,
            'admin_password_hash' => $company->adminPasswordHash(),
            'status' => match ($company->status()) {
                CompanyStatus::PENDING => Pending::class,
                CompanyStatus::PROVISIONING => Provisioning::class,
                CompanyStatus::ACTIVE => Active::class,
                CompanyStatus::FAILED => Failed::class,
            },
            'terms_accepted_at' => $company->termsAcceptedAt,
            'registration_expires_at' => $company->registrationExpiresAt,
            'email_verified_at' => $company->emailVerifiedAt(),
            'activated_at' => $company->activatedAt(),
        ];
    }
}
