<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum FrameBoundKind: string
{
    case CurrentRow = 'current row';
    case ExprFollowing = 'expr following';
    case ExprPreceding = 'expr preceding';
    case UnboundedFollowing = 'unbounded following';
    case UnboundedPreceding = 'unbounded preceding';
}
