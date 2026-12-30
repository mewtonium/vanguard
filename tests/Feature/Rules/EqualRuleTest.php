<?php

declare(strict_types=1);

use Mewtonium\Vanguard\Rules\Equal;
use Mewtonium\Vanguard\Tests\Fixtures\Forms\EqualRuleForm;
use Mewtonium\Vanguard\Vanguard;

test('the rule passes validation', function (): void {
    $form = new EqualRuleForm(
        num1: 10,
        num2: 3.495,
        str1: 'test',
        str2: 'testing',
        date: '2025-01-01',
    );

    $form->validate();

    expect($form->invalid())->toBeFalse();
});

test('the rule fails validation', function (): void {
    $form = new EqualRuleForm(
        num1: 100,
        num2: 3.495,
        str1: 'invalid-value',
        str2: 'testing',
        date: '2026-01-01',
    );

    $form->validate();

    expect($form->errors()->first('num1'))->toBe('The num1 field must be equal to 10.');
    expect(array_key_exists('Equal', $form->errors()->get('num1')))->toBeTrue();

    expect($form->errors()->first('str1'))->toBe("The str1 field must be equal to 'test'.");
    expect(array_key_exists('Equal', $form->errors()->get('str1')))->toBeTrue();

    expect($form->errors()->first('date'))->toBe("The date field must be equal to 2025-01-01 00:00:00.");
    expect(array_key_exists('Equal', $form->errors()->get('date')))->toBeTrue();
});

test('a custom validation message can be set', function (): void {
    $form = new EqualRuleForm(
        num1: 10,
        num2: 3.495,
        str1: 'test',
        str2: 'invalid-value',
        date: '2025-01-01',
    );

    $form->validate();

    expect($form->errors()->first('str2'))->toBe('The value must equal "testing"');
});

test('a date never equals a number', function (): void {
    $form = new class (date: '2025-01-01') {
        use Vanguard;

        public function __construct(
            #[Equal(1)]
            protected string $date,
        ) {
            //
        }
    };

    $form->validate();

    expect($form->errors()->first('date'))->toBe('The date field must be equal to 1.');
});

test('values must be identical by default', function (mixed $value, mixed $to, bool $passes): void {
    expect((new Equal($to))->check('field', $value))->toBe($passes);
})->with([
    'same integer' => [10, 10, true],
    'numeric string and integer' => ['10', 10, false],
    'integer and numeric string' => [10, '10', false],
    'float and integer' => [10.0, 10, false],
]);

test('values are compared loosely when strict is false', function (mixed $value, mixed $to, bool $passes): void {
    expect((new Equal($to, strict: false))->check('field', $value))->toBe($passes);
})->with([
    'same integer' => [10, 10, true],
    'numeric string and integer' => ['10', 10, true],
    'integer and numeric string' => [10, '10', true],
    'float and integer' => [10.0, 10, true],
    'different numeric string' => ['11', 10, false],
    'word and integer' => ['abc', 0, false],
    'same word' => ['active', 'active', true],
    'different case' => ['Active', 'active', false],
    'true and integer' => [true, 30, false],
    'true and word' => [true, 'active', false],
    'true and date' => [true, '2025-01-01', false],
    'false and 0' => [false, 0, false],
    'null and 0' => [null, 0, false],
    'null and empty string' => [null, '', false],
    'date and integer' => ['2025-01-01', 1, false],
    'integer and date' => [1, '2025-01-01', false],
]);

test('dates are compared as dates whether strict or not', function (bool $strict): void {
    $rule = new Equal('2025-01-01', strict: $strict);

    expect($rule->check('field', '2025-01-01 00:00'))->toBeTrue();
    expect($rule->check('field', new DateTime('2025-01-01')))->toBeTrue();
    expect($rule->check('field', '2025-01-02'))->toBeFalse();
    expect($rule->check('field', 'abc'))->toBeFalse();
})->with([true, false]);
