<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\ValuesSource;

final readonly class InsertValuesHost implements ValuesRowsHostInterface
{
    public function __construct(
        public InsertContext $context,
    ) {}

    #[\Override]
    public function completeValuesRows(
        array $rows,
        int $start,
        int $end,
    ): StateInterface {
        $this->context->source = new ValuesSource(
            rows: $rows,
            start: $start,
            end: $end,
        );

        return new InsertSourceComplete($this->context, $end);
    }
}
