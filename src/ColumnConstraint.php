<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\NullConstraint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The constraints a column definition may carry, in any order and any
 * number.
 *
 * @internal
 */
final class ColumnConstraint
{
    private function __construct() {}

    /**
     * Whether a word that is otherwise a legal name starts a column
     * constraint. A declared type is a run of words, so it has to stop
     * before these: without that, "a INT GENERATED ALWAYS AS (…)"
     * reads its type as "INT GENERATED ALWAYS". The other constraint
     * keywords are never names, so they end the type on their own.
     */
    public static function startsWithName(TokenKind $kind): bool
    {
        return match ($kind) {
            TokenKind::Generated,
            TokenKind::Deferrable,
            TokenKind::Initially,
                => true,
            default => false,
        };
    }

    /**
     * The state $token starts, or null when it starts no constraint
     * and therefore ends the column.
     */
    public static function next(
        ColumnConstraints $state,
        Token $token,
    ): ?StateInterface {
        $host = $state->host;
        $column = $state->column;
        $start = $token->start;

        return match ($token->kind) {
            TokenKind::Constraint => new ColumnConstraintName(
                $host,
                $column,
                $token->end,
            ),
            TokenKind::Null => self::null($state, $token),
            TokenKind::Not => new ColumnNotNull(
                $host,
                $column,
                $token->end,
                $start,
            ),
            TokenKind::Primary => new ColumnPrimary(
                $host,
                $column,
                $token->end,
                $start,
            ),
            TokenKind::Unique => new ColumnUnique(
                $host,
                $column,
                $token->end,
                $start,
            ),
            TokenKind::Check => new ColumnCheck(
                $host,
                $column,
                $token->end,
                $start,
            ),
            TokenKind::Collate => new ColumnCollate(
                $host,
                $column,
                $token->end,
                $start,
            ),
            TokenKind::Default => new ColumnDefault(
                $host,
                $column,
                $token->end,
                $start,
            ),
            TokenKind::References => new ColumnReferences(
                $host,
                $column,
                $token->end,
                $start,
            ),
            TokenKind::Generated => new ColumnGenerated(
                $host,
                $column,
                $token->end,
                $start,
            ),
            TokenKind::As => new ColumnGeneratedAs(
                $host,
                $column,
                $token->end,
                $start,
            ),
            TokenKind::Deferrable => new ColumnDeferrable(
                $host,
                $column,
                $token->end,
                true,
            ),
            TokenKind::Initially => new ColumnInitially(
                $host,
                $column,
                $token->end,
                false,
            ),
            default => null,
        };
    }

    /** A bare NULL is a constraint of its own, and means nothing. */
    private static function null(
        ColumnConstraints $state,
        Token $token,
    ): ColumnConstraints {
        $state->column->add(new NullConstraint(
            start: $token->start,
            end: $token->end,
        ));

        return new ColumnConstraints($state->host, $state->column, $token->end);
    }
}
