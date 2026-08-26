<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class SetItem extends AbstractAstNode
{
    /**
     * @param list<Name> $columns
     */
    public function __construct(
        public array $columns,
        public AbstractExpr $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $columns = \count($this->columns) > 1
            ? '(' . $f->inlineList($this->columns) . ')'
            : $this->columns[0]->render($f);

        return $f->inline($columns, '=', $this->value);
    }
}
