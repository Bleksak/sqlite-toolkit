<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The parts a from-term may still take once its source and alias are
 * read: the index hint, then the join's ON or USING.
 *
 * @internal
 */
final class FromTermTail
{
    private function __construct() {}

    /**
     * The state after $token when it starts one of those parts, or
     * null when it does not.
     */
    public static function next(
        AbstractFromTerm $state,
        Token $token,
    ): ?StateInterface {
        return match ($token->kind) {
            TokenKind::Indexed => new FromIndexed(
                $state->host,
                $state->terms,
                $state->pending,
                $state->numbering,
            ),
            TokenKind::Not => new FromNotIndexed(
                $state->host,
                $state->terms,
                $state->pending,
                $state->numbering,
            ),
            TokenKind::On => self::on($state, $token),
            TokenKind::Using => self::using($state, $token),
            default => null,
        };
    }

    private static function on(
        AbstractFromTerm $state,
        Token $token,
    ): StateInterface {
        self::rejectNatural($state, $token);

        return new ExpressionOperand(
            new ExpressionStack($state->numbering),
            new FromOnHost(
                $state->host,
                $state->terms,
                $state->pending,
                $state->numbering,
            ),
            $token->end,
        );
    }

    private static function using(
        AbstractFromTerm $state,
        Token $token,
    ): StateInterface {
        self::rejectNatural($state, $token);

        return new FromUsing(
            $state->host,
            $state->terms,
            $state->pending,
            $state->numbering,
        );
    }

    /** A NATURAL join carries its own condition and takes no other. */
    private static function rejectNatural(
        AbstractFromTerm $state,
        Token $token,
    ): void {
        if ($state->pending->join?->natural !== true) {
            return;
        }

        throw new ParseError(
            'a NATURAL join may not have an ON or USING clause',
            $token->start,
            $token->text,
        );
    }
}
