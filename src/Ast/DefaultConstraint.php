<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * DEFAULT constraint. A bare word became a StringLiteral (true/false
 * became IntegerLiteral 1/0).
 */
final readonly class DefaultConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public AbstractExpr $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(string|int|float|AbstractExpr $value): self
    {
        return new self(value: Coerce::expr($value), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        // Parenthesized: DEFAULT 1 + 1 would re-parse as (DEFAULT 1) + 1.
        return 'DEFAULT '
        . $this->parens($this->part($this->value, $indent), $indent);
    }
}
