<?php

declare(strict_types=1);

use App\Modules\Company\Presentation\Http\Controllers\RegisterCompanyController;
use App\Modules\Company\Presentation\Http\Controllers\ResendCompanyVerificationEmailController;
use App\Modules\Company\Presentation\Http\Controllers\VerifyCompanyEmailController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('companies')
    ->name('companies.')
    ->group(function (): void {

        Route::post('/register', RegisterCompanyController::class)
            ->middleware('throttle:5,1')
            ->name('register');

        Route::get('/{companyId}/verify-email', function (Request $request) {
            return response()->view(
                'company-presentation::verification.confirm',
                [
                    'verificationUrl' => $request->fullUrl(),
                ]
            )
                ->header('Cache-Control', 'no-store')
                ->header('Referrer-Policy', 'no-referrer');
        })
            ->middleware(['signed', 'throttle:10,1'])
            ->name('verify-email');

        Route::post(
            '/{companyId}/verify-email',
            VerifyCompanyEmailController::class
        )
            ->middleware(['signed', 'throttle:10,1'])
            ->name('verify-email.confirm');

        Route::post(
            '/{companyId}/resend-verification',
            ResendCompanyVerificationEmailController::class
        )
            ->whereUuid('companyId')
            ->middleware('throttle:company-verification-resend')
            ->name('verification.resend');
    });
