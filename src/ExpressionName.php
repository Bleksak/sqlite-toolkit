<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A name that may still turn into more: `a`, `a.b`, `a.b.c`, a call if a
 * paren follows the first part, or a qualified star. The walk is the
 * parts collected so far and whether a dot has just been read, rather
 * than a state per position along it.
 */
final class ExpressionName implements StateInterface
{
    /** database, table, column - the deepest a name goes. */
    private const int MAX_PARTS = 3;

    /** @param list<Name> $parts */
    public function __construct(
        public ExpressionStack $stack,
        public array $parts,
        public int $end,
        public bool $afterDot = false,
    ) {}

    private static ?self $reused = null;

    /**
     * Reused like the two states either side of it; see
     * {@see ExpressionOperator::of()} for why it is kept here rather
     * than on the stack.
     *
     * @param list<Name> $parts
     */
    public static function of(
        ExpressionStack $stack,
        array $parts,
        int $end,
        bool $afterDot = false,
    ): self {
        $state = self::$reused;

        if ($state === null) {
            return self::$reused = new self($stack, $parts, $end, $afterDot);
        }

        $state->stack = $stack;
        $state->parts = $parts;
        $state->end = $end;
        $state->afterDot = $afterDot;

        return $state;
    }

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
            return self::of($this->stack, $this->parts, $end, afterDot: true);
        }

        return $this->settled()->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        if ($this->afterDot) {
            throw ParseError::incomplete($this->end);
        }

        return $this->settled()->build();
    }

    /** The name, or the star, on the far side of a dot. */
    private function part(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_STAR && \count($this->parts) === 1) {
            return $this->qualifiedStar($text, $start, $end);
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return self::of(
            $this->stack,
            [...$this->parts, ExpressionPath::name($kind, $text, $start, $end)],
            $end,
        );
    }

    private function qualifiedStar(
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

        return $this->stack->host->qualifiedStar($this->parts[0], $end);
    }

    private function settled(): ExpressionOperator
    {
        $parts = $this->parts;

        $this->stack->operands[] = \count($parts) === 1
            ? $parts[0]
            : ExpressionPath::path(...$parts);

        return ExpressionOperator::of($this->stack, $this->end);
    }
}
