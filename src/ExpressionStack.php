<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\BetweenExpr;
use Bleksak\SqliteParser\Ast\BinaryExpr;
use Bleksak\SqliteParser\Ast\CollateExpr;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\IsExpr;
use Bleksak\SqliteParser\Ast\LikeExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Precedence;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Ast\Vector;

/**
 * The operand and operator stacks of an expression being read left to
 * right, one token at a time.
 *
 * An operator is pushed unfolded and waits; when a token of looser or
 * equal binding arrives, every operator that binds at least as tightly
 * is folded into its operands first. That is what makes
 * "a + b * c" nest as "a + (b * c)" without any lookahead.
 *
 * Parentheses open a frame: the current stacks are put aside and the
 * expression inside starts fresh. The state that closes the frame
 * decides what its items mean — grouping, a row value, an IN list, or
 * a call's arguments.
 *
 * The stack is mutable and threaded through the expression states.
 * Parsing never backtracks, so there is nothing to undo.
 *
 * @internal
 */
final class ExpressionStack
{
    /** @var list<AbstractExpr> */
    private array $operands = [];

    /** @var list<PendingOperatorInterface> */
    private array $operators = [];

    /** @var list<ExpressionFrame> */
    private array $frames = [];

    public function __construct(
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering = new ParameterNumbering(),
    ) {}

    /** Whether any parenthesis is still open. */
    public function inFrame(): bool
    {
        return $this->frames !== [];
    }

    /**
     * Whether nothing has been read yet, so the next token starts the
     * whole expression. Only there can "*" be the select-list star
     * rather than multiplication.
     */
    public function atStart(): bool
    {
        return (
            $this->operands === []
            && $this->operators === []
            && $this->frames === []
        );
    }

    /** Pushes a completed operand. */
    public function pushOperand(AbstractExpr $operand): void
    {
        $this->operands[] = $operand;
    }

    /**
     * Pushes a prefix operator. It has no left operand, so nothing is
     * folded; its own precedence decides when it folds later.
     */
    public function pushPrefix(PendingUnary $operator): void
    {
        $this->operators[] = $operator;
    }

    /**
     * Pushes an infix operator, folding everything that binds at least
     * as tightly first.
     */
    public function pushOperator(PendingOperatorInterface $operator): void
    {
        $this->foldTighterThan(
            $operator->precedence(),
            $operator->rightAssociative(),
        );

        $this->operators[] = $operator;
    }

    /**
     * Applies a postfix IS form (ISNULL, NOTNULL, NOT NULL, IS NULL,
     * IS NOT NULL) to the operand on top.
     */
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

    /** Applies COLLATE to the operand on top. */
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

    /**
     * Consumes an AND token. Returns true when it separated the bounds
     * of a pending BETWEEN; false when it is boolean AND, which is
     * pushed as such.
     */
    public function pushAnd(): bool
    {
        $this->foldTighterThan(Precedence::Equality, true);

        $top = $this->topOperator();

        if ($top instanceof PendingBetween && !$top->separated) {
            $this->operators[$this->topIndex()] = $top->separated();

            return true;
        }

        $this->pushOperator(new PendingBinary(
            \Bleksak\SqliteParser\Ast\Enum\BinaryOperator::And,
            Precedence::And,
        ));

        return false;
    }

    /**
     * Consumes an ESCAPE token: the pending LIKE-family operator takes
     * an escape operand after its right one. Returns false when no
     * such operator is pending, which makes ESCAPE a syntax error.
     */
    public function pushEscape(): bool
    {
        $this->foldTighterThan(Precedence::Escape, true);

        $top = $this->topOperator();

        if (!$top instanceof PendingLike || $top->escaping) {
            return false;
        }

        $this->operators[$this->topIndex()] = $top->escaping();

        return true;
    }

    /**
     * Folds down to the left operand of an IN or BETWEEN and takes it
     * off the stack; the caller builds the node and pushes it back.
     */
    public function takeLeftOperand(): AbstractExpr
    {
        $this->foldTighterThan(Precedence::Equality, false);

        return $this->popOperand();
    }

    /** Opens a parenthesis. */
    public function openFrame(
        int $start,
        ExpressionFrameKind $kind = ExpressionFrameKind::Group,
        ?AbstractExpr $inLeft = null,
        bool $inNot = false,
        ?CallContext $call = null,
    ): void {
        $this->frames[] = new ExpressionFrame(
            operands: $this->operands,
            operators: $this->operators,
            start: $start,
            kind: $kind,
            inLeft: $inLeft,
            inNot: $inNot,
            call: $call,
        );

        $this->operands = [];
        $this->operators = [];
    }

