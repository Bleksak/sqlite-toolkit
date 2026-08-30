<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum DropKind: string
{
    case Table = 'table';
    case Index = 'index';
    case View = 'view';
    case Trigger = 'trigger';
}
