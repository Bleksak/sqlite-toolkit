<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum CteMaterialized: string
{
    case Any = 'any';
    case Yes = 'yes';
    case No = 'no';
}
