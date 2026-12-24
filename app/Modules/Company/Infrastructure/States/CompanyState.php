<?php

namespace App\Modules\Company\Infrastructure\States;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class CompanyState extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Pending::class)
            ->allowTransition(Pending::class, Provisioning::class)
            ->allowTransition(Provisioning::class, Active::class)
            ->allowTransition(Provisioning::class, Failed::class)
            ->allowTransition(Failed::class, Provisioning::class);
    }
}
