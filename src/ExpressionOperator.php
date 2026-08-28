<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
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
    public function next(Token $token): StateInterface
    {
        // A match over enum cases is a linear scan, not a jump table,
        // so the arms are ordered by how often each kind actually
        // arrives here — measured over the benchmark script, where a
        // closing parenthesis and a comma are 44% of everything this
        // state sees, and nothing below Between reaches 2%.
        return match ($token->kind) {
            TokenKind::RightParen => $this->close($token),
            TokenKind::Comma => $this->comma($token),
            TokenKind::And => $this->and($token),
            TokenKind::In => $this->in($token, false),
            TokenKind::Order => $this->order($token),
            TokenKind::Is => new ExpressionIs(
                $this->stack,
                $this->host,
                $token->end,
            ),
            TokenKind::Not => new ExpressionNot(
                $this->stack,
                $this->host,
                $token->end,
            ),
            TokenKind::Between => $this->between($token, false),
            TokenKind::Like => $this->like(LikeOp::Like, $token, false),
            TokenKind::Glob => $this->like(LikeOp::Glob, $token, false),
            TokenKind::Regexp => $this->like(LikeOp::Regexp, $token, false),
            TokenKind::Match => $this->like(LikeOp::Match, $token, false),
            TokenKind::Escape => $this->escape($token),
            TokenKind::Isnull => $this->postfix(IsMode::IsNull, $token),
            TokenKind::Notnull => $this->postfix(IsMode::NotNull, $token),
            TokenKind::Collate => new ExpressionCollate(
                $this->stack,
                $this->host,
                $token->end,
            ),
            default => $this->binaryOrEnd($token),
        };
    }

    /**
     * A token none of the operator forms above claimed: either one of
     * the plain binary operators, or the end of the expression. The
     * binary operators are asked last on purpose — the question is
     * another linear scan, and most of what arrives here ends the
     * expression rather than continuing it.
     */
    private function binaryOrEnd(Token $token): StateInterface
    {
        $binary = self::binaryOperator($token);

        if ($binary !== null) {
            $this->stack->pushOperator($binary);

            return new ExpressionOperand(
                $this->stack,
                $this->host,
                $token->end,
            );
        }

        // An expression cannot end while a parenthesis is still open.
        if ($this->stack->inFrame()) {
            throw ParseError::unexpected($token);
        }

        return $this->finish()->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        if ($this->stack->inFrame()) {
            throw ParseError::incomplete($this->end);
        }

        return $this->finish()->build();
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
            throw ParseError::unexpected($token);
        }

        return new ExpressionOperand($this->stack, $this->host, $token->end);
    }

    /**
     * ORDER inside a call's argument list starts the ordered
     * aggregate's sort list; anywhere else it is the select's ORDER
     * BY, which ends the expression.
     */
    private function order(Token $token): StateInterface
    {
        $frame = $this->stack->inFrame() ? $this->stack->currentFrame() : null;

        if (!$frame instanceof CallFrame) {
            return $this->finish()->next($token);
        }

        $this->stack->separateItem();

        return new ExpressionCallOrder(
            $this->stack,
            $this->host,
            $frame,
            $token->end,
        );
    }

    private function comma(Token $token): StateInterface
    {
        if (!$this->stack->inFrame()) {
            return $this->finish()->next($token);
        }

        $frame = $this->stack->currentFrame();

        if (
            $frame instanceof CallFrame
            && $frame->call->distinct === Distinct::Distinct
        ) {
            // A DISTINCT aggregate takes exactly one argument; the
            // engine rejects a second one for every function.
            throw ParseError::unexpected($token);
        }

        $this->stack->separateItem();

        return new ExpressionOperand($this->stack, $this->host, $token->end);
    }

    private function close(Token $token): StateInterface
    {
        if (!$this->stack->inFrame()) {
            return $this->finish()->next($token);
        }

        $frame = $this->stack->currentFrame();

        if ($frame instanceof CallFrame) {
            $this->stack->closeFrame();

            return ExpressionCall::closed(
                $this->stack,
                $this->host,
                $frame,
                $token,
            );
        }

        $this->stack->closeFrame();

        $this->stack->pushOperand(ExpressionFrameBuilder::of(
            $frame,
            $token->end,
        ));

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
                $token->text === BinaryOperator::ArrowArrow->value
                    ? BinaryOperator::ArrowArrow
                    : BinaryOperator::Arrow,
                Precedence::Concat,
            ),
            default => null,
        };
    }
}
