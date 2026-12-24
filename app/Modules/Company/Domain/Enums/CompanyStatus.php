<?php

declare(strict_types=1);

namespace App\Modules\Company\Domain\Enums;

enum CompanyStatus: string
{
    case PENDING = 'pending';
    case PROVISIONING = 'provisioning';
    case ACTIVE = 'active';
    case FAILED = 'failed';
}
