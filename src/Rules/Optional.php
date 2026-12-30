<?php

declare(strict_types=1);

namespace Mewtonium\Vanguard\Rules;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class Optional extends Rule
{
    public function __construct()
    {
        //
    }

    /**
     * Determine whether the value is empty, meaning the property's other rules are skipped.
     *
     * @internal
     */
    public static function skips(mixed $value): bool
    {
        return $value === null || $value === '';
    }

    public function passes(mixed $value): bool
    {
        return true;
    }

    public function message(): string
    {
        return '';
    }
}
