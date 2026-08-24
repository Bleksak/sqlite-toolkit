<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

enum SortOrder: string
{
    case Asc = 'asc';
    case Desc = 'desc';
}
