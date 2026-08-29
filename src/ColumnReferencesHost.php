<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class ColumnReferencesHost implements ReferencesHostInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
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
