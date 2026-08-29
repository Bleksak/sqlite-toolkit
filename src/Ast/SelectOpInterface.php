<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Marker for query bodies (single, compound, values).
 */
interface SelectOpInterface
{
    public function toQuery(string $indent = '    '): string;

    /**
     * The result columns this body produces, in the order written.
     *
     * A compound answers with the columns of its first arm, which is
     * where SQLite takes the result's shape from; a VALUES body has no
     * column expressions at all and answers with nothing.
     *
     * @return list<SelectItem>
     */
    public function columns(): array;
}
