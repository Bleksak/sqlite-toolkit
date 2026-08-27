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
    public function parseDelete(
        #[\SensitiveParameter]
        ?Token &$token,
        array $ctes,
        Token $startTok,
    ): Delete {
        $this->parser->next($token); // DELETE
        $this->parser->eat($token, TokenKind::From);
        [$table, $db, $alias] = $this->parser->create->parseXFullname($token);
        $indexHint = $this->parser->createTable->parseIndexHint($token);
        $where = null;

        if ($token?->kind === TokenKind::Where) {
            $this->parser->next($token);
            $where = $this->parser->expression->parseExpr($token);
        }

        $returning = $this->parser->update->parseReturning($token);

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
