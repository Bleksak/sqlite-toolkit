<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionOperand implements StateInterface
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

    /**
     * What each token kind opens an operand with. Matching a kind against
     * constants from another class costs one comparison per arm, because
     * the compiler cannot fold them; a lookup here and a match over the
     * branches above, which it can fold, is a jump table. Term kinds are
     * not in here - they are their own set, asked for in operand().
     *
     * @var array<Token::KIND_*, int>
     */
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

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match (self::OPENS[$kind] ?? 0) {
            self::OPENS_NAME => ExpressionName::of(
                $this->stack,
                [ExpressionPath::name($kind, $text, $start, $end)],
                $end,
            ),
            self::OPENS_PREFIX_MINUS => $this->prefix(
                UnaryOperator::Minus,
                $kind,
                $text,
                $start,
                $end,
            ),
            self::OPENS_PREFIX_PLUS => $this->prefix(
                UnaryOperator::Plus,
                $kind,
                $text,
                $start,
                $end,
            ),
            self::OPENS_PREFIX_BIT_NOT => $this->prefix(
                UnaryOperator::BitNot,
                $kind,
                $text,
                $start,
                $end,
            ),
            self::OPENS_PREFIX_NOT => $this->prefix(
                UnaryOperator::Not,
                $kind,
                $text,
                $start,
                $end,
            ),
            self::OPENS_GROUP => $this->open($kind, $text, $start, $end),
            self::OPENS_STAR => $this->star($kind, $text, $start, $end),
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
            default => $this->operand($kind, $text, $start, $end),
        };
    }

    private function operand(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (ExpressionTerm::KINDS[$kind] ?? false) {
            return $this->term($kind, $text, $start, $end);
        }

        return (
            Token::isExpressionName($kind)
                ? ExpressionName::of(
                    $this->stack,
                    [ExpressionPath::name($kind, $text, $start, $end)],
                    $end,
                )
                : throw ParseError::unexpected($text, $start)
        );
    }

    private function term(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ExpressionOperator {
        $this->stack->operands[] = ExpressionTerm::of(
            $kind,
            $text,
            $start,
            $end,
            $this->stack->numbering,
        );

        return ExpressionOperator::of($this->stack, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function prefix(
        UnaryOperator $op,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): self {
        $this->stack->pushPrefix(new PendingUnary($op, $start));

        return new self($this->stack, $end);
    }

    private function star(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (
            !$this->stack->host instanceof StarHostInterface
            || !$this->stack->atStart()
        ) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->stack->host->star($start, $end);
    }

    private function open(int $kind, string $text, int $start, int $end): self
    {
        $this->stack->openFrame($start);

        return new self($this->stack, $end);
    }
}
