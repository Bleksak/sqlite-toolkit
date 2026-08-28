<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * What an open parenthesis of an expression turns out to be, which
 * decides what its items build when the closing parenthesis arrives.
 *
 * @internal
 */
enum ExpressionFrameKind
{
    /** "(a)" is grouping, "(a, b)" a row value. */
    case Group;
    /** The right-hand side of "IN (…)". */
    case InList;
    /** The argument list of a function call. */
    case CallArguments;
}
