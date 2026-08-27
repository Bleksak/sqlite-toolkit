<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Ast\Update;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The UPDATE statement.
 */
final class UpdateParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    /**
     * @param list<Cte> $ctes
     */
    public function parseUpdate(
        ?Token &$token,
        array $ctes,
        Token $startTok,
    ): Update {
        $token = $this->parser->next();
        $policy = $this->parser->insert->parseOrConflict($token);
        [$table, $db, $alias] = $this->parser->create->parseXFullname($token);
        $indexHint = $this->parser->createTable->parseIndexHint($token);
        $token = $this->parser->eat(TokenKind::Set);
        $sets = $this->parseSetItems($token);
        $from = $this->parser->select->parseFrom($token);
        $where = null;

        if ($token?->kind === TokenKind::Where) {
            $token = $this->parser->next();
            $where = $this->parser->expression->parseExpr($token);
        }

        $returning = $this->parseReturning($token);

        $end = $sets[\count($sets) - 1]->end;

        if ($from !== []) {
            $end = $from[\count($from) - 1]->end;
        }

        if ($where !== null) {
            $end = $where->end;
        }

        if ($returning !== []) {
            $end = $returning[\count($returning) - 1]->end;
        }

        return new Update(
            ctes: $ctes,
            table: $table,
            db: $db,
            alias: $alias,
            policy: $policy,
            indexHint: $indexHint,
            sets: $sets,
            from: $from,
            where: $where,
            returning: $returning,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * @return list<SetItem>
     *
     * @throws ParseError
     */
    public function parseSetItems(?Token &$token): array
    {
        $sets = [$this->parseSetItem($token)];

        while ($token?->kind === TokenKind::Comma) {
            $token = $this->parser->next();
            $sets[] = $this->parseSetItem($token);
        }

        return $sets;
    }

    /**
     * @throws ParseError
     */
    private function parseSetItem(?Token &$token): SetItem
    {
        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $start = $token->start;

        if ($token->kind === TokenKind::LeftParen) {
            $token = $this->parser->next();
            $columns = [$this->parser->parseName($token)];

            while ($token?->kind === TokenKind::Comma) {
                $token = $this->parser->next();
                $columns[] = $this->parser->parseName($token);
            }

            $token = $this->parser->eat(TokenKind::RightParen);
        } else {
            $columns = [$this->parser->parseName($token)];
        }

        $token = $this->parser->eat(TokenKind::Equal);
        $value = $this->parser->expression->parseExpr($token);

        return new SetItem(
            columns: $columns,
            value: $value,
            start: $start,
            end: $value->end,
        );
    }

    /**
     * @return list<SelectItem>
     */
    public function parseReturning(?Token &$token): array
    {
        if (!($token?->kind === TokenKind::Returning)) {
            return [];
        }

        $token = $this->parser->next();

        return $this->parser->select->parseSelectItems($token);
    }
}
