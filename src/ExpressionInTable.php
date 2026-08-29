<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionInTable implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public AbstractExpr $left,
        public bool $not,
        public Name $table,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_LEFT_PAREN) {
            return ExpressionInFunctionHost::begin(
                $this->stack,
                $this->left,
                $this->not,
                $this->table,
                null,
                $start,
                $end,
            );
        }

        if ($kind === Token::KIND_DOT) {
            return new ExpressionInTableDot(
                $this->stack,
                $this->left,
                $this->not,
                $this->table,
                $end,
            );
        }

        return $this->settled()->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->settled()->build();
    }

    private function settled(): ExpressionOperator
    {
        $this->stack->operands[] = ExpressionInTableBuilder::of(
            $this->left,
            $this->not,
            $this->table,
            null,
        );

        return ExpressionOperator::of($this->stack, $this->table->end);
    }
}
