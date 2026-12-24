<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Contracts;

use Closure;

interface CentralTransactionManagerInterface
{
    public function run(Closure $operation): mixed;
}
