<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Where an expression is: waiting for an operand, holding a settled one,
 * or part way through a dotted name.
 *
 * These were three classes, and moving between them - which is what an
 * expression does on almost every token it reads - meant building the
 * next one and calling into it. They are one class with a mode now, so
 * `a` to `a.b` to `a.b = 1` is a field written rather than two objects
 * built and two calls made. Nine tenths of the tokens in a statement
 * reach this state, so that is most of the parser's work.
 */
final class ExpressionState implements StateInterface
{
    /** Waiting for an operand. */
    private const int MODE_OPERAND = 0;

    /** An operand is settled; an operator may follow. */
    private const int MODE_OPERATOR = 1;

    /** A name has been read and may still grow a dot or a paren. */
    private const int MODE_NAME = 2;

    /** database, table, column - the deepest a name goes. */
    private const int MAX_PARTS = 3;

    /** @param list<Name> $parts the dotted name read so far */
    private function __construct(
        public ExpressionStack $stack,
        public int $end,
        private int $mode,
        private array $parts = [],
        private bool $afterDot = false,
    ) {}

    private static ?self $reused = null;

    /**
     * One expression is in one state at a time, so this is built once
     * and handed back with new fields. It is a static rather than a
     * field on the stack because the state holds the stack, and a cycle
     * costs the collector more than the allocation ever cost.
     */
    public static function operand(ExpressionStack $stack, int $end): self
    {
        $state = self::$reused;

        if ($state === null) {
            return self::$reused = new self($stack, $end, self::MODE_OPERAND);
        }

        $state->stack = $stack;
        $state->end = $end;
        $state->mode = self::MODE_OPERAND;

        return $state;
    }

    public static function operator(ExpressionStack $stack, int $end): self
    {
        $state = self::$reused;

        if ($state === null) {
            return self::$reused = new self($stack, $end, self::MODE_OPERATOR);
        }

        $state->stack = $stack;
        $state->end = $end;
        $state->mode = self::MODE_OPERATOR;

        return $state;
    }

    /** Drops the stack this was last used with, and the AST behind it. */
    public static function release(): void
    {
        self::$reused = null;
    }

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($this->mode) {
            self::MODE_OPERATOR => $this->settled($kind, $text, $start, $end),
            self::MODE_OPERAND => $this->wanted($kind, $text, $start, $end),
            default => $this->named($kind, $text, $start, $end),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        if ($this->mode === self::MODE_NAME) {
            if ($this->afterDot) {
                throw ParseError::incomplete($this->end);
            }

            $this->pushName();
            $this->mode = self::MODE_OPERATOR;
        }

        if ($this->mode === self::MODE_OPERAND || $this->stack->frames !== []) {
            throw ParseError::incomplete($this->end);
        }

        return $this->stack->host->complete($this->stack->finish())->build();
    }

    // ---- waiting for an operand ------------------------------------

    private const int OPENS_NAME = 1;
    private const int OPENS_PREFIX_MINUS = 2;
    private const int OPENS_PREFIX_PLUS = 3;
    private const int OPENS_PREFIX_BIT_NOT = 4;
    private const int OPENS_PREFIX_NOT = 5;
    private const int OPENS_GROUP = 6;
    private const int OPENS_STAR = 7;
    private const int OPENS_EXISTS = 8;
    private const int OPENS_SUBQUERY = 9;
    private const int OPENS_CAST = 10;
    private const int OPENS_CASE = 11;

    /** @var array<Token::KIND_*, int> */
    private const array OPENS = [
        Token::KIND_IDENTIFIER => self::OPENS_NAME,
        Token::KIND_MINUS => self::OPENS_PREFIX_MINUS,
        Token::KIND_PLUS => self::OPENS_PREFIX_PLUS,
        Token::KIND_BIT_NOT => self::OPENS_PREFIX_BIT_NOT,
        Token::KIND_NOT => self::OPENS_PREFIX_NOT,
        Token::KIND_LEFT_PAREN => self::OPENS_GROUP,
        Token::KIND_STAR => self::OPENS_STAR,
        Token::KIND_EXISTS => self::OPENS_EXISTS,
        Token::KIND_SELECT => self::OPENS_SUBQUERY,
        Token::KIND_CAST => self::OPENS_CAST,
        Token::KIND_CASE => self::OPENS_CASE,
    ];

