<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReferencesOn implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (
            $token->kind !== Token::KIND_DELETE
            && $token->kind !== Token::KIND_UPDATE
            && $token->kind !== Token::KIND_INSERT
        ) {
            throw ParseError::unexpected($token);
        }

        return new ReferencesAction(
            $this->host,
            $token->end,
            $this->key,
            $token->kind,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
