<?php

declare(strict_types=1);

use App\Modules\Company\Domain\Entities\Company;
use App\Modules\Company\Domain\Enums\CompanyStatus;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Email;
use App\Modules\Company\Domain\ValueObjects\Subdomain;

// ==================================================
// Helpers
// ==================================================

function companyTestPasswordHash(): string
{
    static $hash = null;

    return $hash ??= password_hash(
        'TestPassword123!',
        PASSWORD_BCRYPT
    );
}

function createCompanyForTest(
    bool $termsAccepted = true
): Company {
    return Company::register(
        id: new CompanyId(
            '550e8400-e29b-41d4-a716-446655440000'
        ),
        name: 'Test Company',
        email: new Email('company@example.com'),
        phone: '+971501234567',
        country: 'AE',
        subdomain: new Subdomain('test-company'),
        adminName: 'Test Admin',
        adminEmail: new Email('admin@example.com'),
        adminPasswordHash: companyTestPasswordHash(),
        termsAccepted: $termsAccepted,
        registeredAt: new DateTimeImmutable(
            '2026-01-01 10:00:00',
            new DateTimeZone('UTC')
        ),
    );
}

function createVerifiedCompanyForTest(): Company
{
    $company = createCompanyForTest();

    $company->verifyEmail(
        $company->termsAcceptedAt->modify('+1 hour')
    );

    return $company;
}

function createProvisioningCompanyForTest(): Company
{
    $company = createVerifiedCompanyForTest();

    $company->startProvisioning();

    return $company;
}

function createActiveCompanyForTest(): Company
{
    $company = createProvisioningCompanyForTest();

    $company->activate(
        $company->termsAcceptedAt->modify('+2 hours')
    );

    return $company;
}

function createFailedCompanyForTest(): Company
{
    $company = createProvisioningCompanyForTest();

    $company->markAsFailed();

    return $company;
}

function createCompanyInStateForTest(
    string $state
): Company {
    return match ($state) {
        'pending' => createCompanyForTest(),
        'verified' => createVerifiedCompanyForTest(),
        'provisioning' => createProvisioningCompanyForTest(),
        'active' => createActiveCompanyForTest(),
        'failed' => createFailedCompanyForTest(),
    };
}

function reconstituteCompanyForTest(
    Company $original,
    array $overrides = []
): Company {
    $data = array_replace([
        'id' => $original->id,
        'name' => $original->name,
        'email' => $original->email,
        'phone' => $original->phone,
        'country' => $original->country,
        'subdomain' => $original->subdomain,
        'adminName' => $original->adminName,
        'adminEmail' => $original->adminEmail,
        'adminPasswordHash' => $original->adminPasswordHash(),
        'termsAcceptedAt' => $original->termsAcceptedAt,
        'registrationExpiresAt' => $original->registrationExpiresAt(),
        'status' => $original->status(),
        'emailVerifiedAt' => $original->emailVerifiedAt(),
        'activatedAt' => $original->activatedAt(),
    ], $overrides);

    return Company::reconstitute(...$data);
}

// ==================================================
// Shared Datasets
// ==================================================

dataset('invalid company verification dates', [
    'before registration' => [
        '-1 second',
        'Email verification cannot occur before registration.',
    ],
    'exact expiration' => [
        '+24 hours',
        'Company registration has expired.',
    ],
    'after expiration' => [
        '+24 hours +1 second',
        'Company registration has expired.',
    ],
]);

dataset('company lifecycle states', [
    'pending',
    'verified',
    'provisioning',
    'active',
    'failed',
]);

// ==================================================
// Registration
// ==================================================

it('registers a pending company with correct initial state and dates', function () {
    $company = createCompanyForTest();

    expect($company->status())
        ->toBe(CompanyStatus::PENDING);

    expect($company->isActive())
        ->toBeFalse();

    expect($company->isEmailVerified())
        ->toBeFalse();

    expect($company->emailVerifiedAt())
        ->toBeNull();

    expect($company->activatedAt())
        ->toBeNull();

    expect($company->termsAcceptedAt)
        ->toEqual(
            new DateTimeImmutable(
                '2026-01-01 10:00:00',
                new DateTimeZone('UTC')
            )
        );

    expect($company->registrationExpiresAt())
        ->toEqual(
            $company->termsAcceptedAt->modify('+24 hours')
        );
});

