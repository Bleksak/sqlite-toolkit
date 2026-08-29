<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Parameter;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class ParameterNumbering
{
    private int $largest = 0;

    /** @var array<string, int> */
    private array $named = [];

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

    private function index(Token $token): int
    {
        $name = $token->varName();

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
