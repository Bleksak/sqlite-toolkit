<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class ConflictPolicyWord
{
    private function __construct() {}

    public static function of(Token $token): ?ConflictPolicy
    {
        $kind = match ($token->kind) {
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

        return new ConflictPolicy(
            kind: $kind,
            start: $token->start,
            end: $token->end,
        );
    }
}