it('rejects registration without accepting terms', function () {
    expect(fn () => createCompanyForTest(false))
        ->toThrow(
            DomainException::class,
            'Terms and conditions must be accepted.'
        );
});

it('stores the supplied admin password hash', function () {
    $company = createCompanyForTest();

    expect($company->adminPasswordHash())
        ->toBe(companyTestPasswordHash());

    expect(password_verify(
        'TestPassword123!',
        $company->adminPasswordHash()
    ))->toBeTrue();
});

// ==================================================
// Email Verification
// ==================================================

it('verifies a company within the allowed registration period', function (
    string $offset
) {
    $company = createCompanyForTest();

    $verifiedAt = $company->termsAcceptedAt
        ->modify($offset);

    $company->verifyEmail($verifiedAt);

    expect($company->isEmailVerified())
        ->toBeTrue();

    expect($company->emailVerifiedAt())
        ->toEqual($verifiedAt);

    expect($company->status())
        ->toBe(CompanyStatus::PENDING);

    expect($company->isActive())
        ->toBeFalse();
})->with([
    'at registration' => ['+0 seconds'],
    'during registration period' => ['+1 hour'],
    'immediately before expiration' => ['+24 hours -1 second'],
]);

it('rejects verification outside the allowed registration period', function (
    string $offset,
    string $message
) {
    $company = createCompanyForTest();

    $verifiedAt = $company->termsAcceptedAt
        ->modify($offset);

    expect(fn () => $company->verifyEmail($verifiedAt))
        ->toThrow(DomainException::class, $message);

    expect($company->isEmailVerified())
        ->toBeFalse();

    expect($company->emailVerifiedAt())
        ->toBeNull();
})->with('invalid company verification dates');

it('preserves the original verification date when verification is repeated', function (
    string $offset
) {
    $company = createVerifiedCompanyForTest();

    $originalVerifiedAt = $company->emailVerifiedAt();

    $company->verifyEmail(
        $company->termsAcceptedAt->modify($offset)
    );

    expect($company->emailVerifiedAt())
        ->toEqual($originalVerifiedAt);
})->with([
    'before expiration' => ['+2 hours'],
    'after expiration' => ['+25 hours'],
]);

// ==================================================
// Provisioning
// ==================================================

it('starts provisioning for a verified company', function () {
    $company = createVerifiedCompanyForTest();

    $originalHash = $company->adminPasswordHash();

    $company->startProvisioning();

    expect($company->status())
        ->toBe(CompanyStatus::PROVISIONING);

    expect($company->isActive())
        ->toBeFalse();

    expect($company->activatedAt())
        ->toBeNull();

    expect($company->adminPasswordHash())
        ->toBe($originalHash);
});

it('rejects provisioning before email verification', function () {
    $company = createCompanyForTest();

    expect(fn () => $company->startProvisioning())
        ->toThrow(
            DomainException::class,
            'Company email must be verified first.'
        );

    expect($company->status())
        ->toBe(CompanyStatus::PENDING);
});

it('rejects provisioning from an invalid state', function (
    string $state
) {
    $company = createCompanyInStateForTest($state);

    $originalStatus = $company->status();

    expect(fn () => $company->startProvisioning())
        ->toThrow(
            DomainException::class,
            'Company cannot start provisioning.'
        );

    expect($company->status())
        ->toBe($originalStatus);
})->with([
    'provisioning',
    'active',
]);

// ==================================================
// Provisioning Failure and Retry
// ==================================================

it('marks provisioning as failed and preserves required registration data', function () {
    $company = createProvisioningCompanyForTest();

    $originalHash = $company->adminPasswordHash();
    $verifiedAt = $company->emailVerifiedAt();

    $company->markAsFailed();

    expect($company->status())
        ->toBe(CompanyStatus::FAILED);

    expect($company->isActive())
        ->toBeFalse();

    expect($company->activatedAt())
        ->toBeNull();

    expect($company->isEmailVerified())
        ->toBeTrue();

    expect($company->emailVerifiedAt())
        ->toEqual($verifiedAt);

    expect($company->adminPasswordHash())
        ->toBe($originalHash);
});

