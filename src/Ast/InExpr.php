<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class InExpr extends AbstractExpr
{
    public function __construct(
        /** may be a Vector */
        public AbstractExpr $expr,
        public InRhsInterface $rhs,
        public bool $not,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        string|int|float|AbstractExpr $expr,
        InRhsInterface $rhs,
        bool $not = false,
    ): self {
        return new self(
            expr: Coerce::expr($expr),
            rhs: $rhs,
            not: $not,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function precedence(): Precedence
    {
        return Precedence::Equality;
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->operand($this->expr, $indent),
                $this->part($this->not ? 'NOT' : '', $indent),
                $this->part('IN', $indent),
                $this->part($this->rhs->toQuery($indent), $indent),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