    private function wanted(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match (self::OPENS[$kind] ?? 0) {
            self::OPENS_NAME => $this->name($kind, $text, $start, $end),
            self::OPENS_PREFIX_MINUS => $this->prefix(
                UnaryOperator::Minus,
                $start,
                $end,
            ),
            self::OPENS_PREFIX_PLUS => $this->prefix(
                UnaryOperator::Plus,
                $start,
                $end,
            ),
            self::OPENS_PREFIX_BIT_NOT => $this->prefix(
                UnaryOperator::BitNot,
                $start,
                $end,
            ),
            self::OPENS_PREFIX_NOT => $this->prefix(
                UnaryOperator::Not,
                $start,
                $end,
            ),
            self::OPENS_GROUP => $this->open($start, $end),
            self::OPENS_STAR => $this->star($text, $start, $end),
            self::OPENS_EXISTS => new ExpressionExists(
                $this->stack,
                $start,
                $end,
            ),
            self::OPENS_SUBQUERY => NestedSelect::begin(
                new ExpressionSubqueryHost($this->stack),
                $this->stack->numbering,
            )->next($kind, $text, $start, $end),
            self::OPENS_CAST => new ExpressionCast($this->stack, $start, $end),
            self::OPENS_CASE => new ExpressionCase(
                $this->stack,
                new CaseContext($start),
            ),
            default => $this->term($kind, $text, $start, $end),
        };
    }

    private function term(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (ExpressionTerm::KINDS[$kind] ?? false) {
            $this->stack->operands[] = ExpressionTerm::of(
                $kind,
                $text,
                $start,
                $end,
                $this->stack->numbering,
            );
            $this->mode = self::MODE_OPERATOR;
            $this->end = $end;

            return $this;
        }

        if (!Token::isExpressionName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->name($kind, $text, $start, $end);
    }

    private function name(int $kind, string $text, int $start, int $end): self
    {
        $this->parts = [ExpressionPath::name($kind, $text, $start, $end)];
        $this->afterDot = false;
        $this->mode = self::MODE_NAME;
        $this->end = $end;

        return $this;
    }

    private function prefix(UnaryOperator $op, int $start, int $end): self
    {
        $this->stack->pushPrefix(new PendingUnary($op, $start));
        $this->end = $end;

        return $this;
    }

    private function open(int $start, int $end): self
    {
        $this->stack->openFrame($start);
        $this->end = $end;

        return $this;
    }

    private function star(string $text, int $start, int $end): StateInterface
    {
        if (
            !$this->stack->host instanceof StarHostInterface
            || !$this->stack->atStart()
        ) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->stack->host->star($start, $end);
    }

    // ---- part way through a name -----------------------------------

    private function named(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($this->afterDot) {
            return $this->part($kind, $text, $start, $end);
        }

        if ($kind === Token::KIND_LEFT_PAREN && \count($this->parts) === 1) {
            return new ExpressionCallOpen(
                $this->stack,
                $this->stack->openCallFrame(
                    $start,
                    new CallContext($this->parts[0]),
                ),
                $end,
            );
        }

        if (
            $kind === Token::KIND_DOT
            && \count($this->parts) < self::MAX_PARTS
        ) {
            $this->afterDot = true;
            $this->end = $end;

            return $this;
        }

        $this->pushName();
        $this->mode = self::MODE_OPERATOR;

        return $this->settled($kind, $text, $start, $end);
    }

    /** The name, or the star, on the far side of a dot. */
    private function part(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_STAR && \count($this->parts) === 1) {
            if (
                !$this->stack->host instanceof StarHostInterface
                || !$this->stack->atStart()
            ) {
                throw ParseError::unexpected($text, $start);
            }

            return $this->stack->host->qualifiedStar($this->parts[0], $end);
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        $this->parts[] = ExpressionPath::name($kind, $text, $start, $end);
        $this->afterDot = false;
        $this->end = $end;

        return $this;
    }

    private function pushName(): void
    {
        $parts = $this->parts;

        $this->stack->operands[] = \count($parts) === 1
            ? $parts[0]
            : ExpressionPath::path(...$parts);
    }

    // ---- an operand is settled -------------------------------------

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

    /** @var array<Token::KIND_*, int> */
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

    private function settled(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match (self::CONTINUES[$kind] ?? 0) {
            self::CONTINUES_CLOSE => $this->close($kind, $text, $start, $end),
            self::CONTINUES_COMMA => $this->comma($kind, $text, $start, $end),
            self::CONTINUES_AND => $this->and($end),
            self::CONTINUES_IN => $this->in($end, false),
            self::CONTINUES_ORDER => $this->order($kind, $text, $start, $end),
            self::CONTINUES_IS => new ExpressionIs($this->stack, $end),
            self::CONTINUES_NOT => new ExpressionNot($this->stack, $end),
            self::CONTINUES_BETWEEN => $this->between($end, false),
            self::CONTINUES_LIKE => $this->like(LikeOp::Like, $end, false),
            self::CONTINUES_GLOB => $this->like(LikeOp::Glob, $end, false),
            self::CONTINUES_REGEXP => $this->like(LikeOp::Regexp, $end, false),
            self::CONTINUES_MATCH => $this->like(LikeOp::Match, $end, false),
            self::CONTINUES_ESCAPE => $this->escape($text, $start, $end),
            self::CONTINUES_ISNULL => $this->postfix(IsMode::IsNull, $end),
            self::CONTINUES_NOTNULL => $this->postfix(IsMode::NotNull, $end),
            self::CONTINUES_COLLATE => new ExpressionCollate(
                $this->stack,
                $end,
            ),
            default => $this->binaryOrEnd($kind, $text, $start, $end),
        };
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
            $this->mode = self::MODE_OPERAND;
            $this->end = $end;

            return $this;
        }

        if ($this->stack->frames !== []) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->stack
            ->host
            ->complete($this->stack->finish())
            ->next($kind, $text, $start, $end);
    }

