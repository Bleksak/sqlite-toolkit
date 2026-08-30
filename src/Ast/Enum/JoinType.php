<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum JoinType: string
{
    case Comma = 'comma';
    case Inner = 'inner';
    case Cross = 'cross';
    case Natural = 'natural';
    case Left = 'left';
    case Right = 'right';
    case Full = 'full';
}
