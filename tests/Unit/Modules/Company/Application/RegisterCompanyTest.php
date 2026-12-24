<?php

declare(strict_types=1);

use App\Modules\Company\Application\Contracts\CompanyIdGeneratorInterface;
use App\Modules\Company\Application\Contracts\CompanyVerificationSenderInterface;
use App\Modules\Company\Application\DTOs\RegisterCompanyData;
use App\Modules\Company\Application\UseCases\RegisterCompany;
use App\Modules\Company\Domain\Entities\Company;
use App\Modules\Company\Domain\Enums\CompanyStatus;
use App\Modules\Company\Domain\Repositories\CompanyRepositoryInterface;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Email;
use App\Modules\Company\Domain\ValueObjects\Subdomain;
use Mockery\MockInterface;

// ==================================================
// Setup
// ==================================================

beforeEach(function () {
    $this->repository = Mockery::mock(
        CompanyRepositoryInterface::class
    );

    $this->idGenerator = Mockery::mock(
        CompanyIdGeneratorInterface::class
    );

    $this->verificationSender = Mockery::mock(
        CompanyVerificationSenderInterface::class
    );

    $this->companyId = new CompanyId(
        '550e8400-e29b-41d4-a716-446655440000'
    );

    $this->useCase = new RegisterCompany(
        repository: $this->repository,
        idGenerator: $this->idGenerator,
        reservedSubdomains: [
            'www',
            'api',
            'admin',
            'mail',
            'app',
            'support',
        ],
        verificationSender: $this->verificationSender,
    );
});

afterEach(function () {
    Mockery::close();
});

// ==================================================
// Helpers
// ==================================================

function createRegisterCompanyDataForTest(
    array $overrides = []
): RegisterCompanyData {
    static $passwordHash = null;

    $passwordHash ??= password_hash(
        'TestPassword123!',
        PASSWORD_BCRYPT
    );

    $data = array_replace([
        'name' => 'Test Company',
        'email' => 'company@example.com',
        'phone' => '+971501234567',
        'country' => 'AE',
        'subdomain' => 'test-company',
        'adminName' => 'Test Admin',
        'adminEmail' => 'admin@example.com',
        'adminPasswordHash' => $passwordHash,
        'termsAccepted' => true,
    ], $overrides);

    return new RegisterCompanyData(...$data);
}

function mockAvailableCompanySubdomain(
    MockInterface $repository,
    MockInterface $idGenerator,
    CompanyId $companyId
): void {
    $repository->shouldReceive('existsBySubdomain')
        ->once()
        ->with(Mockery::on(
            fn (Subdomain $subdomain) => $subdomain->value === 'test-company'
        ))
        ->andReturnFalse();

    $idGenerator->shouldReceive('generate')
        ->once()
        ->andReturn($companyId);
}

// ==================================================
// Successful Registration
// ==================================================

it('registers a company and sends verification email after saving', function () {
    $data = createRegisterCompanyDataForTest();

    $savedCompany = null;

    mockAvailableCompanySubdomain(
        $this->repository,
        $this->idGenerator,
        $this->companyId
    );

    $this->repository->shouldReceive('add')
        ->once()
        ->with(Mockery::type(Company::class))
        ->andReturnUsing(function (
            Company $company
        ) use (&$savedCompany): void {
            $savedCompany = $company;
        });

    $this->verificationSender->shouldReceive('send')
        ->once()
        ->andReturnUsing(function (
            CompanyId $companyId,
            Email $adminEmail,
            DateTimeImmutable $expiresAt
        ) use (&$savedCompany, $data): void {
            expect($savedCompany)
                ->toBeInstanceOf(Company::class);

            expect($companyId)
                ->toBe($savedCompany->id);

            expect($adminEmail)
                ->toEqual(new Email($data->adminEmail));

            expect($expiresAt)
                ->toEqual(
                    $savedCompany->registrationExpiresAt()
                );
        });

    $result = $this->useCase->execute($data);

    expect($result)
        ->toBe($this->companyId);

    expect($savedCompany->id)
        ->toBe($this->companyId);

    expect($savedCompany->name)
        ->toBe($data->name);

    expect($savedCompany->email)
        ->toEqual(new Email($data->email));

    expect($savedCompany->phone)
        ->toBe($data->phone);

    expect($savedCompany->country)
        ->toBe($data->country);

    expect($savedCompany->subdomain->value)
        ->toBe($data->subdomain);

    expect($savedCompany->adminName)
        ->toBe($data->adminName);

    expect($savedCompany->adminEmail)
        ->toEqual(new Email($data->adminEmail));

    expect($savedCompany->adminPasswordHash())
        ->toBe($data->adminPasswordHash());

    expect($savedCompany->status())
        ->toBe(CompanyStatus::PENDING);

    expect($savedCompany->isActive())
        ->toBeFalse();

    expect($savedCompany->isEmailVerified())
        ->toBeFalse();

    expect($savedCompany->activatedAt())
        ->toBeNull();

    expect($savedCompany->termsAcceptedAt
        ->getTimezone()
        ->getName())
        ->toBe('UTC');

    expect($savedCompany->registrationExpiresAt())
        ->toEqual(
            $savedCompany->termsAcceptedAt
                ->modify('+24 hours')
        );
});

