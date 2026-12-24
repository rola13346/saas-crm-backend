<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\DTOs;

use SensitiveParameter;

final readonly class RegisterCompanyData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $phone,
        public string $country,
        public string $subdomain,
        public string $adminName,
        public string $adminEmail,
        #[SensitiveParameter]
        private string $adminPasswordHash,
        public bool $termsAccepted,
    ) {}

    public function adminPasswordHash(): string
    {
        return $this->adminPasswordHash;
    }
}
