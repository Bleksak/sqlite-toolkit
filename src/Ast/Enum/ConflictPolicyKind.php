<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast\Enum;

enum ConflictPolicyKind: string
{
    case Rollback = 'rollback';
    case Abort = 'abort';
    case Fail = 'fail';
    case Ignore = 'ignore';
    case Replace = 'replace';
}
