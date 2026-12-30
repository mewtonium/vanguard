<?php

declare(strict_types=1);

namespace Mewtonium\Vanguard\Rules;

use Mewtonium\Vanguard\Exceptions\RuleException;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class Between extends ComparisonRule
{
    public function __construct(
        protected int|float|string|\DateTimeInterface $min,
        protected int|float|string|\DateTimeInterface $max,
        public ?string $message = null,
    ) {
        //
    }

    public function passes(mixed $value): bool
    {
        return $value >= $this->min && $value <= $this->max;
    }

    public function message(): string
    {
        return 'The :field field must be between :min and :max.';
    }

    #[\Override]
    protected function validateArguments(): void
    {
        if ($this->min instanceof \DateTimeInterface !== $this->max instanceof \DateTimeInterface) {
            throw new RuleException('The [' . class_basename($this) . '] rule must have two numbers or two dates.');
        }

        if ($this->min > $this->max) {
            if ($this->min instanceof \DateTimeInterface) {
                throw new RuleException('Date range set on the [' . class_basename($this) . '] rule is invalid.');
            }

            throw new RuleException('Number range set on the [' . class_basename($this) . '] rule is invalid.');
        }
    }
}
