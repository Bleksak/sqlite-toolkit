<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * Case expression (the SQLite grammar names this "Case", a reserved
 * word PHP cannot use as a class name).
 */
final readonly class CaseExpr extends AbstractExpr
{
    /**
     * @param list<When> $whens size ≥ 1
     */
    public function __construct(
        public ?AbstractExpr $operand,
        public array $whens,
        public ?AbstractExpr $elseExpr,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<When> $whens
     */
    public static function create(
        string|int|float|AbstractExpr|null $operand = null,
        array $whens = [],
        string|int|float|AbstractExpr|null $elseExpr = null,
    ): self {
        return new self(
            operand: Coerce::exprOrNull($operand),
            whens: $whens,
            elseExpr: Coerce::exprOrNull($elseExpr),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [];
        if ($this->operand !== null) {
            $lines[] = $this->part($this->operand, $indent);
        }
        foreach ($this->whens as $when) {
            $lines[] = $when->toQuery($indent);
        }
        if ($this->elseExpr !== null) {
            $lines[] = 'ELSE ' . $this->part($this->elseExpr, $indent);
        }

        return (
            'CASE'
            . "\n"
            . $this->indented(\implode("\n", $lines), $indent)
            . "\nEND"
        );
    }
}
