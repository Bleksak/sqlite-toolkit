<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class TableConstraint
{
    private function __construct() {}

    public static function next(
        CreateTableContext $body,
        Token $token,
    ): ?StateInterface {
        return match ($token->kind) {
            Token::KIND_CONSTRAINT => new TableConstraintName(
                $body,
                $token->end,
            ),
            Token::KIND_PRIMARY => new TablePrimary(
                $body,
                $token->end,
                $token->start,
            ),
            Token::KIND_UNIQUE => new TableKeyColumns(
                $body,
                $token->end,
                $token->start,
                false,
            ),
            Token::KIND_CHECK => new TableCheck(
                $body,
                $token->end,
                $token->start,
            ),
            Token::KIND_FOREIGN => new TableForeign(
                $body,
                $token->end,
                $token->start,
            ),
            default => null,
        };
    }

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