    /**
     * Ends the expression before a comma inside the open frame and
     * keeps it as an item.
     */
    public function separateItem(): void
    {
        $frame = $this->frames[\count($this->frames) - 1];
        $frame->items[] = $this->finish();

        $this->operands = [];
        $this->operators = [];
    }

    /**
     * Closes the open parenthesis and returns its frame, its items
     * completed with the expression that ends here. The enclosing
     * stacks are restored, but nothing is pushed onto them — the
     * calling state decides what the items build.
     *
     * $empty closes a parenthesis with nothing inside it, which only
     * the empty IN list allows.
     */
    public function closeFrame(bool $empty = false): ExpressionFrame
    {
        $frame = Invariant::present(
            \array_pop($this->frames),
            'the parenthesis being closed',
        );

        if (!$empty) {
            $frame->items[] = $this->finish();
        }

        $this->operands = $frame->operands;
        $this->operators = $frame->operators;

        return $frame;
    }

    /** The innermost open parenthesis. */
    public function currentFrame(): ExpressionFrame
    {
        return $this->frames[\count($this->frames) - 1];
    }

    /**
     * The items of a closed parenthesis as an expression: a lone item
     * is grouping, two or more are a row value.
     *
     * @param list<AbstractExpr> $items
     */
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

    /** Folds everything left and returns the expression. */
    public function finish(): AbstractExpr
    {
        while ($this->operators !== []) {
            $this->foldOnce();
        }

        return $this->popOperand();
    }

    /**
     * Folds every pending operator that binds at least as tightly as
     * an arriving operator of $precedence. An equal level folds too
     * unless the arriving operator associates to the right.
     */
    private function foldTighterThan(
        Precedence $precedence,
        bool $rightAssociative,
    ): void {
        while ($this->operators !== []) {
            $top = $this->operators[$this->topIndex()]->precedence();

            if (!$top->bindsAtLeastAs($precedence)) {
                return;
            }

            if ($top === $precedence && $rightAssociative) {
                return;
            }

            $this->foldOnce();
        }
    }

    /** Folds the operator on top into its operands. */
    private function foldOnce(): void
    {
        $operator = Invariant::present(
            \array_pop($this->operators),
            'the operator being folded',
        );

        if ($operator instanceof PendingUnary) {
            $operand = $this->popOperand();

            $this->operands[] = new UnaryExpr(
                op: $operator->op,
                operand: $operand,
                start: $operator->start,
                end: $operand->end,
            );

            return;
        }

        if ($operator instanceof PendingBetween) {
            $this->foldBetween($operator);

            return;
        }

        if ($operator instanceof PendingLike) {
            $this->foldLike($operator);

            return;
        }

        if ($operator instanceof PendingIs) {
            $this->foldIs($operator);

            return;
        }

        $this->foldBinary(Invariant::instanceOf(
            $operator,
            PendingBinary::class,
            'the operator being folded',
        ));
    }

    private function foldIs(PendingIs $operator): void
    {
        $right = $this->popOperand();
        $left = $this->popOperand();

        $this->operands[] = new IsExpr(
            left: $left,
            right: $right,
            mode: $operator->mode,
            start: $left->start,
            end: $right->end,
        );
    }

    private function foldBinary(PendingBinary $operator): void
    {
        $right = $this->popOperand();
        $left = $this->popOperand();

        $this->operands[] = new BinaryExpr(
            op: $operator->op,
            left: $left,
            right: $right,
            start: $left->start,
            end: $right->end,
        );
    }

    private function foldBetween(PendingBetween $operator): void
    {
        $high = $this->popOperand();
        $low = $this->popOperand();
        $expr = $this->popOperand();

        $this->operands[] = new BetweenExpr(
            expr: $expr,
            low: $low,
            high: $high,
            not: $operator->not,
            start: $expr->start,
            end: $high->end,
        );
    }

    private function foldLike(PendingLike $operator): void
    {
        $escape = $operator->escaping ? $this->popOperand() : null;
        $right = $this->popOperand();
        $left = $this->popOperand();

        $this->operands[] = new LikeExpr(
            left: $left,
            right: $right,
            op: $operator->op,
            not: $operator->not,
            escape: $escape,
            start: $left->start,
            end: $escape->end ?? $right->end,
        );
    }

    /** The index of the operator on top; the stack is not empty. */
    private function topIndex(): int
    {
        return \count($this->operators) - 1;
    }

    private function topOperator(): ?PendingOperatorInterface
    {
        if ($this->operators === []) {
            return null;
        }

        return $this->operators[$this->topIndex()];
    }

    private function popOperand(): AbstractExpr
    {
        return Invariant::present(
            \array_pop($this->operands),
            'the operand being folded',
        );
    }
}
