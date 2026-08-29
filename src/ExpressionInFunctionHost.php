<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InTable;
use Bleksak\SqliteParser\Ast\Name;

final readonly class ExpressionInFunctionHost implements CallHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public AbstractExpr $left,
        public bool $not,
        public Name $table,
        public ?Name $db,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        throw new \LogicException(
            'unreachable: an IN table function ends at its parenthesis',
        );
    }

    #[\Override]
    public function completeCall(Call $call): StateInterface
    {
        $this->stack->operands[] = new InExpr(
            expr: $this->left,
            rhs: new InTable(
                name: $this->table,
                db: $this->db === null ? null : $this->db,
                funcArgs: $call->args,
                start: $this->db->start ?? $this->table->start,
                end: $call->end,
            ),
            not: $this->not,
            start: $this->left->start,
            end: $call->end,
        );

        return ExpressionState::operator($this->stack, $call->end);
    }

    public static function begin(
        ExpressionStack $stack,
        AbstractExpr $left,
        bool $not,
        Name $table,
        ?Name $db,
        int $parenStart,
        int $parenEnd,
    ): ExpressionCallOpen {
        $inner = new ExpressionStack(
            new self($stack, $left, $not, $table, $db),
            $stack->numbering,
        );

        return new ExpressionCallOpen(
            $inner,
            $inner->openCallFrame($parenStart, new CallContext($table)),
            $parenEnd,
        );
    }
}
