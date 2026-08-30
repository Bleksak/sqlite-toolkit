<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum LikeOp: string
{
    case Like = 'like';
    case Glob = 'glob';
    case Regexp = 'regexp';
    case Match = 'match';
}
