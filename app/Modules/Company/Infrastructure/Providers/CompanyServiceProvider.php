<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Providers;

use App\Modules\Company\Application\Contracts\CentralTransactionManagerInterface;
use App\Modules\Company\Application\Contracts\CompanyIdGeneratorInterface;
use App\Modules\Company\Application\Contracts\CompanyVerificationSenderInterface;
use App\Modules\Company\Application\Contracts\PasswordHasherInterface;
use App\Modules\Company\Application\UseCases\RegisterCompany;
use App\Modules\Company\Domain\Repositories\CompanyRepositoryInterface;
use App\Modules\Company\Infrastructure\Repositories\EloquentCompanyRepository;
use App\Modules\Company\Infrastructure\Services\LaravelCentralTransactionManager;
use App\Modules\Company\Infrastructure\Services\LaravelCompanyVerificationSender;
use App\Modules\Company\Infrastructure\Services\LaravelPasswordHasher;
use App\Modules\Company\Infrastructure\Services\UuidCompanyIdGenerator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class CompanyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            CompanyRepositoryInterface::class,
            EloquentCompanyRepository::class,
        );
        $this->app->bind(
            CompanyIdGeneratorInterface::class,
            UuidCompanyIdGenerator::class
        );
        $this->app->bind(
            PasswordHasherInterface::class,
            LaravelPasswordHasher::class,
        );
        $this->app->when(RegisterCompany::class)
            ->needs('$reservedSubdomains')
            ->giveConfig('tenancy.reserved_subdomains');

        $this->app->bind(
            CompanyVerificationSenderInterface::class,
            LaravelCompanyVerificationSender::class,
        );
        $this->app->bind(
            CentralTransactionManagerInterface::class,
            LaravelCentralTransactionManager::class,
        );
    }

    public function boot(): void
    {
        $this->loadViewsFrom(
            __DIR__.'/../Resources/views',
            'company'
        );

        $this->loadViewsFrom(
            __DIR__.'/../../Presentation/Resources/views',
            'company-presentation'
        );

        RateLimiter::for(
            'company-verification-resend',
            function (Request $request): array {
                return [
                    Limit::perMinute(3)
                        ->by('ip:'.$request->ip()),

                    Limit::perHour(5)
                        ->by(
                            'company:'.strtolower(
                                (string) $request->route('companyId')
                            )
                        ),
                ];
            }
        );
    }
}
