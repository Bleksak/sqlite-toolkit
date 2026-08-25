<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast\Enum;

enum BinaryOperator: string
{
    case And = 'and';
    case Or = 'or';
    case Equal = '=';
    case NotEqual = '!=';
    case Less = '<';
    case LessEqual = '<=';
    case Greater = '>';
    case GreaterEqual = '>=';
    case Plus = '+';
    case Minus = '-';
    case Multiply = '*';
    case Divide = '/';
    case Modulo = '%';
    case Concat = '||';
    case BitAnd = '&';
    case BitOr = '|';
    case ShiftLeft = '<<';
    case ShiftRight = '>>';
    case Arrow = '->';
    case ArrowArrow = '->>';
}
