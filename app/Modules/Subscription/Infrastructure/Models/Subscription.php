<?php

namespace App\Modules\Subscription\Infrastructure\Models;

use App\Modules\Company\Infrastructure\Models\Tenant;
use App\Modules\Subscription\Domain\Enums\SubscriptionType;
use App\Modules\Subscription\Infrastructure\States\SubscriptionState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\ModelStates\HasStates;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class Subscription extends Model
{
    use CentralConnection, HasStates;

    protected $fillable = [
        'tenant_id',
        'type',
        'status',
        'starts_at',
        'ends_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => SubscriptionType::class,
            'status' => SubscriptionState::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
