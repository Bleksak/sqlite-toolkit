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
final class Precedence
{
    public const int OR = 1;
    public const int AND = 2;
    public const int NOT = 3;
    /** = == != <>, IS, LIKE family, BETWEEN, IN, ISNULL, NOTNULL. */
    public const int EQUALITY = 4;
    /** < > <= >= */
    public const int COMPARISON = 5;
    public const int ESCAPE = 6;
    /** & | << >> */
    public const int BITWISE = 7;
    public const int ADDITIVE = 8;
    public const int MULTIPLICATIVE = 9;
    /** || -> ->> */
    public const int CONCAT = 10;
    public const int COLLATE = 11;
    /** ~ and unary - + */
    public const int UNARY = 12;
    /** Literals, names, calls, and anything already parenthesized. */
    public const int PRIMARY = 13;

    private function __construct() {}
}
