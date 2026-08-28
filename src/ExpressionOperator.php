<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Ast\Precedence;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api An operand is complete and an operator may follow. A token
 * that cannot continue the expression ends it: the stack is folded
 * and the host takes over, consuming that token.
 */
final class ExpressionOperator implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $binary = self::binaryOperator($token);

        if ($binary !== null) {
            $this->stack->pushOperator($binary);

            return new ExpressionOperand(
                $this->stack,
                $this->host,
                $token->end,
            );
        }

        return match ($token->kind) {
            TokenKind::And => $this->and($token),
            TokenKind::Collate => new ExpressionCollate(
                $this->stack,
                $this->host,
                $token->end,
            ),
            TokenKind::Is => new ExpressionIs(
                $this->stack,
                $this->host,
                $token->end,
            ),
            TokenKind::Isnull => $this->postfix(IsMode::IsNull, $token),
            TokenKind::Notnull => $this->postfix(IsMode::NotNull, $token),
            TokenKind::Not => new ExpressionNot(
                $this->stack,
                $this->host,
                $token->end,
            ),
            TokenKind::Between => $this->between($token, false),
            TokenKind::In => $this->in($token, false),
            TokenKind::Like => $this->like(LikeOp::Like, $token, false),
            TokenKind::Glob => $this->like(LikeOp::Glob, $token, false),
            TokenKind::Regexp => $this->like(LikeOp::Regexp, $token, false),
            TokenKind::Match => $this->like(LikeOp::Match, $token, false),
            TokenKind::Escape => $this->escape($token),
            TokenKind::Order => $this->order($token, $temporaryAst),
            TokenKind::Comma => $this->comma($token, $temporaryAst),
            TokenKind::RightParen => $this->close($token, $temporaryAst),
            default => $this->stack->inFrame()
                // An expression cannot end while a parenthesis is
                // still open.
                ? throw StateMachine::unexpected($token)
                : $this->finish()->next($token, $temporaryAst),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        if ($this->stack->inFrame()) {
            throw StateMachine::incomplete($this->end);
        }

        return $this->finish()->build($temporaryAst);
    }

    /** Pushes a BETWEEN, negated or not; its lower bound follows. */
    public function between(Token $token, bool $not): ExpressionOperand
    {
        $this->stack->pushOperator(new PendingBetween($not));

        return new ExpressionOperand($this->stack, $this->host, $token->end);
    }

    /** Pushes a LIKE-family operator, negated or not. */
    public function like(LikeOp $op, Token $token, bool $not): ExpressionOperand
    {
        $this->stack->pushOperator(new PendingLike($op, $not));

        return new ExpressionOperand($this->stack, $this->host, $token->end);
    }

    /** Starts the right-hand side of an IN, negated or not. */
    public function in(Token $token, bool $not): ExpressionIn
    {
        return new ExpressionIn(
            $this->stack,
            $this->host,
            $token->end,
            $this->stack->takeLeftOperand(),
            $not,
        );
    }

    /** Applies a postfix IS form to the operand on top. */
    public function postfix(IsMode $mode, Token $token): self
    {
        $this->stack->pushPostfixIs($mode, $token->end);

        return new self($this->stack, $this->host, $token->end);
    }

    /** The state that owns the statement once this expression ends. */
    private function finish(): StateInterface
    {
        return $this->host->complete($this->stack->finish());
    }

    private function and(Token $token): StateInterface
    {
        $this->stack->pushAnd();

        return new ExpressionOperand($this->stack, $this->host, $token->end);
    }

    private function escape(Token $token): ExpressionOperand
    {
        if (!$this->stack->pushEscape()) {
            throw StateMachine::unexpected($token);
        }

        return new ExpressionOperand($this->stack, $this->host, $token->end);
    }

    /**
     * ORDER inside a call's argument list starts the ordered
     * aggregate's sort list; anywhere else it is the select's ORDER
     * BY, which ends the expression.
     */
    private function order(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (
            !$this->stack->inFrame()
            || $this->stack->currentFrame()->kind
                !== ExpressionFrameKind::CallArguments
        ) {
            return $this->finish()->next($token, $temporaryAst);
        }

        $this->stack->separateItem();

        return new ExpressionCallOrder($this->stack, $this->host, $token->end);
    }

    private function comma(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$this->stack->inFrame()) {
            return $this->finish()->next($token, $temporaryAst);
        }

        $call = $this->stack->currentFrame()->call;

        if ($call?->distinct === Distinct::Distinct) {
            // A DISTINCT aggregate takes exactly one argument; the
            // engine rejects a second one for every function.
            throw StateMachine::unexpected($token);
        }

        $this->stack->separateItem();

        return new ExpressionOperand($this->stack, $this->host, $token->end);
    }

    private function close(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$this->stack->inFrame()) {
            return $this->finish()->next($token, $temporaryAst);
        }

        $frame = $this->stack->closeFrame();
        $closed = ExpressionFrameBuilder::of($frame, $token->end);

        if ($closed instanceof Call) {
            return $this->host instanceof CallHostInterface
                ? $this->host->completeCall($closed)
                : new ExpressionCallClosed($this->stack, $this->host, $closed);
        }

        $this->stack->pushOperand($closed);

        return new self($this->stack, $this->host, $token->end);
    }

    /** The pending operator a plain infix token pushes, if it is one. */
    private static function binaryOperator(Token $token): ?PendingBinary
    {
        return match ($token->kind) {
            TokenKind::Or => new PendingBinary(
                BinaryOperator::Or,
                Precedence::Or,
            ),
            TokenKind::Equal => new PendingBinary(
                BinaryOperator::Equal,
                Precedence::Equality,
            ),
            TokenKind::NotEqual => new PendingBinary(
                BinaryOperator::NotEqual,
                Precedence::Equality,
            ),
            TokenKind::LessThan => new PendingBinary(
                BinaryOperator::Less,
                Precedence::Comparison,
            ),
            TokenKind::LessEqual => new PendingBinary(
                BinaryOperator::LessEqual,
                Precedence::Comparison,
            ),
            TokenKind::GreaterThan => new PendingBinary(
                BinaryOperator::Greater,
                Precedence::Comparison,
            ),
            TokenKind::GreaterEqual => new PendingBinary(
                BinaryOperator::GreaterEqual,
                Precedence::Comparison,
            ),
            TokenKind::BitAnd => new PendingBinary(
                BinaryOperator::BitAnd,
                Precedence::Bitwise,
            ),
            TokenKind::BitOr => new PendingBinary(
                BinaryOperator::BitOr,
                Precedence::Bitwise,
            ),
            TokenKind::LeftShift => new PendingBinary(
                BinaryOperator::ShiftLeft,
                Precedence::Bitwise,
            ),
            TokenKind::RightShift => new PendingBinary(
                BinaryOperator::ShiftRight,
                Precedence::Bitwise,
            ),
            TokenKind::Plus => new PendingBinary(
                BinaryOperator::Plus,
                Precedence::Additive,
            ),
            TokenKind::Minus => new PendingBinary(
                BinaryOperator::Minus,
                Precedence::Additive,
            ),
            TokenKind::Star => new PendingBinary(
                BinaryOperator::Multiply,
                Precedence::Multiplicative,
            ),
            TokenKind::Slash => new PendingBinary(
                BinaryOperator::Divide,
                Precedence::Multiplicative,
            ),
            TokenKind::Percent => new PendingBinary(
                BinaryOperator::Modulo,
                Precedence::Multiplicative,
            ),
            TokenKind::Concat => new PendingBinary(
                BinaryOperator::Concat,
                Precedence::Concat,
            ),
            TokenKind::Pointer => new PendingBinary(
                $token->text === '->>'
                    ? BinaryOperator::ArrowArrow
                    : BinaryOperator::Arrow,
                Precedence::Concat,
            ),
            default => null,
        };
    }
}
