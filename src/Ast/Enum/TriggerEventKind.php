<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast\Enum;

enum TriggerEventKind: string
{
    case Insert = 'insert';
    case Delete = 'delete';
    case Update = 'update';
}
