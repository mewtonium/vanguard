<?php

declare(strict_types=1);

namespace Mewtonium\Vanguard\Rules;

use Mewtonium\Vanguard\Exceptions\RuleException;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class In extends Rule
{
    public function __construct(
        protected array $values = [],
        public ?string $message = null,
        protected bool $strict = false,
    ) {
        //
    }

    public function passes(mixed $value): bool
    {
        if ($this->strict) {
            return in_array($value, $this->values, strict: true);
        }

        return array_any($this->values, fn (mixed $allowed): bool => $this->looselyMatches($value, $allowed));
    }

    public function message(): string
    {
        return 'The :field field does not have a valid selection.';
    }

    #[\Override]
    protected function validateArguments(): void
    {
        if (count($this->values) === 0) {
            throw new RuleException('The [' . class_basename($this) . '] rule must have at least one value to check against.');
        }
    }

    /**
     * Whether two values match loosely - e.g. `1` and `'1'`. Booleans and `null` must be
     * identical, as PHP would otherwise match `true` with any non-empty value.
     */
    private function looselyMatches(mixed $value, mixed $allowed): bool
    {
        if (is_bool($value) || is_bool($allowed) || $value === null || $allowed === null) {
            return $value === $allowed;
        }

        return $value == $allowed;
    }
}
