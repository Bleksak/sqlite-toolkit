<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Values;

/**
 * Receives VALUES rows that are a query body of their own: a
 * standalone VALUES statement, or one term of a compound chain.
 *
 * @internal
 */
final readonly class ValuesQueryHost implements ValuesRowsHostInterface
{
    public function __construct(
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The compound chain this body is a term of, if any. */
        public ?CompoundContext $compound = null,
        /** Where the finished query goes when it is nested. */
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

    /** Begins a VALUES body, the VALUES keyword consumed. */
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
