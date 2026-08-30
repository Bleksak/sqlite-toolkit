<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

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

    private function settled(): ExpressionState
    {
        $this->stack->operands[] = ExpressionInTableBuilder::of(
            $this->left,
            $this->not,
            $this->table,
            null,
        );

        return ExpressionState::operator($this->stack, $this->table->end);
    }
}
