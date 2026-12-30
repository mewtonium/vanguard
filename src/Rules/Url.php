<?php

declare(strict_types=1);

namespace Mewtonium\Vanguard\Rules;

use Mewtonium\Vanguard\Exceptions\RuleException;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class Url extends Rule
{
    /**
     * @param list<string> $schemes
     */
    public function __construct(
        public ?string $message = null,
        protected array $schemes = ['http', 'https'],
    ) {
        //
    }

    public function passes(mixed $value): bool
    {
        if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = mb_strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, array_map(mb_strtolower(...), $this->schemes));
    }

    public function message(): string
    {
        return 'The :field field must be a valid URL.';
    }

    #[\Override]
    protected function validateArguments(): void
    {
        if (count($this->schemes) === 0) {
            throw new RuleException('The [' . class_basename($this) . '] rule must have at least one scheme.');
        }
    }
}
