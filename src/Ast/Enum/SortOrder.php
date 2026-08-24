<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast\Enum;

enum SortOrder: string
{
    case Asc = 'asc';
    case Desc = 'desc';
}