// ==================================================
// Subdomain Validation
// ==================================================

it('rejects an invalid subdomain without calling dependencies', function () {
    $data = createRegisterCompanyDataForTest([
        'subdomain' => 'invalid subdomain!',
    ]);

    $this->repository->shouldNotReceive(
        'existsBySubdomain'
    );

    $this->repository->shouldNotReceive('add');

    $this->idGenerator->shouldNotReceive('generate');

    $this->verificationSender->shouldNotReceive('send');

    expect(fn () => $this->useCase->execute($data))
        ->toThrow(InvalidArgumentException::class);
});

it('rejects a reserved subdomain', function (
    string $subdomain
) {
    $data = createRegisterCompanyDataForTest([
        'subdomain' => $subdomain,
    ]);

    $this->repository->shouldNotReceive(
        'existsBySubdomain'
    );

    $this->repository->shouldNotReceive('add');

    $this->idGenerator->shouldNotReceive('generate');

    $this->verificationSender->shouldNotReceive('send');

    expect(fn () => $this->useCase->execute($data))
        ->toThrow(
            DomainException::class,
            'Subdomain is reserved.'
        );
})->with([
    'www',
    'api',
    'admin',
    'mail',
    'app',
    'support',
]);

it('rejects an existing subdomain', function () {
    $data = createRegisterCompanyDataForTest();

    $this->repository->shouldReceive('existsBySubdomain')
        ->once()
        ->with(Mockery::on(
            fn (Subdomain $subdomain) => $subdomain->value === 'test-company'
        ))
        ->andReturnTrue();

    $this->repository->shouldNotReceive('add');

    $this->idGenerator->shouldNotReceive('generate');

    $this->verificationSender->shouldNotReceive('send');

    expect(fn () => $this->useCase->execute($data))
        ->toThrow(
            DomainException::class,
            'Subdomain is already taken.'
        );
});

// ==================================================
// Invalid Registration Data
// ==================================================

it('does not save or send email when domain validation fails', function (
    array $overrides,
    string $exceptionClass,
    ?string $message
) {
    $data = createRegisterCompanyDataForTest($overrides);

    mockAvailableCompanySubdomain(
        $this->repository,
        $this->idGenerator,
        $this->companyId
    );

    $this->repository->shouldNotReceive('add');

    $this->verificationSender->shouldNotReceive('send');

    $operation = fn () => $this->useCase->execute($data);

    if ($message === null) {
        expect($operation)->toThrow($exceptionClass);
    } else {
        expect($operation)->toThrow(
            $exceptionClass,
            $message
        );
    }
})->with([
    'invalid company email' => [
        ['email' => 'invalid-email'],
        InvalidArgumentException::class,
        null,
    ],
    'invalid admin email' => [
        ['adminEmail' => 'invalid-email'],
        InvalidArgumentException::class,
        null,
    ],
    'terms not accepted' => [
        ['termsAccepted' => false],
        DomainException::class,
        'Terms and conditions must be accepted.',
    ],
]);

// ==================================================
// Failure Handling
// ==================================================

it('does not send verification email when saving fails', function () {
    $data = createRegisterCompanyDataForTest();

    mockAvailableCompanySubdomain(
        $this->repository,
        $this->idGenerator,
        $this->companyId
    );

    $this->repository->shouldReceive('add')
        ->once()
        ->andThrow(
            new RuntimeException('Database error.')
        );

    $this->verificationSender->shouldNotReceive('send');

    expect(fn () => $this->useCase->execute($data))
        ->toThrow(
            RuntimeException::class,
            'Database error.'
        );
});

it('propagates verification sender failure after saving the company', function () {
    $data = createRegisterCompanyDataForTest();

    mockAvailableCompanySubdomain(
        $this->repository,
        $this->idGenerator,
        $this->companyId
    );

    $this->repository->shouldReceive('add')
        ->once();

    $this->verificationSender->shouldReceive('send')
        ->once()
        ->andThrow(
            new RuntimeException('Email service unavailable.')
        );

    expect(fn () => $this->useCase->execute($data))
        ->toThrow(
            RuntimeException::class,
            'Email service unavailable.'
        );
});

it('does not save the company when id generation fails', function () {
    $data = createRegisterCompanyDataForTest();

    $this->repository->shouldReceive('existsBySubdomain')
        ->once()
        ->andReturnFalse();

    $this->idGenerator->shouldReceive('generate')
        ->once()
        ->andThrow(
            new RuntimeException('ID generation failed.')
        );

    $this->repository->shouldNotReceive('add');

    $this->verificationSender->shouldNotReceive('send');

    expect(fn () => $this->useCase->execute($data))
        ->toThrow(
            RuntimeException::class,
            'ID generation failed.'
        );
});

it('does not continue when subdomain lookup fails', function () {
    $data = createRegisterCompanyDataForTest();

    $this->repository->shouldReceive('existsBySubdomain')
        ->once()
        ->andThrow(
            new RuntimeException('Database unavailable.')
        );

    $this->idGenerator->shouldNotReceive('generate');

    $this->repository->shouldNotReceive('add');

    $this->verificationSender->shouldNotReceive('send');

    expect(fn () => $this->useCase->execute($data))
        ->toThrow(
            RuntimeException::class,
            'Database unavailable.'
        );
});
