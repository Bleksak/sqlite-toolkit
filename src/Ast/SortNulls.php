<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

enum SortNulls: string
{
    case First = 'first';
    case Last = 'last';
}
