<?php

use Illuminate\Support\Facades\Route;

Route::domain(config('tenancy.central_domains')[0])
    ->group(function () {

        Route::get('/health', function () {
            return response()->json([
                'application' => 'central',
            ]);
        });

        Route::group(
            [],
            base_path('app/Modules/Company/Presentation/Routes/central.php')
        );

    });
