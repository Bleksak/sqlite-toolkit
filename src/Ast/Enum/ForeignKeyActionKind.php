<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum ForeignKeyActionKind: string
{
    case SetNull = 'set null';
    case SetDefault = 'set default';
    case Cascade = 'cascade';
    case Restrict = 'restrict';
    case NoAction = 'no action';
}
