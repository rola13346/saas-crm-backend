
<?php

declare(strict_types=1);

namespace App\Modules\Company\Domain\Entities;

use App\Modules\Company\Domain\Enums\CompanyStatus;
use App\Modules\Company\Domain\ValueObjects\CompanyId;
use App\Modules\Company\Domain\ValueObjects\Email;
use App\Modules\Company\Domain\ValueObjects\Subdomain;
use DateTimeImmutable;
use DomainException;

final class Company
{
    private CompanyStatus $status;

    private ?DateTimeImmutable $emailVerifiedAt = null;

    private ?DateTimeImmutable $activatedAt = null;

    private function __construct(
        public readonly CompanyId $id,
        public readonly string $name,
        public readonly Email $email,
        public readonly string $phone,
        public readonly string $country,
        public readonly Subdomain $subdomain,
        public readonly string $adminName,
        public readonly Email $adminEmail,
        private ?string $adminPasswordHash,
        public readonly DateTimeImmutable $termsAcceptedAt,
        public readonly DateTimeImmutable $registrationExpiresAt,
    ) {
        $this->status = CompanyStatus::PENDING;
    }

    // Creation and Reconstitution

    public static function register(
        CompanyId $id,
        string $name,
        Email $email,
        string $phone,
        string $country,
        Subdomain $subdomain,
        string $adminName,
        Email $adminEmail,
        string $adminPasswordHash,
        bool $termsAccepted,
        DateTimeImmutable $registeredAt,
    ): self {
        if (! $termsAccepted) {
            throw new DomainException(
                'Terms and conditions must be accepted.'
            );
        }

        return new self(
            id: $id,
            name: $name,
            email: $email,
            phone: $phone,
            country: $country,
            subdomain: $subdomain,
            adminName: $adminName,
            adminEmail: $adminEmail,
            adminPasswordHash: $adminPasswordHash,
            termsAcceptedAt: $registeredAt,
            registrationExpiresAt: $registeredAt->modify('+24 hours'),
        );
    }

    public static function reconstitute(
        CompanyId $id,
        string $name,
        Email $email,
        string $phone,
        string $country,
        Subdomain $subdomain,
        string $adminName,
        Email $adminEmail,
        ?string $adminPasswordHash,
        DateTimeImmutable $termsAcceptedAt,
        DateTimeImmutable $registrationExpiresAt,
        CompanyStatus $status,
        ?DateTimeImmutable $emailVerifiedAt,
        ?DateTimeImmutable $activatedAt,
    ): self {
        $company = new self(
            id: $id,
            name: $name,
            email: $email,
            phone: $phone,
            country: $country,
            subdomain: $subdomain,
            adminName: $adminName,
            adminEmail: $adminEmail,
            adminPasswordHash: $adminPasswordHash,
            termsAcceptedAt: $termsAcceptedAt,
            registrationExpiresAt: $registrationExpiresAt,
        );

        $company->status = $status;

        $company->emailVerifiedAt = $emailVerifiedAt;

        $company->activatedAt = $activatedAt;

        $company->ensureValidState();

        return $company;
    }

    // Business Rules

    public function verifyEmail(
        DateTimeImmutable $verifiedAt
    ): void {
        if ($this->emailVerifiedAt !== null) {
            return;
        }

        if ($this->status !== CompanyStatus::PENDING) {
            throw new DomainException(
                'Company email cannot be verified.'
            );
        }

        if ($verifiedAt < $this->termsAcceptedAt) {
            throw new DomainException(
                'Email verification cannot occur before registration.'
            );
        }

        if ($verifiedAt >= $this->registrationExpiresAt) {
            throw new DomainException(
                'Company registration has expired.'
            );
        }

        $this->emailVerifiedAt = $verifiedAt;
    }

    public function startProvisioning(): void
    {
        if ($this->emailVerifiedAt === null) {
            throw new DomainException(
                'Company email must be verified first.'
            );
        }

        if (! in_array($this->status, [
            CompanyStatus::PENDING,
            CompanyStatus::FAILED,
        ], true)) {
            throw new DomainException(
                'Company cannot start provisioning.'
            );
        }

        $this->status = CompanyStatus::PROVISIONING;
    }

    public function activate(
        DateTimeImmutable $activatedAt
    ): void {
        if ($this->status !== CompanyStatus::PROVISIONING) {
            throw new DomainException(
                'Company cannot be activated.'
            );
        }

        if ($this->emailVerifiedAt === null) {
            throw new DomainException(
                'Company email must be verified first.'
            );
        }

        if ($activatedAt < $this->emailVerifiedAt) {
            throw new DomainException(
                'Company activation cannot occur before email verification.'
            );
        }

        $this->status = CompanyStatus::ACTIVE;

        $this->activatedAt = $activatedAt;

        $this->adminPasswordHash = null;
    }

    public function markAsFailed(): void
    {
        if ($this->status !== CompanyStatus::PROVISIONING) {
            throw new DomainException(
                'Company cannot be marked as failed.'
            );
        }

        $this->status = CompanyStatus::FAILED;
    }

    // State Checks

    public function isActive(): bool
    {
        return $this->status === CompanyStatus::ACTIVE;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt !== null;
    }

    public function canResendVerificationEmail(
        DateTimeImmutable $now
    ): bool {
        return $this->status() === CompanyStatus::PENDING
            && ! $this->isEmailVerified()
            && $this->registrationExpiresAt() > $now;
    }

    // Getters

    public function status(): CompanyStatus
    {
        return $this->status;
    }

    public function emailVerifiedAt(): ?DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function activatedAt(): ?DateTimeImmutable
    {
        return $this->activatedAt;
    }

    public function adminPasswordHash(): ?string
    {
        return $this->adminPasswordHash;
    }

    public function registrationExpiresAt(): DateTimeImmutable
    {
        return $this->registrationExpiresAt;
    }

    // Domain Invariants

    private function ensureValidState(): void
    {
        if (
            $this->registrationExpiresAt
            <= $this->termsAcceptedAt
        ) {
            throw new DomainException(
                'Invalid registration expiration date.'
            );
        }

        if ($this->emailVerifiedAt !== null) {
            if ($this->emailVerifiedAt < $this->termsAcceptedAt) {
                throw new DomainException(
                    'Email verification cannot occur before registration.'
                );
            }

            if ($this->emailVerifiedAt >= $this->registrationExpiresAt) {
                throw new DomainException(
                    'Company registration has expired.'
                );
            }
        }

        if (
            in_array($this->status, [
                CompanyStatus::PROVISIONING,
                CompanyStatus::FAILED,
                CompanyStatus::ACTIVE,
            ], true)
            && $this->emailVerifiedAt === null
        ) {
            throw new DomainException(
                'Company email must be verified first.'
            );
        }

        if ($this->status === CompanyStatus::ACTIVE) {
            if ($this->activatedAt === null) {
                throw new DomainException(
                    'Active company must have an activation date.'
                );
            }

            if ($this->adminPasswordHash !== null) {
                throw new DomainException(
                    'Active company cannot retain admin password hash.'
                );
            }

            if ($this->activatedAt < $this->emailVerifiedAt) {
                throw new DomainException(
                    'Company activation cannot occur before email verification.'
                );
            }
        } elseif ($this->activatedAt !== null) {
            throw new DomainException(
                'Non-active company cannot have an activation date.'
            );
        }
    }
}
