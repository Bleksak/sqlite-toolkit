<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $lines = [];
        if ($this->operand !== null) {
            $lines[] = $f->part($this->operand);
        }
        foreach ($this->whens as $when) {
            $lines[] = $when->render($f);
        }
        if ($this->elseExpr !== null) {
            $lines[] = 'ELSE ' . $f->part($this->elseExpr);
        }

        return 'CASE' . "\n" . $f->block(\implode("\n", $lines)) . "\nEND";
    }
}
