<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Delete;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The DELETE statement.
 */
final class DeleteParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    /**
     * @param list<Cte> $ctes
     */
    public function parseDelete(array $ctes, Token $startTok): Delete
    {
        $this->parser->advance(); // DELETE
        $this->parser->expect(TokenKind::From);
        [$table, $db, $alias] = $this->parser->parseXFullname();
        $indexHint = $this->parser->parseIndexHint();
        $where = null;

        if ($this->parser->peek()?->kind === TokenKind::Where) {
            $this->parser->advance();
            $where = $this->parser->parseExpr();
        }

        $returning = $this->parser->parseReturning();

        $end = ($alias ?? $table)->end;

        if ($indexHint !== null) {
            $end = $indexHint->end;
        }

        if ($where !== null) {
            $end = $where->end;
        }

        if ($returning !== []) {
            $end = $returning[\count($returning) - 1]->end;
        }

        return new Delete(
            ctes: $ctes,
            table: $table,
            db: $db,
            alias: $alias,
            indexHint: $indexHint,
            where: $where,
            returning: $returning,
            start: $startTok->start,
            end: $end,
        );
    }
}
