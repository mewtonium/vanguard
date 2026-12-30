<?php

declare(strict_types=1);

use Mewtonium\Vanguard\Exceptions\RuleException;
use Mewtonium\Vanguard\Rules\Between;
use Mewtonium\Vanguard\Rules\GreaterOrEqual;
use Mewtonium\Vanguard\Rules\GreaterThan;
use Mewtonium\Vanguard\Rules\LessOrEqual;
use Mewtonium\Vanguard\Rules\LessThan;
use Mewtonium\Vanguard\Rules\Rule;

dataset('number rules', [
    'Between' => [fn (): Rule => new Between(0, 100)],
    'GreaterOrEqual' => [fn (): Rule => new GreaterOrEqual(0)],
    'GreaterThan' => [fn (): Rule => new GreaterThan(-1)],
    'LessOrEqual' => [fn (): Rule => new LessOrEqual(100)],
    'LessThan' => [fn (): Rule => new LessThan(100)],
]);

dataset('date rules', [
    'Between' => [fn (): Rule => new Between('2025-01-01', '2026-01-01')],
    'GreaterOrEqual' => [fn (): Rule => new GreaterOrEqual('2025-01-01')],
    'GreaterThan' => [fn (): Rule => new GreaterThan('2024-12-31')],
    'LessOrEqual' => [fn (): Rule => new LessOrEqual('2026-01-01')],
    'LessThan' => [fn (): Rule => new LessThan('2026-01-01')],
]);

dataset('invalid date limits', [
    'Between min' => [fn (): Rule => new Between('invalid-date', '2026-01-01')],
    'Between max' => [fn (): Rule => new Between('2025-01-01', 'invalid-date')],
    'GreaterOrEqual' => [fn (): Rule => new GreaterOrEqual('invalid-date')],
    'GreaterThan' => [fn (): Rule => new GreaterThan('invalid-date')],
    'LessOrEqual' => [fn (): Rule => new LessOrEqual('invalid-date')],
    'LessThan' => [fn (): Rule => new LessThan('invalid-date')],
]);

test('a number limit accepts numbers and numeric strings', function (Rule $rule, mixed $value): void {
    expect($rule->check('field', $value))->toBeTrue();
})->with('number rules')->with([50, 50.5, '50', '50.5', '0']);

test('a number limit rejects anything else', function (Rule $rule, mixed $value): void {
    expect($rule->check('field', $value))->toBeFalse();
})->with('number rules')->with([
    'null' => [null],
    'empty string' => [''],
    'word' => ['abc'],
    'true' => [true],
    'false' => [false],
    'array' => [[]],
    'date string' => ['2025-06-01'],
    'date object' => [new DateTimeImmutable('2025-06-01')],
]);

test('a date limit accepts date strings and objects', function (Rule $rule, mixed $value): void {
    expect($rule->check('field', $value))->toBeTrue();
})->with('date rules')->with([
    'date' => ['2025-06-01'],
    'date and time' => ['2025-06-01 09:30'],
    'immutable' => [new DateTimeImmutable('2025-06-01')],
    'mutable' => [new DateTime('2025-06-01')],
]);

test('a date limit rejects anything else', function (Rule $rule, mixed $value): void {
    expect($rule->check('field', $value))->toBeFalse();
})->with('date rules')->with([
    'null' => [null],
    'empty string' => [''],
    'word' => ['abc'],
    'impossible date' => ['2025-02-31'],
    'integer' => [50],
    'numeric string' => ['50'],
    'true' => [true],
    'array' => [[]],
]);

test('numeric strings are compared as numbers', function (): void {
    expect((new LessThan(10))->check('field', '9'))->toBeTrue();
    expect((new LessThan(10))->check('field', '10'))->toBeFalse();
    expect((new GreaterThan(10))->check('field', '9'))->toBeFalse();
    expect((new Between(1, 10))->check('field', '11'))->toBeFalse();
});

test('an invalid date limit throws whatever the value', function (Rule $rule, mixed $value): void {
    expect(fn (): bool => $rule->check('field', $value))
        ->toThrow(\DateException::class, "An invalid datetime string was provided: 'invalid-date'");
})->with('invalid date limits')->with([[null], ['abc'], [5], ['2025-06-01']]);

test('a numeric string limit throws', function (): void {
    expect(fn (): bool => (new LessThan('10'))->check('field', 5))->toThrow(\DateException::class);
});

test('Between throws if its limits are a number and a date', function (): void {
    expect(fn (): bool => (new Between(1, '2025-01-01'))->check('field', 5))
        ->toThrow(RuleException::class, 'The [Between] rule must have two numbers or two dates.');
});

test('Between throws for invalid limits whatever the value', function (Rule $rule, mixed $value): void {
    expect(fn (): bool => $rule->check('field', $value))->toThrow(RuleException::class);
})->with([
    'numbers in the wrong order' => [fn (): Rule => new Between(100, 1)],
    'dates in the wrong order' => [fn (): Rule => new Between('2026-01-01', '2025-01-01')],
    'a number and a date' => [fn (): Rule => new Between(1, '2025-01-01')],
])->with([[null], ['abc'], [50], ['2025-06-01']]);
