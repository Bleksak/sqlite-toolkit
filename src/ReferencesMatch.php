<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReferencesMatch implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new ReferencesTable(
            $this->host,
            $token->end,
            $this->key->withMatch(ExpressionPath::name($token)),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
