<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum UnaryOperator: string
{
    case Not = 'not';
    case Plus = '+';
    case Minus = '-';
    case BitNot = '~';
}
