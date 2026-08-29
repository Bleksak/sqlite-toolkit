<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;
use Bleksak\SqliteParser\Ast\Frame;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\WindowSpec;

/** @internal */
final class WindowSpecContext
{
    public ?Name $base = null;

    /** @var list<AbstractExpr> */
    public array $partitionBy = [];

    /** @var list<SortItem> */
    public array $orderBy = [];

    public ?FrameKind $frameKind = null;

    public ?FrameBound $frameStart = null;

    public ?FrameBound $frameEnd = null;

    public ?FrameExclude $exclude = null;

    public function __construct(
        public int $start,
        public ParameterNumbering $numbering,
    ) {}

    public function toWindowSpec(int $end): WindowSpec
    {
        return new WindowSpec(
            base: $this->base,
            partitionBy: $this->partitionBy,
            orderBy: $this->orderBy,
            frame: $this->toFrame($end),
            start: $this->start,
            end: $end,
        );
    }

    private function toFrame(int $end): ?Frame
    {
        $start = $this->frameStart;

        if ($start === null) {
            return null;
        }

        return new Frame(
            kind: $this->frameKind,
            start: $start,
            end: $this->frameEnd,
            exclude: $this->exclude,
            startOffset: $start->start,
            endOffset: $end,
        );
    }
}
