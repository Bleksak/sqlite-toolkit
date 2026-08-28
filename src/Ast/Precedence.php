<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * The binding levels of the expression grammar, low to high, exactly
 * as the reference grammar declares them. The parser folds by them;
 * toQuery() parenthesizes by them.
 *
 * Note the split at Equality/Comparison: "=" and "!=" bind *looser*
 * than "<" and ">".
 *
 * @api
 */
enum Precedence: int
{
    case Or = 1;
    case And = 2;
    case Not = 3;
    /** = == != <>, IS, LIKE family, BETWEEN, IN, ISNULL, NOTNULL. */
    case Equality = 4;
    /** < > <= >= */
    case Comparison = 5;
    case Escape = 6;
    /** & | << >> */
    case Bitwise = 7;
    case Additive = 8;
    case Multiplicative = 9;
    /** || -> ->> */
    case Concat = 10;
    case Collate = 11;
    /** ~ and unary - + */
    case Unary = 12;
    /** Literals, names, calls, and anything already parenthesized. */
    case Primary = 13;

    /** Whether this level binds at least as tightly as $other. */
    public function bindsAtLeastAs(self $other): bool
    {
        return $this->value >= $other->value;
    }

    /** Whether this level binds more tightly than $other. */
    public function bindsTighterThan(self $other): bool
    {
        return $this->value > $other->value;
    }
}
