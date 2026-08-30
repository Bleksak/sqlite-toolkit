<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\When;

/**
 * Where a CASE puts an expression once it has been read. Every part of a
 * CASE is read the same way and differs only in the slot it fills, so
 * the slot is a value here rather than a host class each.
 */
final readonly class ExpressionCaseHost implements ExpressionHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public CaseContext $case,
        public CaseSlot $slot,
        /** The WHEN this result belongs to, for CaseSlot::Result. */
        public ?AbstractExpr $condition = null,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return match ($this->slot) {
            CaseSlot::Operand => new ExpressionCaseOperand(
                $this->stack,
                $this->case->withOperand($expr),
            ),
            CaseSlot::Condition => new ExpressionCaseCondition(
                $this->stack,
                $this->case,
                $expr,
            ),
            CaseSlot::Result => $this->result($expr),
            CaseSlot::ElseResult => new ExpressionCaseElseResult(
                $this->stack,
                $this->case->withElse($expr),
            ),
        };
    }

    private function result(AbstractExpr $expr): StateInterface
    {
        $condition = $this->condition;

        if ($condition === null) {
            throw new \LogicException('a THEN without the WHEN it answers');
        }

        return new ExpressionCaseResult(
            $this->stack,
            $this->case->withWhen(new When(
                cond: $condition,
                result: $expr,
                start: $condition->start,
                end: $expr->end,
            )),
        );
    }
}
