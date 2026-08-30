<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\IsMode;
use Bleksak\SqliteToolkit\Lexer\Token;

/**
 * Everything between IS and the operand it compares against: the NOT and
 * the DISTINCT FROM are two flags rather than a state each, because that
 * is all the four spellings differ by.
 *
 *     x IS y                x IS NOT y
 *     x IS NULL             x IS NOT NULL
 *     x IS DISTINCT FROM y  x IS NOT DISTINCT FROM y
 */
final class ExpressionIs implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $end,
        public bool $not = false,
        public bool $distinct = false,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($this->distinct) {
            if ($kind !== Token::KIND_FROM) {
                throw ParseError::unexpected($text, $start);
            }

            // DISTINCT FROM is the comparison the other way round.
            $this->stack->pushOperator(
                new PendingIs($this->not ? IsMode::Is : IsMode::IsNot),
            );

            return ExpressionState::operand($this->stack, $end);
        }

        return match ($kind) {
            Token::KIND_NULL => $this->nullTest($end),
            Token::KIND_NOT => $this->not
                ? $this->operand($kind, $text, $start, $end)
                : new self($this->stack, $end, not: true),
            Token::KIND_DISTINCT => new self(
                $this->stack,
                $end,
                $this->not,
                distinct: true,
            ),
            default => $this->operand($kind, $text, $start, $end),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function nullTest(int $end): ExpressionState
    {
        $this->stack->pushPostfixIs(
            $this->not ? IsMode::NotNull : IsMode::IsNull,
            $end,
        );

        return ExpressionState::operator($this->stack, $end);
    }

    private function operand(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $this->stack->pushOperator(
            new PendingIs($this->not ? IsMode::IsNot : IsMode::Is),
        );

        return ExpressionState::operand($this->stack, $this->end)->next(
            $kind,
            $text,
            $start,
            $end,
        );
    }
}
