<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InTable;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final readonly class ExpressionInFunctionHost implements CallHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public AbstractExpr $left,
        public bool $not,
        public Token $table,
        public ?Token $db,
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
        $this->stack->pushOperand(new InExpr(
            expr: $this->left,
            rhs: new InTable(
                name: ExpressionPath::name($this->table),
                db: $this->db === null ? null : ExpressionPath::name($this->db),
                funcArgs: $call->args,
                start: $this->db->start ?? $this->table->start,
                end: $call->end,
            ),
            not: $this->not,
            start: $this->left->start,
            end: $call->end,
        ));

        return new ExpressionOperator($this->stack, $this->host, $call->end);
    }

    public static function begin(
        ExpressionStack $stack,
        ExpressionHostInterface $host,
        AbstractExpr $left,
        bool $not,
        Token $table,
        ?Token $db,
        Token $paren,
    ): ExpressionCallOpen {
        $inner = new ExpressionStack($stack->numbering);

        return new ExpressionCallOpen(
            $inner,
            new self($stack, $host, $left, $not, $table, $db),
            $inner->openCallFrame($paren->start, new CallContext($table)),
            $paren->end,
        );
    }
}
