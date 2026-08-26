<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DropConstraintAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'DROP CONSTRAINT'
        . "\n"
        . $this->indented($this->name->toQuery($indent), $indent);
    }
}
