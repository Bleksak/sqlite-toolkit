<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * The parser's own invariants.
 *
 * A state can only be reached along the paths that build it, and
 * those paths fill in the parts it needs — but the type system
 * cannot see that, because the parts are filled in one token at a
 * time. This states the invariant in a way that is checked, and
 * fails loudly rather than silently if the machine is ever wired
 * wrong.
 *
 * @internal
 */
final class Invariant
{
    private function __construct() {}

    /**
     * The value, which the state that asks for it always has.
     *
     * @template T of object
     *
     * @param T|null $value
     *
     * @return T
     */
    public static function present(?object $value, string $what): object
    {
        if ($value === null) {
            throw new \LogicException(\sprintf(
                'unreachable: %s was never read',
                $what,
            ));
        }

        return $value;
    }

    /**
     * The value, narrowed to the class the caller always builds.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    public static function instanceOf(
        object $value,
        string $class,
        string $what,
    ): object {
        if (!$value instanceof $class) {
            throw new \LogicException(\sprintf(
                'unreachable: %s is not a %s',
                $what,
                $class,
            ));
        }

        return $value;
    }
}
