<?php

declare(strict_types=1);

use App\Modules\Company\Domain\Entities\Company;
use App\Modules\Company\Domain\Enums\CompanyStatus;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Email;
use App\Modules\Company\Domain\ValueObjects\Subdomain;

/*
|--------------------------------------------------------------------------
| Helper Functions
|--------------------------------------------------------------------------
*/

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
        adminPasswordHash: password_hash(
            'TestPassword123!',
            PASSWORD_BCRYPT
        ),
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

/*
|--------------------------------------------------------------------------
| Company Registration
|--------------------------------------------------------------------------
*/

describe('Company Registration', function () {

    it('creates a new company with pending status', function () {
        $company = createCompanyForTest();

        expect($company->status())
            ->toBe(CompanyStatus::PENDING);
    });

    it('registers a company with unverified email', function () {
        $company = createCompanyForTest();

        expect($company->isEmailVerified())
            ->toBeFalse();

        expect($company->emailVerifiedAt())
            ->toBeNull();
    });

    it('registers an inactive company', function () {
        $company = createCompanyForTest();

        expect($company->isActive())
            ->toBeFalse();

        expect($company->activatedAt())
            ->toBeNull();
    });

    it('rejects registration without accepting terms', function () {
        expect(fn () => createCompanyForTest(false))
            ->toThrow(
                DomainException::class,
                'Terms and conditions must be accepted.'
            );
    });

    it('stores the terms acceptance date', function () {
        $company = createCompanyForTest();

        expect($company->termsAcceptedAt)
            ->toEqual(
                new DateTimeImmutable(
                    '2026-01-01 10:00:00',
                    new DateTimeZone('UTC')
                )
            );
    });

    it('sets registration expiration to 24 hours', function () {
        $company = createCompanyForTest();

        expect($company->registrationExpiresAt())
            ->toEqual(
                $company->termsAcceptedAt->modify('+24 hours')
            );
    });

    it('stores the admin password hash during registration', function () {
        $company = createCompanyForTest();

        expect($company->adminPasswordHash())
            ->not->toBeNull();

        expect(
            password_verify(
                'TestPassword123!',
                $company->adminPasswordHash()
            )
        )->toBeTrue();
    });

});

/*
|--------------------------------------------------------------------------
| Email Verification
|--------------------------------------------------------------------------
*/

describe('Email Verification', function () {

    it('verifies the company email', function () {
        $company = createCompanyForTest();

        $verifiedAt = $company->termsAcceptedAt
            ->modify('+1 hour');

        $company->verifyEmail($verifiedAt);

        expect($company->isEmailVerified())
            ->toBeTrue();

        expect($company->emailVerifiedAt())
            ->toEqual($verifiedAt);
    });

    it('keeps the company pending after email verification', function () {
        $company = createVerifiedCompanyForTest();

        expect($company->status())
            ->toBe(CompanyStatus::PENDING);

        expect($company->isActive())
            ->toBeFalse();
    });

    it('rejects email verification after registration expires', function () {
        $company = createCompanyForTest();

        $verifiedAt = $company->registrationExpiresAt()
            ->modify('+1 hour');

        expect(fn () => $company->verifyEmail($verifiedAt))
            ->toThrow(
                DomainException::class,
                'Company registration has expired.'
            );

        expect($company->isEmailVerified())
            ->toBeFalse();
    });

    it('rejects email verification exactly at expiration', function () {
        $company = createCompanyForTest();

        expect(
            fn () => $company->verifyEmail(
                $company->registrationExpiresAt()
            )
        )->toThrow(
            DomainException::class,
            'Company registration has expired.'
        );
    });

    it('allows verification one second before expiration', function () {
        $company = createCompanyForTest();

        $company->verifyEmail(
            $company->registrationExpiresAt()
                ->modify('-1 second')
        );

        expect($company->isEmailVerified())
            ->toBeTrue();
    });

    it('preserves the original verification date when verified twice', function () {
        $company = createCompanyForTest();

        $firstVerification = $company->termsAcceptedAt
            ->modify('+1 hour');

        $secondVerification = $company->termsAcceptedAt
            ->modify('+2 hours');

        $company->verifyEmail($firstVerification);

        $company->verifyEmail($secondVerification);

        expect($company->emailVerifiedAt())
            ->toEqual($firstVerification);
    });

    it('does not change verification date after expiration if already verified', function () {
        $company = createVerifiedCompanyForTest();

        $originalVerification = $company->emailVerifiedAt();

        $company->verifyEmail(
            $company->registrationExpiresAt()
                ->modify('+1 hour')
        );

        expect($company->emailVerifiedAt())
            ->toEqual($originalVerification);
    });

    it('rejects verification for an unverified non-pending company', function (
        CompanyStatus $status
    ) {
        $original = createCompanyForTest();

        $company = Company::reconstitute(
            id: $original->id,
            name: $original->name,
            email: $original->email,
            phone: $original->phone,
            country: $original->country,
            subdomain: $original->subdomain,
            adminName: $original->adminName,
            adminEmail: $original->adminEmail,
            adminPasswordHash: $original->adminPasswordHash(),
            termsAcceptedAt: $original->termsAcceptedAt,
            registrationExpiresAt: $original->registrationExpiresAt(),
            status: $status,
            emailVerifiedAt: null,
            activatedAt: null,
        );

        expect(
            fn () => $company->verifyEmail(
                $company->termsAcceptedAt->modify('+1 hour')
            )
        )->toThrow(
            DomainException::class,
            'Company email cannot be verified.'
        );
    })->with([
        CompanyStatus::ACTIVE,
        CompanyStatus::FAILED,
        CompanyStatus::PROVISIONING,
    ]);

});

