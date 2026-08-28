<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\DefaultConstraint;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The sign of a DEFAULT value has been consumed; the term is
 * expected.
 */
final class ColumnDefaultSign implements StateInterface
{
    public function __construct(
        /** Where the finished column goes. */
        public ColumnDefHostInterface $host,
        /** The column being read. */
        public ColumnDefContext $column,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where this constraint starts. */
        public int $constraintStart,
        /** The sign. */
        public UnaryOperator $sign,
        /** Offset of the sign. */
        public int $signStart,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!ExpressionTerm::isTerm($token->kind)) {
            throw StateMachine::unexpected($token);
        }

        $this->column->add(new DefaultConstraint(
            value: new UnaryExpr(
                op: $this->sign,
                operand: ExpressionTerm::of($token, $this->column->numbering),
                start: $this->signStart,
                end: $token->end,
            ),
            start: $this->constraintStart,
            end: $token->end,
        ));

        return new ColumnConstraints($this->host, $this->column, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
