<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives a column-level REFERENCES clause.
 *
 * @internal
 */
final readonly class ColumnReferencesHost implements ReferencesHostInterface
{
    public function __construct(
        /** Where the finished column goes. */
        public ColumnDefHostInterface $host,
        /** The column being read. */
        public ColumnDefContext $column,
    ) {}

    #[\Override]
    public function completeReferences(
        ForeignKeyContext $key,
        int $end,
    ): StateInterface {
        $this->column->add($key->toColumnConstraint($end));

        return new ColumnConstraints($this->host, $this->column, $end);
    }
}
