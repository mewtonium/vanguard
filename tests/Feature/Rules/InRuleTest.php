<?php

declare(strict_types=1);

use Mewtonium\Vanguard\Exceptions\RuleException;
use Mewtonium\Vanguard\Rules\In;
use Mewtonium\Vanguard\Tests\Fixtures\Forms\InRuleForm;
use Mewtonium\Vanguard\Vanguard;

test('the rule passes validation', function (): void {
    $form = new InRuleForm(
        val1: 'GB',
        val2: 100,
        val3: 'FR',
    );

    $form->validate();

    expect($form->invalid())->toBeFalse();
});

test('the rule fails validation', function (): void {
    $form = new InRuleForm(
        val1: 'GB',
        val2: 500,
        val3: 'FR',
    );

    $form->validate();

    expect($form->errors()->first('val2'))->toBe('The val2 field does not have a valid selection.');
    expect(array_key_exists('In', $form->errors()->get('val2')))->toBeTrue();
});

test('a custom validation message can be set', function (): void {
    $form = new InRuleForm(
        val1: 'GB',
        val2: 500,
        val3: 'XX',
    );

    $form->validate();

    expect($form->errors()->first('val3'))->toBe('Please pick a value');
});

test('an exception is thrown if no values are provided to validate against', function (): void {
    $form = new class (val1: 'GB') {
        use Vanguard;

        public function __construct(
            #[In([])]
            protected string $val1,
        ) {
            //
        }
    };

    expect(fn () => $form->validate())
        ->toThrow(
            RuleException::class,
            'The [In] rule must have at least one value to check against.',
        );
});

test('values are compared loosely by default', function (mixed $value, array $values, bool $passes): void {
    expect((new In($values))->check('field', $value))->toBe($passes);
})->with([
    'numeric string matches integer' => ['1', [1], true],
    'integer matches numeric string' => [1, ['1'], true],
    'true matches true' => [true, [true], true],
    'false matches false' => [false, [true, false], true],
    'null matches null' => [null, [null], true],
    'true does not match a string' => [true, ['GB', 'FR'], false],
    'true does not match 1' => [true, [1], false],
    'false does not match 0' => [false, [0, ''], false],
    'string does not match true' => ['GB', [true], false],
    'null does not match 0 or an empty string' => [null, [0, '', false], false],
    'empty string does not match null' => ['', [null], false],
]);

test('values must be identical when strict is true', function (): void {
    expect((new In([1, 2], strict: true))->check('field', 1))->toBeTrue();
    expect((new In([1, 2], strict: true))->check('field', '1'))->toBeFalse();
});
