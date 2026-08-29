<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionOperator implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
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

    public function between(Token $token, bool $not): ExpressionOperand
    {
        $this->stack->pushOperator(new PendingBetween($not));

        return new ExpressionOperand($this->stack, $this->host, $token->end);
    }

    public function like(LikeOp $op, Token $token, bool $not): ExpressionOperand
    {
        $this->stack->pushOperator(new PendingLike($op, $not));

        return new ExpressionOperand($this->stack, $this->host, $token->end);
    }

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

    public function postfix(IsMode $mode, Token $token): self
    {
        $this->stack->pushPostfixIs($mode, $token->end);

        return new self($this->stack, $this->host, $token->end);
    }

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

    /** @var array<string, BinaryOperator> */
    private const array BINARY_OPERATORS = [
        TokenKind::Or->value => BinaryOperator::Or,
        TokenKind::Equal->value => BinaryOperator::Equal,
        TokenKind::NotEqual->value => BinaryOperator::NotEqual,
        TokenKind::LessThan->value => BinaryOperator::Less,
        TokenKind::LessEqual->value => BinaryOperator::LessEqual,
        TokenKind::GreaterThan->value => BinaryOperator::Greater,
        TokenKind::GreaterEqual->value => BinaryOperator::GreaterEqual,
        TokenKind::BitAnd->value => BinaryOperator::BitAnd,
        TokenKind::BitOr->value => BinaryOperator::BitOr,
        TokenKind::LeftShift->value => BinaryOperator::ShiftLeft,
        TokenKind::RightShift->value => BinaryOperator::ShiftRight,
        TokenKind::Plus->value => BinaryOperator::Plus,
        TokenKind::Minus->value => BinaryOperator::Minus,
        TokenKind::Star->value => BinaryOperator::Multiply,
        TokenKind::Slash->value => BinaryOperator::Divide,
        TokenKind::Percent->value => BinaryOperator::Modulo,
        TokenKind::Concat->value => BinaryOperator::Concat,
    ];

    private static function binaryOperator(Token $token): ?PendingBinary
    {
        $operator = self::BINARY_OPERATORS[$token->kind->value] ?? null;

        if ($operator === null) {
            return $token->kind === TokenKind::Pointer
                ? self::pending(self::pointer($token))
                : null;
        }

        return self::pending($operator);
    }

    private static function pointer(Token $token): BinaryOperator
    {
        return $token->text === BinaryOperator::ArrowArrow->value
            ? BinaryOperator::ArrowArrow
            : BinaryOperator::Arrow;
    }

    private static function pending(BinaryOperator $operator): PendingBinary
    {
        return new PendingBinary($operator, $operator->precedence());
    }
}
