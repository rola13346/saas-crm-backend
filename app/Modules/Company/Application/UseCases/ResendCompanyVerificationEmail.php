<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\UseCases;

use App\Modules\Company\Application\Contracts\CompanyVerificationSenderInterface;
use App\Modules\Company\Domain\Repositories\CompanyRepositoryInterface;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use DateTimeImmutable;
use DateTimeZone;

final class ResendCompanyVerificationEmail
{
    public function __construct(
        private readonly CompanyRepositoryInterface $repository,
        private readonly CompanyVerificationSenderInterface $verificationSender,
    ) {}

    public function execute(CompanyId $companyId): void
    {
        $company = $this->repository->findById($companyId);

        if ($company === null) {
            return;
        }

        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone('UTC')
        );

        if (! $company->canResendVerificationEmail($now)) {
            return;
        }

        $this->verificationSender->send(
            $company->id,
            $company->adminEmail,
            $company->registrationExpiresAt(),
        );
    }
}
