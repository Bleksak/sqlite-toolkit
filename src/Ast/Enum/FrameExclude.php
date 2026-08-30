<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum FrameExclude: string
{
    case CurrentRow = 'current row';
    case Group = 'group';
    case NoOthers = 'no others';
    case Ties = 'ties';
}
