<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateTableOptions extends AbstractStatement
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Semicolon) {
            return $this->semicolon();
        }

        if ($token->kind === TokenKind::Comma) {
            return new CreateTableOption($this->body, $token->end);
        }

        if ($this->body->options !== []) {
            throw ParseError::unexpected($token);
        }

        return new CreateTableOption($this->body, $this->end)->next($token);
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->body->toCreateTable(
            $this->body->toColumnList($this->end),
            $this->end,
        );
    }
}
