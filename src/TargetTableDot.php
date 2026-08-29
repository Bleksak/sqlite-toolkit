<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TargetTableDot implements StateInterface
{
    public function __construct(
        public TargetTableHostInterface $host,
        public TargetTableContext $target,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new TargetTableNamed(
            $this->host,
            $this->target->withDatabase(
                ExpressionPath::name($token),
                $token->end,
            ),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->target->end);
    }
}
