<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api IN (or NOT IN) has been consumed; its right-hand side is
 * expected: a parenthesized list or select, or a table name.
 */
final class ExpressionIn implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset just after IN. */
        public int $end,
        /** The left operand of the IN. */
        public AbstractExpr $left,
        /** Whether the IN is negated. */
        public bool $not,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::LeftParen) {
            return new ExpressionInParen(
                $this->stack,
                $this->host,
                $this->stack->openInListFrame(
                    $token->start,
                    $this->left,
                    $this->not,
                ),
                $token->end,
            );
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new ExpressionInTable(
            $this->stack,
            $this->host,
            $this->left,
            $this->not,
            $token,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
