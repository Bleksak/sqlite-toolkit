<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class FromTermTail
{
    private function __construct() {}

    public static function next(
        AbstractFromTerm $state,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ?StateInterface {
        return match ($kind) {
            Token::KIND_INDEXED => new FromIndexed(
                $state->host,
                $state->terms,
                $state->pending,
                $state->numbering,
            ),
            Token::KIND_NOT => new FromNotIndexed(
                $state->host,
                $state->terms,
                $state->pending,
                $state->numbering,
            ),
            Token::KIND_ON => self::on($state, $kind, $text, $start, $end),
            Token::KIND_USING => self::using(
                $state,
                $kind,
                $text,
                $start,
                $end,
            ),
            default => null,
        };
    }

    private static function on(
        AbstractFromTerm $state,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $join = self::joined($state, $kind, $text, $start, $end);

        return ExpressionState::operand(
            new ExpressionStack(
                new FromOnHost(
                    $state->host,
                    $state->terms,
                    $state->pending,
                    $join,
                    $state->numbering,
                ),
                $state->numbering,
            ),
            $end,
        );
    }

    private static function using(
        AbstractFromTerm $state,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return new FromUsing(
            $state->host,
            $state->terms,
            $state->pending,
            self::joined($state, $kind, $text, $start, $end),
            $state->numbering,
        );
    }

    private static function joined(
        AbstractFromTerm $state,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): JoinContext {
        $join = $state->pending->join;

        if ($join === null) {
            throw new ParseError(
                \sprintf('a JOIN clause is required before %s', $text),
                $start,
                $text,
            );
        }

        if (!$join->natural) {
            return $join;
        }

        throw new ParseError(
            'a NATURAL join may not have an ON or USING clause',
            $start,
            $text,
        );
    }
}
