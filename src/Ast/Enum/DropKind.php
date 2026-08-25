<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast\Enum;

enum DropKind: string
{
    case Table = 'table';
    case Index = 'index';
    case View = 'view';
    case Trigger = 'trigger';
}