    /** Reached from ExpressionNot for the negated forms. */
    public function between(int $end, bool $not): self
    {
        $this->stack->pushOperator(new PendingBetween($not));
        $this->mode = self::MODE_OPERAND;
        $this->end = $end;

        return $this;
    }

    public function like(LikeOp $op, int $end, bool $not): self
    {
        $this->stack->pushOperator(new PendingLike($op, $not));
        $this->mode = self::MODE_OPERAND;
        $this->end = $end;

        return $this;
    }

    public function in(int $end, bool $not): ExpressionIn
    {
        return new ExpressionIn(
            $this->stack,
            $end,
            $this->stack->takeLeftOperand(),
            $not,
        );
    }

    public function postfix(IsMode $mode, int $end): self
    {
        $this->stack->pushPostfixIs($mode, $end);
        $this->mode = self::MODE_OPERATOR;
        $this->end = $end;

        return $this;
    }

    private function and(int $end): self
    {
        $this->stack->pushAnd();
        $this->mode = self::MODE_OPERAND;
        $this->end = $end;

        return $this;
    }

    private function escape(string $text, int $start, int $end): self
    {
        if (!$this->stack->pushEscape()) {
            throw ParseError::unexpected($text, $start);
        }

        $this->mode = self::MODE_OPERAND;
        $this->end = $end;

        return $this;
    }

    private function order(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $frames = $this->stack->frames;
        $frame = $frames[\count($frames) - 1] ?? null;

        if (!$frame instanceof CallFrame) {
            return $this->stack
                ->host
                ->complete($this->stack->finish())
                ->next($kind, $text, $start, $end);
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
        $frames = $this->stack->frames;
        $frame = $frames[\count($frames) - 1] ?? null;

        if ($frame === null) {
            return $this->stack
                ->host
                ->complete($this->stack->finish())
                ->next($kind, $text, $start, $end);
        }

        if (
            $frame instanceof CallFrame
            && $frame->call->distinct === Distinct::Distinct
        ) {
            throw ParseError::unexpected($text, $start);
        }

        $this->stack->separateItem();
        $this->mode = self::MODE_OPERAND;
        $this->end = $end;

        return $this;
    }

    private function close(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $frames = $this->stack->frames;
        $frame = $frames[\count($frames) - 1] ?? null;

        if ($frame === null) {
            return $this->stack
                ->host
                ->complete($this->stack->finish())
                ->next($kind, $text, $start, $end);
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
        $this->mode = self::MODE_OPERATOR;
        $this->end = $end;

        return $this;
    }
}
