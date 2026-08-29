<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CteColumns implements StateInterface
{
    public function __construct(
        public CteContext $context,
        public int $end,
        public CteDefinitionContext $definition,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new CteColumn(
            $this->context,
            $token->end,
            $this->definition->withColumn(ExpressionPath::name($token)),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
