<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Parameter;

final class ParameterNumbering
{
    private int $largest = 0;

    /** @var array<string, int> */
    private array $named = [];

    public function parameter(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): Parameter {
        return new Parameter(
            prefix: $text[0],
            name: \substr($text, 1),
            index: $this->index($kind, $text, $start, $end),
            start: $start,
            end: $end,
        );
    }

    private function index(int $kind, string $text, int $start, int $end): int
    {
        $name = \substr($text, 1);

        if ($text[0] === '?' && $name !== '') {
            $index = (int) $name;

            if ($index < 1) {
                throw new ParseError(
                    \sprintf('variable number must be ?1 or above: %s', $text),
                    $start,
                    $text,
                );
            }

            $this->largest = \max($this->largest, $index);

            return $index;
        }

        $seen = $this->named[$text] ?? null;

        if ($seen !== null) {
            return $seen;
        }

        $index = ++$this->largest;

        if ($name !== '') {
            $this->named[$text] = $index;
        }

        return $index;
    }
}
