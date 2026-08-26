<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class InSelect extends AbstractAstNode implements InRhsInterface
{
    public function __construct(
        public Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->parens($this->part($this->select, $indent), $indent);
    }
}
