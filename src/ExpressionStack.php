<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\CollateExpr;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\IsExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Precedence;
use Bleksak\SqliteParser\Ast\Vector;

final class ExpressionStack
{
    /** @var list<AbstractExpr> */
    private array $operands = [];

    /** @var list<PendingOperatorInterface> */
    private array $operators = [];

    /** @var list<ExpressionFrame> */
    private array $frames = [];

    private ?ExpressionOperator $operator = null;

    private ?ExpressionOperand $operand = null;

    /**
     * The host travels with the stack rather than beside it through every
     * state: they are fixed together for the life of one expression, and
     * threading both meant a second class-typed constructor argument on
     * every state the machine builds.
     */
    public function __construct(
        public ExpressionHostInterface $host,
        public ParameterNumbering $numbering = new ParameterNumbering(),
    ) {}

    /**
     * One expression is only ever in one state, so the two states it
     * spends nearly all its time in are built once and handed back with
     * a new end rather than allocated per token.
     */
    public function operator(int $end): ExpressionOperator
    {
        $operator = $this->operator;

        if ($operator === null) {
            return $this->operator = new ExpressionOperator($this, $end);
        }

        $operator->end = $end;

        return $operator;
    }

    public function operand(int $end): ExpressionOperand
    {
        $operand = $this->operand;

        if ($operand === null) {
            return $this->operand = new ExpressionOperand($this, $end);
        }

        $operand->end = $end;

        return $operand;
    }

    public function inFrame(): bool
    {
        return $this->frames !== [];
    }

    public function atStart(): bool
    {
        return (
            $this->operands === []
            && $this->operators === []
            && $this->frames === []
        );
    }

    public function pushOperand(AbstractExpr $operand): void
    {
        $this->operands[] = $operand;
    }

    public function pushPrefix(PendingUnary $operator): void
    {
        $this->operators[] = $operator;
    }

    public function pushOperator(PendingOperatorInterface $operator): void
    {
        if ($this->operators !== []) {
            $this->foldTighterThan(
                $operator->precedence(),
                $operator->rightAssociative(),
            );
        }

        $this->operators[] = $operator;
    }

    public function pushPostfixIs(IsMode $mode, int $end): void
    {
        $this->foldTighterThan(Precedence::Equality, false);

        $operand = $this->popOperand();

        $this->operands[] = new IsExpr(
            left: $operand,
            right: null,
            mode: $mode,
            start: $operand->start,
            end: $end,
        );
    }

    public function pushCollate(Name $collation): void
    {
        $this->foldTighterThan(Precedence::Collate, false);

        $operand = $this->popOperand();

        $this->operands[] = new CollateExpr(
            expr: $operand,
            collation: $collation,
            start: $operand->start,
            end: $collation->end,
        );
    }

    public function pushAnd(): bool
    {
        $this->foldTighterThan(Precedence::Equality, true);

        $top = $this->topOperator();

        if ($top instanceof PendingBetween && !$top->separated) {
            $this->operators[\count($this->operators) - 1] = $top->separated();

            return true;
        }

        $this->pushOperator(new PendingBinary(
            \Bleksak\SqliteParser\Ast\Enum\BinaryOperator::And,
            Precedence::And,
        ));

        return false;
    }

    public function pushEscape(): bool
    {
        $this->foldTighterThan(Precedence::Escape, true);

        $top = $this->topOperator();

        if (!$top instanceof PendingLike || $top->escaping) {
            return false;
        }

        $this->operators[\count($this->operators) - 1] = $top->escaping();

        return true;
    }

    public function takeLeftOperand(): AbstractExpr
    {
        $this->foldTighterThan(Precedence::Equality, false);

        return $this->popOperand();
    }

    public function openFrame(int $start): ExpressionFrame
    {
        return $this->pushFrame(
            new ExpressionFrame($this->operands, $this->operators, $start),
        );
    }

    public function openCallFrame(int $start, CallContext $call): CallFrame
    {
        return $this->pushFrame(
            new CallFrame($this->operands, $this->operators, $start, $call),
        );
    }

    public function openInListFrame(
        int $start,
        AbstractExpr $left,
        bool $not,
    ): InListFrame {
        return $this->pushFrame(
            new InListFrame(
                $this->operands,
                $this->operators,
                $start,
                $left,
                $not,
            ),
        );
    }

    public function separateItem(): void
    {
        $frame = $this->frames[\count($this->frames) - 1];
        $frame->items[] = $this->finish();

        $this->operands = [];
        $this->operators = [];
    }

    public function closeFrame(bool $empty = false): ExpressionFrame
    {
        /** @var ExpressionFrame $frame */
        $frame = \array_pop($this->frames);

        if (!$empty) {
            $frame->items[] = $this->finish();
        }

        $this->operands = $frame->operands;
        $this->operators = $frame->operators;

        return $frame;
    }

    /** Null when the expression is not inside parentheses at all. */
    public function currentFrame(): ?ExpressionFrame
    {
        $count = \count($this->frames);

        return $count === 0 ? null : $this->frames[$count - 1];
    }

    /** @param list<AbstractExpr> $items */
    public static function grouped(
        array $items,
        int $start,
        int $end,
    ): AbstractExpr {
        if (\count($items) === 1) {
            return $items[0];
        }

        return new Vector(items: $items, start: $start, end: $end);
    }

    public function finish(): AbstractExpr
    {
        while ($this->operators !== []) {
            $this->foldOnce();
        }

        // The two cached states point back at this stack, and a cycle is
        // the collector's problem rather than the refcount's. Dropping
        // them where an expression ends keeps every one of them short
        // enough to never reach the collector.
        $this->operator = null;
        $this->operand = null;

        /** @var AbstractExpr */
        return \array_pop($this->operands);
    }

    private function foldTighterThan(
        Precedence $precedence,
        bool $rightAssociative,
    ): void {
        while ($this->operators !== []) {
            $top = $this->operators[\count($this->operators) - 1]->precedence();

            if (!$top->bindsAtLeastAs($precedence)) {
                return;
            }

            if ($top === $precedence && $rightAssociative) {
                return;
            }

            $this->foldOnce();
        }
    }

    private function foldOnce(): void
    {
        /** @var PendingOperatorInterface $operator */
        $operator = \array_pop($this->operators);

        $operator->fold($this);
    }

    /**
     * @template T of ExpressionFrame
     * @param T $frame
     * @return T
     */
    private function pushFrame(ExpressionFrame $frame): ExpressionFrame
    {
        $this->frames[] = $frame;
        $this->operands = [];
        $this->operators = [];

        return $frame;
    }

    private function topOperator(): ?PendingOperatorInterface
    {
        if ($this->operators === []) {
            return null;
        }

        return $this->operators[\count($this->operators) - 1];
    }

    public function popOperand(): AbstractExpr
    {
        /** @var AbstractExpr */
        return \array_pop($this->operands);
    }
}
