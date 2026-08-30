<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ConflictPolicyWord
{
    private function __construct() {}

    public static function of(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ?ConflictPolicy {
        $kind = match ($kind) {
            Token::KIND_ROLLBACK => ConflictPolicyKind::Rollback,
            Token::KIND_ABORT => ConflictPolicyKind::Abort,
            Token::KIND_FAIL => ConflictPolicyKind::Fail,
            Token::KIND_IGNORE => ConflictPolicyKind::Ignore,
            Token::KIND_REPLACE => ConflictPolicyKind::Replace,
            default => null,
        };

        if ($kind === null) {
            return null;
        }

        return new ConflictPolicy(kind: $kind, start: $start, end: $end);
    }
}
