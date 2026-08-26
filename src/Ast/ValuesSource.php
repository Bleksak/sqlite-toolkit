<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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
    public function toQuery(string $indent = '    '): string
    {
        $lines = [];
        foreach ($this->rows as $row) {
            $lines[] = $this->parens(
                $this->part(
                    \implode(', ', \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $row,
                    )),
                    $indent,
                ),
                $indent,
            );
        }

        return 'VALUES'
        . "\n"
        . $this->indented(\implode(",\n", $lines), $indent);
    }
}
