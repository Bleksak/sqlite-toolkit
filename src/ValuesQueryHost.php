<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Values;

/** @internal */
final readonly class ValuesQueryHost implements ValuesRowsHostInterface
{
    public function __construct(
        public ParameterNumbering $numbering,
        public ?CompoundContext $compound = null,
        public ?SelectHostInterface $host = null,
    ) {}

    #[\Override]
    public function completeValuesRows(
        array $rows,
        int $start,
        int $end,
    ): StateInterface {
        return new ValuesQueryComplete(
            new Values(rows: $rows, start: $start, end: $end),
            $this->numbering,
            $end,
            $this->compound,
            $this->host,
        );
    }

    public static function begin(
        ParameterNumbering $numbering,
        int $start,
        int $end,
        ?CompoundContext $compound = null,
        ?SelectHostInterface $host = null,
    ): ValuesStart {
        return new ValuesStart(
            new self($numbering, $compound, $host),
            $numbering,
            $start,
            $end,
        );
    }
}
