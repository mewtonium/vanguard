<?php

declare(strict_types=1);

use Mewtonium\Vanguard\Exceptions\RuleException;
use Mewtonium\Vanguard\Rules\Email;
use Mewtonium\Vanguard\Rules\LessThan;
use Mewtonium\Vanguard\Rules\MinLength;
use Mewtonium\Vanguard\Rules\Optional;
use Mewtonium\Vanguard\Rules\Required;
use Mewtonium\Vanguard\Vanguard;

function optionalForm(mixed $value): object
{
    return new class ($value) {
        use Vanguard;

        public function __construct(
            #[Optional, Email]
            protected mixed $before,
            #[Email, Optional]
            protected mixed $after = null,
        ) {
            $this->after = $before;
        }
    };
}

test('other rules are skipped when the value is empty', function (?string $value): void {
    $form = optionalForm($value);
    $form->validate();

    expect($form->invalid())->toBeFalse();
})->with([[null], ['']]);

test('other rules run when the value is not empty', function (mixed $value): void {
    $form = optionalForm($value);
    $form->validate();

    $error = ['Email' => 'The before field must be a valid email.'];

    expect($form->errors()->get('before'))->toBe($error);
    expect($form->errors()->has('after'))->toBeTrue();
})->with([['invalid'], ['   '], [0], ['0'], [false], [[[]]]]);

test('a valid value passes', function (): void {
    $form = optionalForm('joe@example.com');
    $form->validate();

    expect($form->invalid())->toBeFalse();
});

test('an uninitialised property is skipped', function (): void {
    $form = new class () {
        use Vanguard;

        #[Optional, MinLength(2)]
        public string $name;
    };

    $form->validate();

    expect($form->invalid())->toBeFalse();
});

test('only the optional property is skipped', function (): void {
    $form = new class () {
        use Vanguard;

        #[Optional, LessThan(5)]
        public ?int $optional = null;

        #[LessThan(5)]
        public ?int $other = null;
    };

    $form->validate();

    expect(array_keys($form->errors()->all()))->toBe(['other']);
});

test('an exception is thrown if a property is both optional and required', function (): void {
    $form = new class () {
        use Vanguard;

        #[Optional, Required]
        public string $name = 'Joe';
    };

    expect(fn () => $form->validate())
        ->toThrow(RuleException::class, "The [name] property can't be both [Optional] and [Required].");
});
