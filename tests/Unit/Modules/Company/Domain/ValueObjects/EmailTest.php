<?php

declare(strict_types=1);

use App\Modules\Company\Domain\ValueObjects\Email;

it('accepts a valid email', function () {

    $email = new Email('admin@example.com');

    expect($email->value)->toBe('admin@example.com');
});

it('rejects an invalid email', function (string $value) {

    expect(fn () => new Email($value))
        ->toThrow(InvalidArgumentException::class);

})->with([
    '',
    'invalid-email',
    'admin@',
    '@example.com',
]);
