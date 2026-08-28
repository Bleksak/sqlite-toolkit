<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * What a CREATE statement creates. The word comes right after CREATE
 * and its optional TEMP, UNIQUE or VIRTUAL modifier.
 *
 * @internal
 */
enum CreateKind
{
    case Table;
    case View;
    case Trigger;
    case Index;
    case VirtualTable;
}
