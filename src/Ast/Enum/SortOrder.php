<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum SortOrder: string
{
    case Asc = 'asc';
    case Desc = 'desc';
}
