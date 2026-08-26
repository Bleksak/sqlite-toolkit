<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class DoUpdate extends AbstractAstNode implements
    UpsertActionInterface
{
    /**
     * @param list<SetItem> $sets
     */
    public function __construct(
        public array $sets,
        public ?AbstractExpr $where,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $lines = ['DO UPDATE' . "\nSET\n" . $f->block($f->list($this->sets))];
        if ($this->where !== null) {
            $lines[] = $f->clause('WHERE', $this->where);
        }

        return \implode("\n", $lines);
    }
}
