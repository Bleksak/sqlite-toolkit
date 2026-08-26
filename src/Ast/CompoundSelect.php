<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class CompoundSelect extends AbstractAstNode implements
    SelectOpInterface
{
    /**
     * @param list<CompoundTerm> $terms
     */
    public function __construct(
        public SelectOpInterface $first,
        public array $terms,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $lines = [$this->first->render($f)];
        foreach ($this->terms as $term) {
            $lines[] =
                \strtoupper($term->op->value)
                . "\n"
                . $term->select->render($f);
        }

        return \implode("\n", $lines);
    }
}
