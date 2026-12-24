<?php

declare(strict_types=1);

namespace App\Modules\Company\Presentation\Http\Controllers;

use App\Modules\Company\Application\Contracts\PasswordHasherInterface;
use App\Modules\Company\Application\DTOs\RegisterCompanyData;
use App\Modules\Company\Application\UseCases\RegisterCompany;
use App\Modules\Company\Presentation\Http\Requests\RegisterCompanyRequest;
use DomainException;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

final class RegisterCompanyController
{
    public function __construct(
        private readonly RegisterCompany $registerCompany,
        private readonly PasswordHasherInterface $passwordHasher,
    ) {}

    public function __invoke(
        RegisterCompanyRequest $request
    ): JsonResponse {
        $validated = $request->validated();

        $data = new RegisterCompanyData(
            name: $validated['name'],
            email: $validated['email'],
            phone: $validated['phone'],
            country: $validated['country'],
            subdomain: $validated['subdomain'],
            adminName: $validated['admin_name'],
            adminEmail: $validated['admin_email'],
            adminPasswordHash: $this->passwordHasher->hash(
                $validated['admin_password']
            ),
            termsAccepted: $request->boolean('terms_accepted'),
        );

        try {
            $companyId = $this->registerCompany->execute($data);
        } catch (DomainException|InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Company registered successfully.',
            'company_id' => $companyId->value,
        ], 201);
    }
}
