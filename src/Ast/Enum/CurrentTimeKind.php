<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum CurrentTimeKind: string
{
    case Date = 'date';
    case Time = 'time';
    case Timestamp = 'timestamp';
}
