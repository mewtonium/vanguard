<?php

declare(strict_types=1);

use Mewtonium\Vanguard\Exceptions\RuleException;
use Mewtonium\Vanguard\Rules\Url;
use Mewtonium\Vanguard\Vanguard;

function urlForm(string $value): object
{
    return new class ($value) {
        use Vanguard;

        public function __construct(
            #[Url(message: 'Enter a valid website.')]
            protected string $website,
        ) {
            //
        }
    };
}

test('the rule passes validation', function (): void {
    $form = urlForm('https://example.com');
    $form->validate();

    expect($form->invalid())->toBeFalse();
});

test('the rule fails validation', function (): void {
    $form = urlForm('not-a-url');
    $form->validate();

    expect($form->errors()->first('website'))->toBe('Enter a valid website.');
    expect(array_key_exists('Url', $form->errors()->get('website')))->toBeTrue();
});

test('only http and https are allowed by default', function (string $url, bool $passes): void {
    expect((new Url())->check('field', $url))->toBe($passes);
})->with([
    ['http://example.com', true],
    ['HTTPS://example.com', true],
    ['ftp://example.com', false],
    ['javascript://x/%0aalert(1)', false],
    ['mailto:joe@example.com', false],
]);

test('the allowed schemes can be changed', function (): void {
    $rule = new Url(schemes: ['FTP', 'sftp']);

    expect($rule->check('field', 'ftp://example.com'))->toBeTrue();
    expect($rule->check('field', 'sftp://example.com'))->toBeTrue();
    expect($rule->check('field', 'https://example.com'))->toBeFalse();
});

test('an exception is thrown if no schemes are provided', function (): void {
    expect(fn (): bool => (new Url(schemes: []))->check('field', 'https://example.com'))
        ->toThrow(RuleException::class, 'The [Url] rule must have at least one scheme.');
});
