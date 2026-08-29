<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionOperator implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $end,
    ) {}

    private static ?self $reused = null;

    /**
     * One of these is live at a time - the machine holds a single state
     * and this is the one it spends most of its tokens in - so it is
     * built once and handed back with new fields. It is kept here rather
     * than on the stack because the state holds the stack, and a cycle
     * costs the collector more than the allocation ever cost.
     */
    public static function of(ExpressionStack $stack, int $end): self
    {
        $state = self::$reused;

        if ($state === null) {
            return self::$reused = new self($stack, $end);
        }

        $state->stack = $stack;
        $state->end = $end;

        return $state;
    }

    /** Drops the stack this was last used with, and the AST behind it. */
    public static function release(): void
    {
        self::$reused = null;
    }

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match (self::CONTINUES[$kind] ?? 0) {
            self::CONTINUES_CLOSE => $this->close($kind, $text, $start, $end),
            self::CONTINUES_COMMA => $this->comma($kind, $text, $start, $end),
            self::CONTINUES_AND => $this->and($kind, $text, $start, $end),
            self::CONTINUES_IN => $this->in($kind, $text, $start, $end, false),
            self::CONTINUES_ORDER => $this->order($kind, $text, $start, $end),
            self::CONTINUES_IS => new ExpressionIs($this->stack, $end),
            self::CONTINUES_NOT => new ExpressionNot($this->stack, $end),
            self::CONTINUES_BETWEEN => $this->between(
                $kind,
                $text,
                $start,
                $end,
                false,
            ),
            self::CONTINUES_LIKE => $this->like(
                LikeOp::Like,
                $kind,
                $text,
                $start,
                $end,
                false,
            ),
            self::CONTINUES_GLOB => $this->like(
                LikeOp::Glob,
                $kind,
                $text,
                $start,
                $end,
                false,
            ),
            self::CONTINUES_REGEXP => $this->like(
                LikeOp::Regexp,
                $kind,
                $text,
                $start,
                $end,
                false,
            ),
            self::CONTINUES_MATCH => $this->like(
                LikeOp::Match,
                $kind,
                $text,
                $start,
                $end,
                false,
            ),
            self::CONTINUES_ESCAPE => $this->escape($kind, $text, $start, $end),
            self::CONTINUES_ISNULL => $this->postfix(
                IsMode::IsNull,
                $kind,
                $text,
                $start,
                $end,
            ),
            self::CONTINUES_NOTNULL => $this->postfix(
                IsMode::NotNull,
                $kind,
                $text,
                $start,
                $end,
            ),
            self::CONTINUES_COLLATE => new ExpressionCollate(
                $this->stack,
                $end,
            ),
            default => $this->binaryOrEnd($kind, $text, $start, $end),
        };
    }

    private function binaryOrEnd(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $operator = self::BINARY_OPERATORS[$kind] ?? null;

        if ($operator === null && $kind === Token::KIND_POINTER) {
            $operator = $text === BinaryOperator::ArrowArrow->value
                ? BinaryOperator::ArrowArrow
                : BinaryOperator::Arrow;
        }

        if ($operator !== null) {
            $this->stack->pushOperator(
                new PendingBinary($operator, $operator->precedence()),
            );

            return ExpressionOperand::of($this->stack, $end);
        }

        if ($this->stack->frames !== []) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->finish()->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        if ($this->stack->frames !== []) {
            throw ParseError::incomplete($this->end);
        }

        return $this->finish()->build();
    }

    public function between(
        int $kind,
        string $text,
        int $start,
        int $end,
        bool $not,
    ): ExpressionOperand {
        $this->stack->pushOperator(new PendingBetween($not));

        return ExpressionOperand::of($this->stack, $end);
    }

    public function like(
        LikeOp $op,
        int $kind,
        string $text,
        int $start,
        int $end,
        bool $not,
    ): ExpressionOperand {
        $this->stack->pushOperator(new PendingLike($op, $not));

        return ExpressionOperand::of($this->stack, $end);
    }

    public function in(
        int $kind,
        string $text,
        int $start,
        int $end,
        bool $not,
    ): ExpressionIn {
        return new ExpressionIn(
            $this->stack,
            $end,
            $this->stack->takeLeftOperand(),
            $not,
        );
    }

    public function postfix(
        IsMode $mode,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): self {
        $this->stack->pushPostfixIs($mode, $end);

        return new self($this->stack, $end);
    }

    private function finish(): StateInterface
    {
        return $this->stack->host->complete($this->stack->finish());
    }

    private function and(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $this->stack->pushAnd();

        return ExpressionOperand::of($this->stack, $end);
    }

    private function escape(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ExpressionOperand {
        if (!$this->stack->pushEscape()) {
            throw ParseError::unexpected($text, $start);
        }

        return ExpressionOperand::of($this->stack, $end);
    }

    private function order(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $frame = $this->stack->frames[\count($this->stack->frames) - 1] ?? null;

        if (!$frame instanceof CallFrame) {
            return $this->finish()->next($kind, $text, $start, $end);
        }

        $this->stack->separateItem();

        return new ExpressionCallOrder($this->stack, $frame, $end);
    }

    private function comma(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $frame = $this->stack->frames[\count($this->stack->frames) - 1] ?? null;

        if ($frame === null) {
            return $this->finish()->next($kind, $text, $start, $end);
        }

        if (
            $frame instanceof CallFrame
            && $frame->call->distinct === Distinct::Distinct
        ) {
            throw ParseError::unexpected($text, $start);
        }

        $this->stack->separateItem();

        return ExpressionOperand::of($this->stack, $end);
    }

    private function close(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $frame = $this->stack->frames[\count($this->stack->frames) - 1] ?? null;

        if ($frame === null) {
            return $this->finish()->next($kind, $text, $start, $end);
        }

        if ($frame instanceof CallFrame) {
            $this->stack->closeFrame();

            return ExpressionCall::closed(
                $this->stack,
                $frame,
                $kind,
                $text,
                $start,
                $end,
            );
        }

        $this->stack->closeFrame();

        $this->stack->operands[] = ExpressionFrameBuilder::of($frame, $end);

        return new self($this->stack, $end);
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
}