it('rejects marking a company as failed from an invalid state', function (
    string $state
) {
    $company = createCompanyInStateForTest($state);

    $originalStatus = $company->status();

    expect(fn () => $company->markAsFailed())
        ->toThrow(
            DomainException::class,
            'Company cannot be marked as failed.'
        );

    expect($company->status())
        ->toBe($originalStatus);
})->with([
    'pending',
    'active',
    'failed',
]);

it('allows failed provisioning to be retried and completed', function () {
    $company = createFailedCompanyForTest();

    $company->startProvisioning();

    expect($company->status())
        ->toBe(CompanyStatus::PROVISIONING);

    $company->activate(
        $company->termsAcceptedAt->modify('+3 hours')
    );

    expect($company->status())
        ->toBe(CompanyStatus::ACTIVE);

    expect($company->isActive())
        ->toBeTrue();

    expect($company->adminPasswordHash())
        ->toBeNull();
});

// ==================================================
// Activation
// ==================================================

it('activates a provisioning company and clears the admin password hash', function (
    string $offset
) {
    $company = createProvisioningCompanyForTest();

    $verifiedAt = $company->emailVerifiedAt();

    $activatedAt = $company->termsAcceptedAt
        ->modify($offset);

    expect($company->adminPasswordHash())
        ->not->toBeNull();

    $company->activate($activatedAt);

    expect($company->status())
        ->toBe(CompanyStatus::ACTIVE);

    expect($company->isActive())
        ->toBeTrue();

    expect($company->activatedAt())
        ->toEqual($activatedAt);

    expect($company->adminPasswordHash())
        ->toBeNull();

    expect($company->isEmailVerified())
        ->toBeTrue();

    expect($company->emailVerifiedAt())
        ->toEqual($verifiedAt);
})->with([
    'at verification time' => ['+1 hour'],
    'after verification' => ['+2 hours'],
    'after registration expiration' => ['+25 hours'],
]);

it('rejects activation from an invalid company state', function (
    string $state
) {
    $company = createCompanyInStateForTest($state);

    $originalStatus = $company->status();

    expect(fn () => $company->activate(
        $company->termsAcceptedAt->modify('+3 hours')
    ))->toThrow(
        DomainException::class,
        'Company cannot be activated.'
    );

    expect($company->status())
        ->toBe($originalStatus);
})->with([
    'pending',
    'verified',
    'active',
    'failed',
]);

it('rejects activation before email verification date', function () {
    $company = createProvisioningCompanyForTest();

    $originalHash = $company->adminPasswordHash();

    $activatedAt = $company->emailVerifiedAt()
        ->modify('-1 second');

    expect(fn () => $company->activate($activatedAt))
        ->toThrow(
            DomainException::class,
            'Company activation cannot occur before email verification.'
        );

    expect($company->status())
        ->toBe(CompanyStatus::PROVISIONING);

    expect($company->activatedAt())
        ->toBeNull();

    expect($company->adminPasswordHash())
        ->toBe($originalHash);
});

// ==================================================
// Resend Verification Email
// ==================================================

it('validates whether verification email can be resent', function (
    string $state,
    string $offset,
    bool $expected
) {
    $company = createCompanyInStateForTest($state);

    $now = $company->registrationExpiresAt()
        ->modify($offset);

    expect($company->canResendVerificationEmail($now))
        ->toBe($expected);
})->with([
    'pending and not expired' => [
        'pending', '-23 hours', true,
    ],
    'immediately before expiration' => [
        'pending', '-1 second', true,
    ],
    'exact expiration' => [
        'pending', '+0 seconds', false,
    ],
    'after expiration' => [
        'pending', '+1 second', false,
    ],
    'already verified' => [
        'verified', '-22 hours', false,
    ],
    'provisioning company' => [
        'provisioning', '-22 hours', false,
    ],
    'active company' => [
        'active', '-21 hours', false,
    ],
    'failed company' => [
        'failed', '-22 hours', false,
    ],
]);

// ==================================================
// Valid Reconstitution
// ==================================================

