<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Models;

use App\Modules\Company\Infrastructure\States\CompanyState;
use App\Modules\Subscription\Infrastructure\Models\Subscription;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\ModelStates\HasStates;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * @property CompanyState $status
 * @property DateTimeInterface|null $email_verified_at
 * @property DateTimeInterface|null $registration_expires_at
 * @property DateTimeInterface|null $terms_accepted_at
 * @property DateTimeInterface|null $activated_at
 * @property-read Collection<int, Domain> $domains
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasStates;
    use HasDomains {
        domains as private stanclDomains;
    }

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

    /**
     * @return HasMany<Domain, $this>
     */
    public function domains(): HasMany
    {
        /** @var HasMany<Domain, $this> $relation */
        $relation = $this->stanclDomains();

        return $relation;
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'tenant_id');
    }
}
