<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class InsertColumn implements StateInterface
{
    public function __construct(
        public InsertContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_COMMA) {
            return new InsertColumns($this->context, $token->end);
        }

        if ($token->kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($token);
        }

        return new InsertColumnsClosed($this->context, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