it('restores every company property and lifecycle state correctly', function (
    string $state
) {
    $original = createCompanyInStateForTest($state);

    $company = reconstituteCompanyForTest($original);

    expect($company->id)
        ->toEqual($original->id);

    expect($company->name)
        ->toBe($original->name);

    expect($company->email)
        ->toEqual($original->email);

    expect($company->phone)
        ->toBe($original->phone);

    expect($company->country)
        ->toBe($original->country);

    expect($company->subdomain)
        ->toEqual($original->subdomain);

    expect($company->adminName)
        ->toBe($original->adminName);

    expect($company->adminEmail)
        ->toEqual($original->adminEmail);

    expect($company->status())
        ->toBe($original->status());

    expect($company->termsAcceptedAt)
        ->toEqual($original->termsAcceptedAt);

    expect($company->registrationExpiresAt())
        ->toEqual($original->registrationExpiresAt());

    expect($company->emailVerifiedAt())
        ->toEqual($original->emailVerifiedAt());

    expect($company->activatedAt())
        ->toEqual($original->activatedAt());

    expect($company->adminPasswordHash())
        ->toBe($original->adminPasswordHash());

    expect($company->isActive())
        ->toBe($original->isActive());

    expect($company->isEmailVerified())
        ->toBe($original->isEmailVerified());
})->with('company lifecycle states');

// ==================================================
// Invalid Reconstitution / Domain Invariants
// ==================================================

it('rejects restoring a non-pending company without verified email', function (
    CompanyStatus $status
) {
    $original = createCompanyForTest();

    expect(fn () => reconstituteCompanyForTest(
        $original,
        ['status' => $status]
    ))->toThrow(
        DomainException::class,
        'Company email must be verified first.'
    );
})->with([
    CompanyStatus::PROVISIONING,
    CompanyStatus::FAILED,
    CompanyStatus::ACTIVE,
]);

it('rejects restoring an active company without activation date', function () {
    $original = createActiveCompanyForTest();

    expect(fn () => reconstituteCompanyForTest(
        $original,
        ['activatedAt' => null]
    ))->toThrow(
        DomainException::class,
        'Active company must have an activation date.'
    );
});

it('rejects restoring an active company with admin password hash', function () {
    $original = createActiveCompanyForTest();

    expect(fn () => reconstituteCompanyForTest(
        $original,
        ['adminPasswordHash' => companyTestPasswordHash()]
    ))->toThrow(
        DomainException::class,
        'Active company cannot retain admin password hash.'
    );
});

it('rejects restoring a non-active company with an activation date', function (
    CompanyStatus $status
) {
    $original = createVerifiedCompanyForTest();

    expect(fn () => reconstituteCompanyForTest(
        $original,
        [
            'status' => $status,
            'activatedAt' => $original->termsAcceptedAt
                ->modify('+2 hours'),
        ]
    ))->toThrow(
        DomainException::class,
        'Non-active company cannot have an activation date.'
    );
})->with([
    CompanyStatus::PENDING,
    CompanyStatus::PROVISIONING,
    CompanyStatus::FAILED,
]);

it('rejects restoring a company activated before email verification', function () {
    $original = createActiveCompanyForTest();

    expect(fn () => reconstituteCompanyForTest(
        $original,
        [
            'activatedAt' => $original->emailVerifiedAt()
                ->modify('-1 second'),
        ]
    ))->toThrow(
        DomainException::class,
        'Company activation cannot occur before email verification.'
    );
});

it('rejects restoring a company with an invalid email verification date', function (
    string $offset,
    string $message
) {
    $original = createCompanyForTest();

    expect(fn () => reconstituteCompanyForTest(
        $original,
        [
            'emailVerifiedAt' => $original->termsAcceptedAt
                ->modify($offset),
        ]
    ))->toThrow(
        DomainException::class,
        $message
    );
})->with('invalid company verification dates');

it('rejects restoring a company with an invalid registration expiration date', function (
    string $offset
) {
    $original = createCompanyForTest();

    expect(fn () => reconstituteCompanyForTest(
        $original,
        [
            'registrationExpiresAt' => $original->termsAcceptedAt
                ->modify($offset),
        ]
    ))->toThrow(
        DomainException::class,
        'Invalid registration expiration date.'
    );
})->with([
    'before registration' => ['-1 second'],
    'equal to registration' => ['+0 seconds'],
]);
