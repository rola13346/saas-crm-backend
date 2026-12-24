<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Services;

use App\Modules\Company\Application\Contracts\CentralTransactionManagerInterface;
use App\Modules\Company\Infrastructure\Models\Tenant;
use Closure;

final class LaravelCentralTransactionManager implements CentralTransactionManagerInterface
{
    public function run(Closure $operation): mixed
    {
        return (new Tenant)
            ->getConnection()
            ->transaction(fn () => $operation());
    }
}
