<?php

declare(strict_types=1);

namespace Mewtonium\Vanguard\Rules;

use Mewtonium\Vanguard\Concerns\PreparesDate;

/**
 * @internal
 */
abstract class ComparisonRule extends Rule
{
    use PreparesDate;

    /**
     * Prepare the limits and value, failing if they aren't all dates or all numbers.
     *
     * @internal
     */
    #[\Override]
    public function check(string $field, mixed $value): bool
    {
        $this->field = $field;
        $this->value = $value;

        $this->prepareArguments();
        $this->validateArguments();

        // Rules have a `min`, a `max` or both, which are always the same type.
        $limit = $this->min ?? $this->max;

        if (! $limit instanceof \DateTimeInterface) {
            return is_numeric($value) && $this->passes($value);
        }

        if (is_string($value)) {
            $this->value = to_date($value) ?? $value;
        }

        return $this->value instanceof \DateTimeInterface && $this->passes($this->value);
    }
}