/*
|--------------------------------------------------------------------------
| Tenant Database Provisioning
|--------------------------------------------------------------------------
*/

describe('Tenant Provisioning', function () {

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

    it('starts provisioning after email verification', function () {
        $company = createVerifiedCompanyForTest();

        $company->startProvisioning();

        expect($company->status())
            ->toBe(CompanyStatus::PROVISIONING);
    });

    it('does not activate a company during provisioning', function () {
        $company = createProvisioningCompanyForTest();

        expect($company->isActive())
            ->toBeFalse();

        expect($company->activatedAt())
            ->toBeNull();
    });

    it('rejects starting provisioning twice', function () {
        $company = createProvisioningCompanyForTest();

        expect(fn () => $company->startProvisioning())
            ->toThrow(
                DomainException::class,
                'Company cannot start provisioning.'
            );
    });

    it('rejects provisioning for an active company', function () {
        $company = createActiveCompanyForTest();

        expect(fn () => $company->startProvisioning())
            ->toThrow(
                DomainException::class,
                'Company cannot start provisioning.'
            );
    });

    it('allows retrying failed provisioning', function () {
        $company = createFailedCompanyForTest();

        $company->startProvisioning();

        expect($company->status())
            ->toBe(CompanyStatus::PROVISIONING);
    });

    it('preserves the admin password hash during provisioning', function () {
        $company = createVerifiedCompanyForTest();

        $originalHash = $company->adminPasswordHash();

        $company->startProvisioning();

        expect($company->adminPasswordHash())
            ->toBe($originalHash);
    });

});

/*
|--------------------------------------------------------------------------
| Company Activation
|--------------------------------------------------------------------------
*/

describe('Company Activation', function () {

    it('activates a provisioning company', function () {
        $company = createProvisioningCompanyForTest();

        $activatedAt = $company->termsAcceptedAt
            ->modify('+2 hours');

        $company->activate($activatedAt);

        expect($company->status())
            ->toBe(CompanyStatus::ACTIVE);

        expect($company->isActive())
            ->toBeTrue();

        expect($company->activatedAt())
            ->toEqual($activatedAt);
    });

    it('rejects activation of a pending company', function () {
        $company = createCompanyForTest();

        expect(
            fn () => $company->activate(
                $company->termsAcceptedAt->modify('+2 hours')
            )
        )->toThrow(
            DomainException::class,
            'Company cannot be activated.'
        );
    });

    it('rejects activation of a verified company before provisioning', function () {
        $company = createVerifiedCompanyForTest();

        expect(
            fn () => $company->activate(
                $company->termsAcceptedAt->modify('+2 hours')
            )
        )->toThrow(
            DomainException::class,
            'Company cannot be activated.'
        );
    });

    it('rejects activation of a failed company', function () {
        $company = createFailedCompanyForTest();

        expect(
            fn () => $company->activate(
                $company->termsAcceptedAt->modify('+2 hours')
            )
        )->toThrow(
            DomainException::class,
            'Company cannot be activated.'
        );
    });

    it('rejects activating an already active company', function () {
        $company = createActiveCompanyForTest();

        expect(
            fn () => $company->activate(
                $company->termsAcceptedAt->modify('+3 hours')
            )
        )->toThrow(
            DomainException::class,
            'Company cannot be activated.'
        );
    });

    it('removes the admin password hash after activation', function () {
        $company = createProvisioningCompanyForTest();

        expect($company->adminPasswordHash())
            ->not->toBeNull();

        $company->activate(
            $company->termsAcceptedAt->modify('+2 hours')
        );

        expect($company->adminPasswordHash())
            ->toBeNull();
    });

    it('preserves email verification after activation', function () {
        $company = createProvisioningCompanyForTest();

        $verifiedAt = $company->emailVerifiedAt();

        $company->activate(
            $company->termsAcceptedAt->modify('+2 hours')
        );

        expect($company->isEmailVerified())
            ->toBeTrue();

        expect($company->emailVerifiedAt())
            ->toEqual($verifiedAt);
    });

});

/*
|--------------------------------------------------------------------------
| Provisioning Failure
|--------------------------------------------------------------------------
*/

