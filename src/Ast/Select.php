<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Select extends AbstractAstNode implements
    StatementInterface
{
    /** @param list<Cte> $ctes from WITH */
    public function __construct(
        public array $ctes,
        public bool $recursive,
        public SelectOpInterface $body,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /** @param list<Cte> $ctes */
    public static function create(
        SelectOpInterface $body,
        array $ctes = [],
        bool $recursive = false,
    ): self {
        return new self(
            body: $body,
            ctes: $ctes,
            recursive: $recursive,
            start: 0,
            end: 0,
        );
    }

    /** @return list<SelectItem> */
    public function columns(): array
    {
        return $this->body->columns();
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [];
        if ($this->ctes !== []) {
            $lines[] =
                ($this->recursive ? 'WITH RECURSIVE' : 'WITH')
                . "\n"
                . $this->indented(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->ctes,
                    )),
                    $indent,
                );
        }
        $lines[] = $this->body->toQuery($indent);

        return \implode("\n", $lines);
    }
}
