<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast\Enum;

enum CompoundOp: string
{
    case Union = 'union';
    case UnionAll = 'union all';
    case Except = 'except';
    case Intersect = 'intersect';
}
