<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The AS of a generated column has been consumed; the opening
 * parenthesis of its expression is expected.
 */
final class ColumnGeneratedAs implements StateInterface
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
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::LeftParen) {
            throw StateMachine::unexpected($token);
        }

        return new ExpressionOperand(
            new ExpressionStack($this->column->numbering),
            new ColumnGeneratedHost(
                $this->host,
                $this->column,
                $this->constraintStart,
            ),
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
