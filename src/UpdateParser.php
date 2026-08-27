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
    public function parseUpdate(array $ctes, Token $startTok): Update
    {
        $this->parser->advance(); // UPDATE
        $policy = $this->parser->insert->parseOrConflict();
        [$table, $db, $alias] = $this->parser->create->parseXFullname();
        $indexHint = $this->parser->createTable->parseIndexHint();
        $this->parser->expect(TokenKind::Set);
        $sets = $this->parseSetItems();
        $from = $this->parser->select->parseFrom();
        $where = null;

        if ($this->parser->peek()?->kind === TokenKind::Where) {
            $this->parser->advance();
            $where = $this->parser->expression->parseExpr();
        }

        $returning = $this->parseReturning();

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
    public function parseSetItems(): array
    {
        $sets = [$this->parseSetItem()];

        while ($this->parser->peek()?->kind === TokenKind::Comma) {
            $this->parser->advance();
            $sets[] = $this->parseSetItem();
        }

        return $sets;
    }

    /**
     * @throws ParseError
     */
    private function parseSetItem(): SetItem
    {
        $token = $this->parser->peek();

        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $start = $token->start;

        if ($token->kind === TokenKind::LeftParen) {
            $this->parser->advance();
            $columns = [$this->parser->parseName()];

            while ($this->parser->peek()?->kind === TokenKind::Comma) {
                $this->parser->advance();
                $columns[] = $this->parser->parseName();
            }

            $this->parser->expect(TokenKind::RightParen);
        } else {
            $columns = [$this->parser->parseName()];
        }

        $this->parser->expect(TokenKind::Equal);
        $value = $this->parser->expression->parseExpr();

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
    public function parseReturning(): array
    {
        if (!($this->parser->peek()?->kind === TokenKind::Returning)) {
            return [];
        }

        $this->parser->advance();

        return $this->parser->select->parseSelectItems();
    }
}
