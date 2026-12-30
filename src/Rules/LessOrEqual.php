<?php

declare(strict_types=1);

namespace Mewtonium\Vanguard\Rules;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class LessOrEqual extends ComparisonRule
{
    public function __construct(
        protected int|float|string|\DateTimeInterface $max,
        public ?string $message = null,
    ) {
        //
    }

    public function passes(mixed $value): bool
    {
        return $value <= $this->max;
    }

    public function message(): string
    {
        return 'The :field field must be less than or equal to :max.';
    }
}
