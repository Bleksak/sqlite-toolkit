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
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|FromSource|Select $source,
        string|Name|null $alias = null,
        string|IndexHint|null $indexHint = null,
        ?Join $join = null,
    ): self {
        return new self(
            source: Coerce::fromSource($source),
            alias: Coerce::nameOrNull($alias),
            indexHint: Coerce::indexHintOrNull($indexHint),
            join: $join,
            start: 0,
            end: 0,
        );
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
