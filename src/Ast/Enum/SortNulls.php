<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum SortNulls: string
{
    case First = 'first';
    case Last = 'last';
}
