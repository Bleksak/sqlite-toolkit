<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum BeginMode: string
{
    case Deferred = 'deferred';
    case Immediate = 'immediate';
    case Exclusive = 'exclusive';
}
