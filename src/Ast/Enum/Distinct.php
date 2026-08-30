<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum Distinct: string
{
    case None = 'none';
    case All = 'all';
    case Distinct = 'distinct';
}
