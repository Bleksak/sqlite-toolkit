<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api NOT has been consumed after a complete operand, so it negates
 * the operator that follows: NOT NULL, NOT BETWEEN, NOT IN, or a
 * negated LIKE-family operator. NOT that starts an operand is a
 * prefix operator and never reaches this state.
 */
final class ExpressionNot implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset just after NOT. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $operator = new ExpressionOperator(
            $this->stack,
            $this->host,
            $this->end,
        );

        return match ($token->kind) {
            TokenKind::Null => $operator->postfix(IsMode::NotNull, $token),
            TokenKind::Between => $operator->between($token, true),
            TokenKind::In => $operator->in($token, true),
            TokenKind::Like => $operator->like(LikeOp::Like, $token, true),
            TokenKind::Glob => $operator->like(LikeOp::Glob, $token, true),
            TokenKind::Regexp => $operator->like(LikeOp::Regexp, $token, true),
            TokenKind::Match => $operator->like(LikeOp::Match, $token, true),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
