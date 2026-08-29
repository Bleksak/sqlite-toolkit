<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionName implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public Token $name,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::LeftParen) {
            return new ExpressionCallOpen(
                $this->stack,
                $this->host,
                $this->stack->openCallFrame(
                    $token->start,
                    new CallContext($this->name),
                ),
                $token->end,
            );
        }

        if ($token->kind === TokenKind::Dot) {
            return new ExpressionNameDot(
                $this->stack,
                $this->host,
                $this->name,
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
        $this->stack->pushOperand(ExpressionPath::name($this->name));

        return new ExpressionOperator(
            $this->stack,
            $this->host,
            $this->name->end,
        );
    }
}
