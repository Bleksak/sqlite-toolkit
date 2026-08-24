<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast\Enum;

enum FrameExclude: string
{
    case CurrentRow = 'current row';
    case Group = 'group';
    case NoOthers = 'no others';
    case Ties = 'ties';
}
