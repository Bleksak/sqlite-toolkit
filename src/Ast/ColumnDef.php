<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class ColumnDef extends AbstractAstNode
{
    /**
     * @param list<ColumnConstraintInterface> $constraints
     */
    public function __construct(
        public Name $name,
        public TypeName $type,
        public array $constraints,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline($this->name, $this->type, ...\array_map(
            static fn(ColumnConstraintInterface $constraint): string => $constraint->render(
                $f,
            ),
            $this->constraints,
        ));
    }
}
