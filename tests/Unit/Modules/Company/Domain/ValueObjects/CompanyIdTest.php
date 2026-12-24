<?php

declare(strict_types=1);

use App\Modules\Company\Domain\ValueObjects\CompanyId;

it('accepts a valid company uuid', function () {
    $id = '550e8400-e29b-41d4-a716-446655440000';

    $companyId = new CompanyId($id);

    expect($companyId->value)->toBe($id);
});

it('rejects an invalid company uuid', function (string $value) {
    expect(fn () => new CompanyId($value))
        ->toThrow(InvalidArgumentException::class);
})->with([
    '',
    '123',
    'invalid-uuid',
]);
