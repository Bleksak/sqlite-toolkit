<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum IsMode: string
{
    case Is = 'is';
    case IsNot = 'isnot';
    case IsNull = 'isnull';
    case NotNull = 'notnull';
}
