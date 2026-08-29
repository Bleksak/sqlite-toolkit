<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionOperator implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $end,
    ) {}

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
     * The token kinds that carry an expression on past a settled operand,
     * and the branch each takes. Every token in a statement reaches this
     * state, and matching a kind against constants from another class
     * costs one comparison per arm because the compiler cannot fold them.
     * A lookup here and a match over the branches above, which it can
     * fold, is a jump table instead.
     *
     * @var array<Token::KIND_*, int>
     */
    private const array CONTINUES = [
        Token::KIND_RIGHT_PAREN => self::CONTINUES_CLOSE,
        Token::KIND_COMMA => self::CONTINUES_COMMA,
        Token::KIND_AND => self::CONTINUES_AND,
        Token::KIND_IN => self::CONTINUES_IN,
        Token::KIND_ORDER => self::CONTINUES_ORDER,
        Token::KIND_IS => self::CONTINUES_IS,
        Token::KIND_NOT => self::CONTINUES_NOT,
        Token::KIND_BETWEEN => self::CONTINUES_BETWEEN,
        Token::KIND_LIKE => self::CONTINUES_LIKE,
        Token::KIND_GLOB => self::CONTINUES_GLOB,
        Token::KIND_REGEXP => self::CONTINUES_REGEXP,
        Token::KIND_MATCH => self::CONTINUES_MATCH,
        Token::KIND_ESCAPE => self::CONTINUES_ESCAPE,
        Token::KIND_ISNULL => self::CONTINUES_ISNULL,
        Token::KIND_NOTNULL => self::CONTINUES_NOTNULL,
        Token::KIND_COLLATE => self::CONTINUES_COLLATE,
    ];

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match (self::CONTINUES[$token->kind] ?? 0) {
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
            self::CONTINUES_COLLATE => new ExpressionCollate(
                $this->stack,
                $this->host,
                $token->end,
            ),
            default => $this->binaryOrEnd($token),
        };
    }

    private function binaryOrEnd(Token $token): StateInterface
    {
        $operator = self::BINARY_OPERATORS[$token->kind] ?? null;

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

    /** @var array<Token::KIND_*, BinaryOperator> */
    private const array BINARY_OPERATORS = [
        Token::KIND_OR => BinaryOperator::Or,
        Token::KIND_EQUAL => BinaryOperator::Equal,
        Token::KIND_NOT_EQUAL => BinaryOperator::NotEqual,
        Token::KIND_LESS_THAN => BinaryOperator::Less,
        Token::KIND_LESS_EQUAL => BinaryOperator::LessEqual,
        Token::KIND_GREATER_THAN => BinaryOperator::Greater,
        Token::KIND_GREATER_EQUAL => BinaryOperator::GreaterEqual,
        Token::KIND_BIT_AND => BinaryOperator::BitAnd,
        Token::KIND_BIT_OR => BinaryOperator::BitOr,
        Token::KIND_LEFT_SHIFT => BinaryOperator::ShiftLeft,
        Token::KIND_RIGHT_SHIFT => BinaryOperator::ShiftRight,
        Token::KIND_PLUS => BinaryOperator::Plus,
        Token::KIND_MINUS => BinaryOperator::Minus,
        Token::KIND_STAR => BinaryOperator::Multiply,
        Token::KIND_SLASH => BinaryOperator::Divide,
        Token::KIND_PERCENT => BinaryOperator::Modulo,
        Token::KIND_CONCAT => BinaryOperator::Concat,
    ];

    private static function pointerOperator(Token $token): ?PendingBinary
    {
        if ($token->kind !== Token::KIND_POINTER) {
            return null;
        }

        $operator = $token->text === BinaryOperator::ArrowArrow->value
            ? BinaryOperator::ArrowArrow
            : BinaryOperator::Arrow;

        return new PendingBinary($operator, $operator->precedence());
    }
}
