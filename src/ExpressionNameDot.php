<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionNameDot implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Token $first,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_STAR) {
            return $this->qualifiedStar($token);
        }

        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new ExpressionNameDotName($this->stack, $this->first, $token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function qualifiedStar(Token $token): StateInterface
    {
        if (
            !$this->stack->host instanceof StarHostInterface
            || !$this->stack->atStart()
        ) {
            throw ParseError::unexpected($token);
        }

        return $this->stack->host->qualifiedStar($this->first, $token);
    }
}
