<?php

declare(strict_types=1);

namespace App\Modules\Company\Presentation\Http\Controllers;

use App\Modules\Company\Application\UseCases\ResendCompanyVerificationEmail;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use Illuminate\Http\JsonResponse;

final class ResendCompanyVerificationEmailController
{
    public function __construct(
        private readonly ResendCompanyVerificationEmail $useCase,
    ) {}

    public function __invoke(
        string $companyId
    ): JsonResponse {
        $this->useCase->execute(
            new CompanyId($companyId)
        );

        return response()->json([
            'message' => 'If eligible, a verification email will be sent.',
        ], 202);
    }
}
