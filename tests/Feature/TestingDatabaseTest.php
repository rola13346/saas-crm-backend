<?php

use App\Modules\Company\Infrastructure\Models\Tenant;
use Illuminate\Support\Facades\DB;

it('uses the testing environment', function () {
    expect(app()->environment())->toBe('testing');
});

it('connects to the testing database', function () {
    $result = DB::selectOne(
        'SELECT current_database() AS database_name'
    );

    expect($result->database_name)->toBe('saas_testing');
});

it('uses the testing database for the tenant model', function () {
    $result = (new Tenant)
        ->getConnection()
        ->selectOne(
            'SELECT current_database() AS database_name'
        );

    expect($result->database_name)->toBe('saas_testing');
});
