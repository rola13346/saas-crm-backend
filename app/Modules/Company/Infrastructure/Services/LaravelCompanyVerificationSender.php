<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Services;

use App\Modules\Company\Application\Contracts\CompanyVerificationSenderInterface;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Email;
use App\Modules\Company\Infrastructure\Mail\CompanyVerificationMail;
use DateTimeImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

final class LaravelCompanyVerificationSender implements CompanyVerificationSenderInterface
{
    public function send(
        CompanyId $companyId,
        Email $adminEmail,
        DateTimeImmutable $expiresAt,
    ): void {
        $verificationUrl = URL::temporarySignedRoute(
            'companies.verify-email',
            $expiresAt,
            [
                'companyId' => $companyId->value,
                'emailHash' => hash('sha256', $adminEmail->value),
            ],
        );

        Mail::to($adminEmail->value)->queue(
            (new CompanyVerificationMail($verificationUrl))
                ->afterCommit()
        );
    }
}
