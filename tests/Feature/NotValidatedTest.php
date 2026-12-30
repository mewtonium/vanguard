<?php

declare(strict_types=1);

use Mewtonium\Vanguard\Rules\Required;
use Mewtonium\Vanguard\Vanguard;

test('checking for errors before validating throws', function (string $method): void {
    $form = new class () {
        use Vanguard;

        #[Required]
        public string $name = '';
    };

    expect(fn (): mixed => $form->{$method}())
        ->toThrow(\LogicException::class, 'Call validate() before checking for errors.');
})->with(['errors', 'invalid']);
