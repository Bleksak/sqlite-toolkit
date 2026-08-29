<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;

/** @api */
abstract readonly class AbstractExpr extends AbstractAstNode
{
    public function precedence(): Precedence
    {
        return Precedence::Primary;
    }

    final protected function operand(
        self $operand,
        string $indent,
        bool $right = false,
    ): string {
        $text = $operand->toQuery($indent);

        $needed = $right
            ? !$operand->precedence()->bindsTighterThan($this->precedence())
            : !$operand->precedence()->bindsAtLeastAs($this->precedence());

        return $needed || $this->wouldGlue($operand)
            ? $this->parens($text, $indent)
            : $text;
    }

    private function wouldGlue(self $operand): bool
    {
        return (
            $this instanceof UnaryExpr
            && $operand instanceof UnaryExpr
            && (
                $this->op === UnaryOperator::Minus
                || $this->op === UnaryOperator::Plus
            )
            && (
                $operand->op === UnaryOperator::Minus
                || $operand->op === UnaryOperator::Plus
            )
        );
    }
}
