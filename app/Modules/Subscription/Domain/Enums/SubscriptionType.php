<?php

namespace App\Modules\Subscription\Domain\Enums;

enum SubscriptionType: string
{
    case TRIAL = 'trial';
    case PAID = 'paid';
}
