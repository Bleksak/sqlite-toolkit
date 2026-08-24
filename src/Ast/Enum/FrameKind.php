<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast\Enum;

enum FrameKind: string
{
    case Groups = 'groups';
    case Range = 'range';
    case Rows = 'rows';
}
