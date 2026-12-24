<?php

namespace App\Modules\Company\Infrastructure\Models;

use App\Modules\Company\Infrastructure\States\CompanyState;
use App\Modules\Subscription\Infrastructure\Models\Subscription;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\ModelStates\HasStates;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains, HasStates;

    protected $table = 'tenants';

    protected $hidden = [
        'admin_password_hash',
        'data',
    ];

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'email',
            'phone',
            'country',
            'status',
            'admin_name',
            'admin_email',
            'admin_password_hash',
            'email_verified_at',
            'registration_expires_at',
            'terms_accepted_at',
            'activated_at',
        ];
    }

    protected function casts(): array
    {
        return [
            'status' => CompanyState::class,
            'email_verified_at' => 'datetime',
            'registration_expires_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'tenant_id');
    }
}