describe('Provisioning Failure', function () {

    it('marks a provisioning company as failed', function () {
        $company = createProvisioningCompanyForTest();

        $company->markAsFailed();

        expect($company->status())
            ->toBe(CompanyStatus::FAILED);

        expect($company->isActive())
            ->toBeFalse();
    });

    it('rejects marking a pending company as failed', function () {
        $company = createCompanyForTest();

        expect(fn () => $company->markAsFailed())
            ->toThrow(
                DomainException::class,
                'Company cannot be marked as failed.'
            );
    });

    it('rejects marking an active company as failed', function () {
        $company = createActiveCompanyForTest();

        expect(fn () => $company->markAsFailed())
            ->toThrow(
                DomainException::class,
                'Company cannot be marked as failed.'
            );
    });

    it('rejects marking an already failed company as failed', function () {
        $company = createFailedCompanyForTest();

        expect(fn () => $company->markAsFailed())
            ->toThrow(
                DomainException::class,
                'Company cannot be marked as failed.'
            );
    });

    it('preserves the admin password hash after failure', function () {
        $company = createProvisioningCompanyForTest();

        $originalHash = $company->adminPasswordHash();

        $company->markAsFailed();

        expect($company->adminPasswordHash())
            ->toBe($originalHash);
    });

    it('preserves email verification after failure', function () {
        $company = createFailedCompanyForTest();

        expect($company->isEmailVerified())
            ->toBeTrue();
    });

    it('activates a company after retrying failed provisioning', function () {
        $company = createFailedCompanyForTest();

        $company->startProvisioning();

        $company->activate(
            $company->termsAcceptedAt->modify('+3 hours')
        );

        expect($company->status())
            ->toBe(CompanyStatus::ACTIVE);

        expect($company->adminPasswordHash())
            ->toBeNull();
    });

});

/*
|--------------------------------------------------------------------------
| Resend Verification Email
|--------------------------------------------------------------------------
*/

describe('Resend Verification Email', function () {

    it('allows resending verification email for a pending unverified company', function () {
        $company = createCompanyForTest();

        $now = $company->termsAcceptedAt->modify('+1 hour');

        expect($company->canResendVerificationEmail($now))
            ->toBeTrue();
    });

    it('rejects resending verification email after verification', function () {
        $company = createVerifiedCompanyForTest();

        $now = $company->termsAcceptedAt->modify('+2 hours');

        expect($company->canResendVerificationEmail($now))
            ->toBeFalse();
    });

    it('rejects resending verification email after expiration', function () {
        $company = createCompanyForTest();

        $now = $company->registrationExpiresAt()
            ->modify('+1 second');

        expect($company->canResendVerificationEmail($now))
            ->toBeFalse();
    });

    it('rejects resending verification email exactly at expiration', function () {
        $company = createCompanyForTest();

        expect(
            $company->canResendVerificationEmail(
                $company->registrationExpiresAt()
            )
        )->toBeFalse();
    });

    it('allows resending verification email one second before expiration', function () {
        $company = createCompanyForTest();

        $now = $company->registrationExpiresAt()
            ->modify('-1 second');

        expect($company->canResendVerificationEmail($now))
            ->toBeTrue();
    });

    it('rejects resending verification email during provisioning', function () {
        $company = createProvisioningCompanyForTest();

        $now = $company->termsAcceptedAt->modify('+2 hours');

        expect($company->canResendVerificationEmail($now))
            ->toBeFalse();
    });

    it('rejects resending verification email for an active company', function () {
        $company = createActiveCompanyForTest();

        $now = $company->termsAcceptedAt->modify('+3 hours');

        expect($company->canResendVerificationEmail($now))
            ->toBeFalse();
    });

    it('rejects resending verification email for a failed company', function () {
        $company = createFailedCompanyForTest();

        $now = $company->termsAcceptedAt->modify('+2 hours');

        expect($company->canResendVerificationEmail($now))
            ->toBeFalse();
    });

});

/*
|--------------------------------------------------------------------------
| Company Reconstitution
|--------------------------------------------------------------------------
*/

describe('Company Reconstitution', function () {

    it('restores company data and state correctly', function (
        string $state
    ) {
        $original = match ($state) {
            'pending' => createCompanyForTest(),
            'verified' => createVerifiedCompanyForTest(),
            'provisioning' => createProvisioningCompanyForTest(),
            'active' => createActiveCompanyForTest(),
            'failed' => createFailedCompanyForTest(),
        };

        $company = Company::reconstitute(
            id: $original->id,
            name: $original->name,
            email: $original->email,
            phone: $original->phone,
            country: $original->country,
            subdomain: $original->subdomain,
            adminName: $original->adminName,
            adminEmail: $original->adminEmail,
            adminPasswordHash: $original->adminPasswordHash(),
            termsAcceptedAt: $original->termsAcceptedAt,
            registrationExpiresAt: $original->registrationExpiresAt(),
            status: $original->status(),
            emailVerifiedAt: $original->emailVerifiedAt(),
            activatedAt: $original->activatedAt(),
        );

        expect($company->id)->toEqual($original->id);
        expect($company->name)->toBe($original->name);
        expect($company->email)->toEqual($original->email);
        expect($company->phone)->toBe($original->phone);
        expect($company->country)->toBe($original->country);
        expect($company->subdomain)->toEqual($original->subdomain);
        expect($company->adminName)->toBe($original->adminName);
        expect($company->adminEmail)->toEqual($original->adminEmail);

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

    })->with([
        'pending',
        'verified',
        'provisioning',
        'active',
        'failed',
    ]);

});
