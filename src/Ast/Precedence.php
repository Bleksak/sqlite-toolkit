<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

/** @api */
enum Precedence: int
{
    case Or = 1;
    case And = 2;
    case Not = 3;
    case Equality = 4;
    case Comparison = 5;
    case Escape = 6;
    case Bitwise = 7;
    case Additive = 8;
    case Multiplicative = 9;
    case Concat = 10;
    case Collate = 11;
    case Unary = 12;
    case Primary = 13;

    public function bindsAtLeastAs(self $other): bool
    {
        return $this->value >= $other->value;
    }

    public function bindsTighterThan(self $other): bool
    {
        return $this->value > $other->value;
    }
}
