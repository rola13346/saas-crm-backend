<?php

declare(strict_types=1);

namespace App\Modules\Company\Presentation\Http\Controllers;

use App\Modules\Company\Application\UseCases\VerifyCompanyEmail;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class VerifyCompanyEmailController
{
    public function __construct(
        private readonly VerifyCompanyEmail $useCase,
    ) {}

    public function __invoke(
        Request $request,
        string $companyId,
    ): JsonResponse {
        $emailHash = $request->query('emailHash');

        if (! is_string($emailHash)) {
            return response()->json([
                'message' => 'Invalid verification request.',
            ], 422);
        }

        try {
            $this->useCase->execute(
                new CompanyId($companyId),
                $emailHash,
            );
        } catch (DomainException|InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Company email verified successfully.',
        ], 200);
    }
}
