<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class FromIndexed extends AbstractFromTerm
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== Token::KIND_BY) {
            throw ParseError::unexpected($token);
        }

        return new FromIndexedBy(
            $this->host,
            $this->terms,
            $this->pending,
            $this->numbering,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->pending->end);
    }
}
