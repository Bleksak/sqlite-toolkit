<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class WindowSpec extends AbstractAstNode
{
    /**
     * @param list<AbstractExpr> $partitionBy
     * @param list<SortItem> $orderBy
     */
    public function __construct(
        public ?Name $base,
        public array $partitionBy,
        public array $orderBy,
        public ?Frame $frame,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /**
     * @param list<string|int|float|AbstractExpr> $partitionBy
     * @param list<string|int|float|AbstractExpr|SortItem> $orderBy
     */
    public static function create(
        string|Name|null $base = null,
        array $partitionBy = [],
        array $orderBy = [],
        ?Frame $frame = null,
    ): self {
        return new self(
            base: Coerce::nameOrNull($base),
            partitionBy: Coerce::exprs($partitionBy),
            orderBy: Coerce::sortItems($orderBy),
            frame: $frame,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $parts = [];
        if ($this->base !== null) {
            $parts[] = $this->base->toQuery($indent);
        }
        if ($this->partitionBy !== []) {
            $parts[] =
                'PARTITION BY '
                . \implode(', ', \array_map(
                    static fn(AbstractAstNode $n): string => $n->toQuery(
                        $indent,
                    ),
                    $this->partitionBy,
                ));
        }
        if ($this->orderBy !== []) {
            $parts[] =
                'ORDER BY '
                . \implode(', ', \array_map(
                    static fn(AbstractAstNode $n): string => $n->toQuery(
                        $indent,
                    ),
                    $this->orderBy,
                ));
        }
        if ($this->frame !== null) {
            $frame = $this->frame;
            $kind = $frame->kind === null
                ? 'RANGE'
                : \strtoupper($frame->kind->value);
            $bounds =
                $frame->start->toQuery($indent)
                . (
                    $frame->end === null
                        ? ''
                        : ' AND ' . $frame->end->toQuery($indent)
                );
            $parts[] = $frame->end === null
                ? $kind . ' ' . $bounds
                : $kind . ' BETWEEN ' . $bounds;
            if ($frame->exclude !== null) {
                $parts[] = 'EXCLUDE ' . \strtoupper($frame->exclude->value);
            }
        }

        return \implode(' ', \array_filter(
            $parts,
            static fn(string $p): bool => $p !== '',
        ));
    }
}
