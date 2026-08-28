<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;

/**
 * @api Base class for all expression nodes.
 */
abstract readonly class AbstractExpr extends AbstractAstNode
{
    /**
     * The binding level of this expression's own operator. Literals,
     * names, calls and anything self-delimiting bind tightest.
     */
    public function precedence(): Precedence
    {
        return Precedence::Primary;
    }

    /**
     * Renders a sub-expression, parenthesizing it when leaving the
     * parentheses out would re-parse into a different tree: when the
     * operand binds more loosely than this operator, or exactly as
     * loosely on the right of a left-associative one.
     *
     * The parser drops redundant parentheses, so this is what puts the
     * necessary ones back.
     */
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

    /**
     * Whether writing $operand straight after this operator would glue
     * the two spellings into a different token: "-" before a unary "-"
     * starts a comment, and "+" before a unary "+" folds.
     */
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
