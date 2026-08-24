<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

enum CteMaterialized: string
{
    case Any = 'any';
    case Yes = 'yes';
    case No = 'no';
}
