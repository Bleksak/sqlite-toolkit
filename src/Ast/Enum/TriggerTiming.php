<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum TriggerTiming: string
{
    case Before = 'before';
    case After = 'after';
    case InsteadOf = 'instead of';
}
