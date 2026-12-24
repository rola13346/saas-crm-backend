<?php

declare(strict_types=1);

use App\Modules\Company\Domain\ValueObjects\Subdomain;

it('accepts a valid subdomain', function () {
    $subdomain = new Subdomain('acme-crm');

    expect($subdomain->value)->toBe('acme-crm');
});

it('rejects an invalid subdomain', function (string $value) {
    expect(fn () => new Subdomain($value))
        ->toThrow(InvalidArgumentException::class);
})->with([
    '',
    'ab',
    'invalid domain',
    'company@name',
    '-company',
    'company-',
    str_repeat('a', 64),
]);
