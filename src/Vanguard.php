<?php

declare(strict_types=1);

namespace Mewtonium\Vanguard;

use Mewtonium\Vanguard\Exceptions\RuleException;
use Mewtonium\Vanguard\Rules\Optional;
use Mewtonium\Vanguard\Rules\Required;
use Mewtonium\Vanguard\Rules\Rule;

trait Vanguard
{
    /**
     * The validation error bag.
     */
    protected ErrorBag $errors;

    /**
     * Validate properties marked with `Rule` attributes.
     */
    public function validate(): void
    {
        $this->errors = new ErrorBag();

        $reflection = new \ReflectionClass($this);

        foreach ($reflection->getProperties() as $property) {
            $attributes = $property->getAttributes(
                Rule::class,
                \ReflectionAttribute::IS_INSTANCEOF,
            );

            if ($attributes === []) {
                continue;
            }

            // Treat an uninitialised typed property as a missing value so that
            // rules such as `Required` still fire instead of being skipped.
            $value = $property->isInitialized($this)
                ? $property->getValue($this)
                : null;

            $names = array_map(fn (\ReflectionAttribute $attribute): string => $attribute->getName(), $attributes);

            foreach ($names as $name) {
                $this->guardAgainstReservedRuleName($name);
            }

            if (in_array(Optional::class, $names)) {
                if (in_array(Required::class, $names)) {
                    throw new RuleException("The [{$property->getName()}] property can't be both [Optional] and [Required].");
                }

                if (Optional::skips($value)) {
                    continue;
                }
            }

            foreach ($attributes as $attribute) {
                /** @var Rule */
                $rule = $attribute->newInstance();

                if (! $rule->check($property->getName(), $value)) {
                    $this->errors->add(
                        field: $property->getName(),
                        rule: class_basename($rule),
                        message: $rule->error(),
                    );
                }
            }
        }
    }

    /**
     * Indicates if validation failed or not.
     *
     * @throws \LogicException if `validate()` hasn't been called first
     */
    public function invalid(): bool
    {
        return $this->errors()->count() > 0;
    }

    /**
     * Fetches the validation error bag.
     *
     * @throws \LogicException if `validate()` hasn't been called first
     */
    public function errors(): ErrorBag
    {
        return $this->errors ?? throw new \LogicException('Call validate() before checking for errors.');
    }

    /**
     * Rejects a custom rule whose name shadows a built-in Vanguard rule.
     *
     * @throws \Mewtonium\Vanguard\Exceptions\RuleException
     */
    private function guardAgainstReservedRuleName(string $rule): void
    {
        $class = class_basename($rule);
        $builtIn = 'Mewtonium\\Vanguard\\Rules\\' . $class;

        if ($rule !== $builtIn && class_exists($builtIn)) {
            throw new RuleException(
                "The [{$class}] rule already exists as a built-in Vanguard rule.",
            );
        }
    }
}
