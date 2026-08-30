<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

use Bleksak\SqliteToolkit\Ast\Precedence;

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

    public function precedence(): Precedence
    {
        return match ($this) {
            self::Or => Precedence::Or,
            self::And => Precedence::And,
            self::Equal, self::NotEqual => Precedence::Equality,
            self::Less,
            self::LessEqual,
            self::Greater,
            self::GreaterEqual,
                => Precedence::Comparison,
            self::BitAnd,
            self::BitOr,
            self::ShiftLeft,
            self::ShiftRight,
                => Precedence::Bitwise,
            self::Plus, self::Minus => Precedence::Additive,
            self::Multiply,
            self::Divide,
            self::Modulo,
                => Precedence::Multiplicative,
            self::Concat, self::Arrow, self::ArrowArrow => Precedence::Concat,
        };
    }
}
