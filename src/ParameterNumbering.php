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
     * The index already assigned to each named parameter.
     *
     * @var array<string, int>
     */
    private array $named = [];

    /** The Parameter a variable token builds. */
    public function parameter(Token $token): Parameter
    {
        $name = $token->varName();

        return new Parameter(
            prefix: $token->text[0],
            name: $name,
            index: $this->index($name),
            start: $token->start,
            end: $token->end,
        );
    }

    /** The index of the parameter spelled with $name after the prefix. */
    private function index(string $name): int
    {
        if ($name !== '' && \ctype_digit($name)) {
            $index = (int) $name;
            $this->largest = \max($this->largest, $index);

            return $index;
        }

        $seen = $this->named[$name] ?? null;

        if ($seen !== null) {
            return $seen;
        }

        $index = ++$this->largest;

        if ($name !== '') {
            $this->named[$name] = $index;
        }

        return $index;
    }
}
