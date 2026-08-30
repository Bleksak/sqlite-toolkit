<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

/** @api */
interface SelectOpInterface
{
    public function toQuery(string $indent = '    '): string;

    /** @return list<SelectItem> */
    public function columns(): array;
}
