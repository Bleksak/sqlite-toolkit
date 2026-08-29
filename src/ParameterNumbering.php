<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Parameter;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Assigns 1-based positional indices to bound parameters, the way
 * SQLite assigns them: an explicit "?NNN" takes NNN, any other
 * spelling takes one more than the largest index assigned so far,
 * and a repeated name reuses the index of its first appearance.
 *
 * Two details of "the same name" are easy to get wrong, and both are
 * checked against the engine in EngineCrossCheckTest:
 *
 * * The prefix belongs to the name. ":a", "@a" and "$a" are three
 *   parameters, not one written three ways, and SQLite gives them
 *   three indices.
 * * Only "?" carries a number. ":5" is a name that happens to be
 *   spelled with a digit, and it is numbered in turn like any other
 *   name rather than claiming index 5.
 *
 * One instance numbers the parameters of one statement, in the
 * order the statement's tokens are visited.
 *
 * @internal
 */
final class ParameterNumbering
{
    /** The largest index assigned so far. */
    private int $largest = 0;

    /**
     * The index already assigned to each named parameter, keyed by the
     * whole spelling including the prefix.
     *
     * @var array<string, int>
     */
    private array $named = [];

    /** The Parameter a variable token builds. */
    public function parameter(Token $token): Parameter
    {
        return new Parameter(
            prefix: $token->text[0],
            name: $token->varName(),
            index: $this->index($token),
            start: $token->start,
            end: $token->end,
        );
    }

    /** The index SQLite would give the parameter $token spells. */
    private function index(Token $token): int
    {
        $name = $token->varName();

        // "?NNN" names its own index. Nothing else does: a "?" token
        // carries digits or nothing at all, "?abc" being a "?" with an
        // alias after it, so this is the only numeric spelling there is.
        if ($token->text[0] === '?' && $name !== '') {
            $index = (int) $name;

            if ($index < 1) {
                throw new ParseError(
                    \sprintf(
                        'variable number must be ?1 or above: %s',
                        $token->text,
                    ),
                    $token->start,
                    $token->text,
                );
            }

            $this->largest = \max($this->largest, $index);

            return $index;
        }

        // Keyed by the whole spelling, prefix included, because that is
        // what SQLite compares. A bare "?" has no name to remember and
        // takes a fresh index every time.
        $seen = $this->named[$token->text] ?? null;

        if ($seen !== null) {
            return $seen;
        }

        $index = ++$this->largest;

        if ($name !== '') {
            $this->named[$token->text] = $index;
        }

        return $index;
    }
}
