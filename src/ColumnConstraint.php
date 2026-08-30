<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\NullConstraint;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ColumnConstraint
{
    private function __construct() {}

    private const int STARTS_CONSTRAINT = 1;
    private const int STARTS_NULL = 2;
    private const int STARTS_NOT = 3;
    private const int STARTS_PRIMARY = 4;
    private const int STARTS_UNIQUE = 5;
    private const int STARTS_CHECK = 6;
    private const int STARTS_COLLATE = 7;
    private const int STARTS_DEFAULT = 8;
    private const int STARTS_REFERENCES = 9;
    private const int STARTS_GENERATED = 10;
    private const int STARTS_AS = 11;
    private const int STARTS_DEFERRABLE = 12;
    private const int STARTS_INITIALLY = 13;

    /**
     * Which constraint each kind starts, if any. A lookup and a match
     * over the branches above, which the compiler can fold, is a jump
     * table; matching the kind itself against constants from another
     * class would be one comparison per arm.
     *
     * @var array<Token::KIND_*, int>
     */
    private const array STARTS = [
        Token::KIND_CONSTRAINT => self::STARTS_CONSTRAINT,
        Token::KIND_NULL => self::STARTS_NULL,
        Token::KIND_NOT => self::STARTS_NOT,
        Token::KIND_PRIMARY => self::STARTS_PRIMARY,
        Token::KIND_UNIQUE => self::STARTS_UNIQUE,
        Token::KIND_CHECK => self::STARTS_CHECK,
        Token::KIND_COLLATE => self::STARTS_COLLATE,
        Token::KIND_DEFAULT => self::STARTS_DEFAULT,
        Token::KIND_REFERENCES => self::STARTS_REFERENCES,
        Token::KIND_GENERATED => self::STARTS_GENERATED,
        Token::KIND_AS => self::STARTS_AS,
        Token::KIND_DEFERRABLE => self::STARTS_DEFERRABLE,
        Token::KIND_INITIALLY => self::STARTS_INITIALLY,
    ];

    /**
     * The constraints that read a name of their own before anything else,
     * so a column definition knows not to take the word as a type.
     *
     * @param Token::KIND_* $kind
     */
    public static function startsWithName(int $kind): bool
    {
        return match (self::STARTS[$kind] ?? 0) {
            self::STARTS_GENERATED,
            self::STARTS_DEFERRABLE,
            self::STARTS_INITIALLY,
                => true,
            default => false,
        };
    }

    public static function next(
        ColumnConstraints $state,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ?StateInterface {
        $host = $state->host;
        $column = $state->column;

        return match (self::STARTS[$kind] ?? 0) {
            self::STARTS_CONSTRAINT => new ColumnConstraintName(
                $host,
                $column,
                $end,
            ),
            self::STARTS_NULL => self::null($state, $kind, $text, $start, $end),
            self::STARTS_NOT => new ColumnNotNull($host, $column, $end, $start),
            self::STARTS_PRIMARY => new ColumnPrimary(
                $host,
                $column,
                $end,
                $start,
            ),
            self::STARTS_UNIQUE => new ColumnUnique(
                $host,
                $column,
                $end,
                $start,
            ),
            self::STARTS_CHECK => new ColumnCheck($host, $column, $end, $start),
            self::STARTS_COLLATE => new ColumnCollate(
                $host,
                $column,
                $end,
                $start,
            ),
            self::STARTS_DEFAULT => new ColumnDefault(
                $host,
                $column,
                $end,
                $start,
            ),
            self::STARTS_REFERENCES => new ColumnReferences(
                $host,
                $column,
                $end,
                $start,
            ),
            self::STARTS_GENERATED => new ColumnGenerated(
                $host,
                $column,
                $end,
                $start,
            ),
            self::STARTS_AS => new ColumnGeneratedAs(
                $host,
                $column,
                $end,
                $start,
            ),
            self::STARTS_DEFERRABLE => new ColumnDeferrable(
                $host,
                $column,
                $end,
                true,
            ),
            self::STARTS_INITIALLY => new ColumnInitially(
                $host,
                $column,
                $end,
                false,
            ),
            default => null,
        };
    }

    private static function null(
        ColumnConstraints $state,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ColumnConstraints {
        $state->column->add(new NullConstraint(start: $start, end: $end));

        return new ColumnConstraints($state->host, $state->column, $end);
    }
}
