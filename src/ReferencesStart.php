<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReferencesStart implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public int $clauseStart,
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
            new ForeignKeyContext(
                $this->clauseStart,
                ExpressionPath::name($token),
            ),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
