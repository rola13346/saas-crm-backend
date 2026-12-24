<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\UseCases;

use App\Modules\Company\Application\Contracts\CompanyIdGeneratorInterface;
use App\Modules\Company\Application\Contracts\CompanyVerificationSenderInterface;
use App\Modules\Company\Application\DTOs\RegisterCompanyData;
use App\Modules\Company\Domain\Entities\Company;
use App\Modules\Company\Domain\Repositories\CompanyRepositoryInterface;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Email;
use App\Modules\Company\Domain\ValueObjects\Subdomain;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use SensitiveParameter;

final class RegisterCompany
{
    public function __construct(
        private readonly CompanyRepositoryInterface $repository,
        private readonly CompanyIdGeneratorInterface $idGenerator,
        private readonly array $reservedSubdomains,
        private readonly CompanyVerificationSenderInterface $verificationSender,

    ) {}

    public function execute(
        #[SensitiveParameter] RegisterCompanyData $data
    ): CompanyId {
        $subdomain = new Subdomain($data->subdomain);

        if (in_array(
            $subdomain->value,
            $this->reservedSubdomains,
            true
        )) {
            throw new DomainException(
                'Subdomain is reserved.'
            );
        }

        if ($this->repository->existsBySubdomain($subdomain)) {
            throw new DomainException(
                'Subdomain is already taken.'
            );
        }

        $company = Company::register(
            id: $this->idGenerator->generate(),
            name: $data->name,
            email: new Email($data->email),
            phone: $data->phone,
            country: $data->country,
            subdomain: $subdomain,
            adminName: $data->adminName,
            adminEmail: new Email($data->adminEmail),
            adminPasswordHash: $data->adminPasswordHash(),
            termsAccepted: $data->termsAccepted,
            registeredAt: new DateTimeImmutable(
                'now',
                new DateTimeZone('UTC')
            ),
        );

        $this->repository->add($company);
        $this->verificationSender->send(
            $company->id,
            $company->adminEmail,
            $company->registrationExpiresAt(),
        );

        return $company->id;
    }
}
