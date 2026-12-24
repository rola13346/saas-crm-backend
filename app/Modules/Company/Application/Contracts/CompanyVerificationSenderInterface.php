<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Contracts;

use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Email;
use DateTimeImmutable;

interface CompanyVerificationSenderInterface
{
    public function send(
        CompanyId $companyId,
        Email $adminEmail,
        DateTimeImmutable $expiresAt,
    ): void;
}
