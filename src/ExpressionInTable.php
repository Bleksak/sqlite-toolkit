<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionInTable implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public AbstractExpr $left,
        public bool $not,
        public Token $table,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::LeftParen) {
            return ExpressionInFunctionHost::begin(
                $this->stack,
                $this->host,
                $this->left,
                $this->not,
                $this->table,
                null,
                $token,
            );
        }

        if ($token->kind === TokenKind::Dot) {
            return new ExpressionInTableDot(
                $this->stack,
                $this->host,
                $this->left,
                $this->not,
                $this->table,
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
        $this->stack->pushOperand(ExpressionInTableBuilder::of(
            $this->left,
            $this->not,
            $this->table,
            null,
        ));

        return new ExpressionOperator(
            $this->stack,
            $this->host,
            $this->table->end,
        );
    }
}
