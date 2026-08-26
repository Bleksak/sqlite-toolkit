<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class ValuesSource extends AbstractAstNode implements
    InsertSourceInterface
{
    /**
     * @param list<list<AbstractExpr>> $rows
     */
    public function __construct(
        public array $rows,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $lines = [];
        foreach ($this->rows as $row) {
            $lines[] = $f->parens($f->inlineList($row));
        }

        return 'VALUES' . "\n" . $f->block(\implode(",\n", $lines));
    }
}
