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
    private const int CONTINUES_CLOSE = 1;
    private const int CONTINUES_COMMA = 2;
    private const int CONTINUES_AND = 3;
    private const int CONTINUES_IN = 4;
    private const int CONTINUES_ORDER = 5;
    private const int CONTINUES_IS = 6;
    private const int CONTINUES_NOT = 7;
    private const int CONTINUES_BETWEEN = 8;
    private const int CONTINUES_LIKE = 9;
    private const int CONTINUES_GLOB = 10;
    private const int CONTINUES_REGEXP = 11;
    private const int CONTINUES_MATCH = 12;
    private const int CONTINUES_ESCAPE = 13;
    private const int CONTINUES_ISNULL = 14;
    private const int CONTINUES_NOTNULL = 15;
    private const int CONTINUES_COLLATE = 16;

    /**
     * The token kinds that carry an expression on past a settled operand.
     * Anything absent is a binary operator or the end of the expression,
     * and every token in a statement passes through here, so the choice
     * is one lookup rather than a walk down seventeen comparisons.
     *
     * @var array<string, int>
     */
    private const array CONTINUES = [
        TokenKind::RightParen->value => self::CONTINUES_CLOSE,
        TokenKind::Comma->value => self::CONTINUES_COMMA,
        TokenKind::And->value => self::CONTINUES_AND,
        TokenKind::In->value => self::CONTINUES_IN,
        TokenKind::Order->value => self::CONTINUES_ORDER,
        TokenKind::Is->value => self::CONTINUES_IS,
        TokenKind::Not->value => self::CONTINUES_NOT,
        TokenKind::Between->value => self::CONTINUES_BETWEEN,
        TokenKind::Like->value => self::CONTINUES_LIKE,
        TokenKind::Glob->value => self::CONTINUES_GLOB,
        TokenKind::Regexp->value => self::CONTINUES_REGEXP,
        TokenKind::Match->value => self::CONTINUES_MATCH,
        TokenKind::Escape->value => self::CONTINUES_ESCAPE,
        TokenKind::Isnull->value => self::CONTINUES_ISNULL,
        TokenKind::Notnull->value => self::CONTINUES_NOTNULL,
        TokenKind::Collate->value => self::CONTINUES_COLLATE,
    ];

    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $continues = self::CONTINUES[$token->kind->value] ?? null;

        if ($continues === null) {
            return $this->binaryOrEnd($token);
        }

        return match ($continues) {
            self::CONTINUES_CLOSE => $this->close($token),
            self::CONTINUES_COMMA => $this->comma($token),
            self::CONTINUES_AND => $this->and($token),
            self::CONTINUES_IN => $this->in($token, false),
            self::CONTINUES_ORDER => $this->order($token),
            self::CONTINUES_IS => new ExpressionIs(
                $this->stack,
                $this->host,
                $token->end,
            ),
            self::CONTINUES_NOT => new ExpressionNot(
                $this->stack,
                $this->host,
                $token->end,
            ),
            self::CONTINUES_BETWEEN => $this->between($token, false),
            self::CONTINUES_LIKE => $this->like(LikeOp::Like, $token, false),
            self::CONTINUES_GLOB => $this->like(LikeOp::Glob, $token, false),
            self::CONTINUES_REGEXP => $this->like(
                LikeOp::Regexp,
                $token,
                false,
            ),
            self::CONTINUES_MATCH => $this->like(LikeOp::Match, $token, false),
            self::CONTINUES_ESCAPE => $this->escape($token),
            self::CONTINUES_ISNULL => $this->postfix(IsMode::IsNull, $token),
            self::CONTINUES_NOTNULL => $this->postfix(IsMode::NotNull, $token),
            default => new ExpressionCollate(
                $this->stack,
                $this->host,
                $token->end,
            ),
        };
    }

    private function binaryOrEnd(Token $token): StateInterface
    {
        $operator = self::BINARY_OPERATORS[$token->kind->value] ?? null;

        $binary = $operator === null
            ? self::pointerOperator($token)
            : new PendingBinary($operator, $operator->precedence());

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
        $frame = $this->stack->currentFrame();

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
        $frame = $this->stack->currentFrame();

        if ($frame === null) {
            return $this->finish()->next($token);
        }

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
        $frame = $this->stack->currentFrame();

        if ($frame === null) {
            return $this->finish()->next($token);
        }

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

    private static function pointerOperator(Token $token): ?PendingBinary
    {
        if ($token->kind !== TokenKind::Pointer) {
            return null;
        }

        $operator = $token->text === BinaryOperator::ArrowArrow->value
            ? BinaryOperator::ArrowArrow
            : BinaryOperator::Arrow;

        return new PendingBinary($operator, $operator->precedence());
    }
}
