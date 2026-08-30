<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

/** Which part of a CASE the expression being read will fill. */
enum CaseSlot
{
    /** The operand of a CASE that compares, as in `CASE x WHEN 1 …`. */
    case Operand;

    /** The condition after a WHEN. */
    case Condition;

    /** The result after a THEN. */
    case Result;

    /** The result after an ELSE. */
    case ElseResult;
}
