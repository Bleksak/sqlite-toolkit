<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionNameDotName implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public Token $first,
        public Token $second,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Dot) {
            return new ExpressionNameDotNameDot(
                $this->stack,
                $this->host,
                $this->first,
                $this->second,
                $token->end,
            );
        }

        return $this->settled()->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->settled()->build();
    }

    private function settled(): ExpressionOperator
    {
        $this->stack->pushOperand(ExpressionPath::path(
            $this->first,
            $this->second,
        ));

        return new ExpressionOperator(
            $this->stack,
            $this->host,
            $this->second->end,
        );
    }
}
