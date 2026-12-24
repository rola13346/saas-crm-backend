<?php

namespace App\Modules\Subscription\Infrastructure\States;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class SubscriptionState extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->allowTransition(Trial::class, Expired::class)
            ->allowTransition(Trial::class, Cancelled::class)
            ->allowTransition(Active::class, Expired::class)
            ->allowTransition(Active::class, Cancelled::class);
    }
}
