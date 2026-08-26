<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class FromTerm extends AbstractAstNode
{
    public function __construct(
        public FromSource $source,
        public ?Name $alias,
        public ?IndexHint $indexHint,
        public ?Join $join,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part($this->source, $indent),
                $this->part(
                    $this->alias === null
                        ? ''
                        : 'AS ' . $this->alias->toQuery($indent),
                    $indent,
                ),
                $this->part($this->indexHint, $indent),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
