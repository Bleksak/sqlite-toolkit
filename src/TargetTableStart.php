<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TargetTableStart implements StateInterface
{
    public function __construct(
        public TargetTableHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new TargetTableNamed(
            $this->host,
            new TargetTableContext(ExpressionPath::name($token), $token->end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
