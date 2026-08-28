<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The constraints a CREATE TABLE body may carry after its columns.
 *
 * @internal
 */
final class TableConstraint
{
    private function __construct() {}

    /**
     * The state $token starts, or null when it starts no table
     * constraint.
     */
    public static function next(
        CreateTableContext $body,
        Token $token,
    ): ?StateInterface {
        return match ($token->kind) {
            TokenKind::Constraint => new TableConstraintName(
                $body,
                $token->end,
            ),
            TokenKind::Primary => new TablePrimary(
                $body,
                $token->end,
                $token->start,
            ),
            TokenKind::Unique => new TableKeyColumns(
                $body,
                $token->end,
                $token->start,
                false,
            ),
            TokenKind::Check => new TableCheck(
                $body,
                $token->end,
                $token->start,
            ),
            TokenKind::Foreign => new TableForeign(
                $body,
                $token->end,
                $token->start,
            ),
            default => null,
        };
    }

    /** Adds a constraint, wrapping it when CONSTRAINT named it. */
    public static function add(
        CreateTableContext $body,
        \Bleksak\SqliteParser\Ast\TableConstraintInterface $constraint,
    ): void {
        $name = $body->constraintName;
        $body->constraintName = null;

        $body->constraints[] = $name === null
            ? $constraint
            : new \Bleksak\SqliteParser\Ast\ConstraintNamedTable(
                name: $name,
                constraint: $constraint,
                start: $name->start,
                end: $constraint->end,
            );
    }
}
