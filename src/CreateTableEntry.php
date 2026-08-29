<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateTableEntry implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_COMMA) {
            return new CreateTableColumns($this->body, $token->end);
        }

        if ($token->kind !== Token::KIND_RIGHT_PAREN) {
            return new CreateTableColumns($this->body, $this->end)->next(
                $token,
            );
        }

        return new CreateTableOptions($this->body, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
