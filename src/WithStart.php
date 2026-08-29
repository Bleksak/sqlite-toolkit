<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class WithStart implements StateInterface
{
    public function __construct(
        public CteContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_RECURSIVE) {
            return new CteStart($this->context->recursive(), $token->end);
        }

        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new CteNamed(
            $this->context,
            $token->end,
            new CteDefinitionContext(ExpressionPath::name($token)),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
