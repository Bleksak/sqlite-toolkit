<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class TableConstraint
{
    private function __construct() {}

    public static function next(
        CreateTableContext $body,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ?StateInterface {
        return match ($kind) {
            Token::KIND_CONSTRAINT => new TableConstraintName($body, $end),
            Token::KIND_PRIMARY => new TablePrimary($body, $end, $start),
            Token::KIND_UNIQUE => new TableKeyColumns(
                $body,
                $end,
                $start,
                false,
            ),
            Token::KIND_CHECK => new TableCheck($body, $end, $start),
            Token::KIND_FOREIGN => new TableForeign($body, $end, $start),
            default => null,
        };
    }

    public static function add(
        CreateTableContext $body,
        \Bleksak\SqliteToolkit\Ast\TableConstraintInterface $constraint,
    ): void {
        $name = $body->constraintName;
        $body->constraintName = null;

        $body->constraints[] = $name === null
            ? $constraint
            : new \Bleksak\SqliteToolkit\Ast\ConstraintNamedTable(
                name: $name,
                constraint: $constraint,
                start: $name->start,
                end: $constraint->end,
            );
    }
}
