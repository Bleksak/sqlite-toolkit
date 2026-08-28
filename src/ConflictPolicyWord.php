<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The conflict policy a word after OR spells.
 *
 * @internal
 */
final class ConflictPolicyWord
{
    private function __construct() {}

    /** The policy $token names, or null when it names none. */
    public static function of(Token $token): ?ConflictPolicy
    {
        $kind = match ($token->kind) {
            TokenKind::Rollback => ConflictPolicyKind::Rollback,
            TokenKind::Abort => ConflictPolicyKind::Abort,
            TokenKind::Fail => ConflictPolicyKind::Fail,
            TokenKind::Ignore => ConflictPolicyKind::Ignore,
            TokenKind::Replace => ConflictPolicyKind::Replace,
            default => null,
        };

        if ($kind === null) {
            return null;
        }

        return new ConflictPolicy(
            kind: $kind,
            start: $token->start,
            end: $token->end,
        );
    }
}
