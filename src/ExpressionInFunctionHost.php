<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InTable;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Receives the argument list of a table-valued function on the right
 * of an IN. The arguments have a call's shape, so the call machinery
 * reads them and this host takes them back out.
 *
 * @internal
 */
final readonly class ExpressionInFunctionHost implements CallHostInterface
{
    public function __construct(
        /** The stacks of the expression the IN is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** The left operand of the IN. */
        public AbstractExpr $left,
        /** Whether the IN is negated. */
        public bool $not,
        /** The function-name token. */
        public Token $table,
        /** The database-name token, if the function is qualified. */
        public ?Token $db,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        // An argument expression cannot end while the list is open,
        // so the call machinery always closes this host instead.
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

    /** Begins the argument list, the opening parenthesis consumed. */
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

        $inner->openFrame(
            $paren->start,
            ExpressionFrameKind::CallArguments,
            call: new CallContext($table),
        );

        return new ExpressionCallOpen(
            $inner,
            new self($stack, $host, $left, $not, $table, $db),
            $paren->end,
        );
    }
}
