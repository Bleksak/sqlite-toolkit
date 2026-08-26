<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $parts = [];
        if ($this->base !== null) {
            $parts[] = $this->base->render($f);
        }
        if ($this->partitionBy !== []) {
            $parts[] = 'PARTITION BY ' . $f->inlineList($this->partitionBy);
        }
        if ($this->orderBy !== []) {
            $parts[] = 'ORDER BY ' . $f->inlineList($this->orderBy);
        }
        if ($this->frame !== null) {
            $frame = $this->frame;
            $kind = $frame->kind === null
                ? 'RANGE'
                : \strtoupper($frame->kind->value);
            $bounds =
                $frame->start->render($f)
                . (
                    $frame->end === null
                        ? ''
                        : ' AND ' . $frame->end->render($f)
                );
            $parts[] = $frame->end === null
                ? $kind . ' ' . $bounds
                : $kind . ' BETWEEN ' . $bounds;
            if ($frame->exclude !== null) {
                $parts[] = 'EXCLUDE ' . \strtoupper($frame->exclude->value);
            }
        }

        return $f->inline(...$parts);
    }
}
