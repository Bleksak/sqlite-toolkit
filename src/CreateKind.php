<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
enum CreateKind
{
    case Table;
    case View;
    case Trigger;
    case Index;
    case VirtualTable;
}
