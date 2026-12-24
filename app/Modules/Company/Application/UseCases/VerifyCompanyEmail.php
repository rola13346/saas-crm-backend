<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\UseCases;

use App\Modules\Company\Application\Contracts\CentralTransactionManagerInterface;
use App\Modules\Company\Domain\Repositories\CompanyRepositoryInterface;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class VerifyCompanyEmail
{
    public function __construct(
        private readonly CompanyRepositoryInterface $repository,
        private readonly CentralTransactionManagerInterface $transactionManager,
    ) {}

    public function execute(
        CompanyId $companyId,
        string $emailHash,
    ): void {
        $this->transactionManager->run(
            function () use ($companyId, $emailHash): void {
                $company = $this->repository
                    ->findByIdForUpdate($companyId);

                if ($company === null) {
                    throw new DomainException(
                        'Company not found.'
                    );
                }

                $expectedHash = hash(
                    'sha256',
                    $company->adminEmail->value
                );

                if (! hash_equals($expectedHash, $emailHash)) {
                    throw new DomainException(
                        'Invalid verification request.'
                    );
                }

                if ($company->isEmailVerified()) {
                    return;
                }

                $company->verifyEmail(
                    new DateTimeImmutable(
                        'now',
                        new DateTimeZone('UTC')
                    )
                );

                $this->repository->save($company);
            }
        );
    }
}
