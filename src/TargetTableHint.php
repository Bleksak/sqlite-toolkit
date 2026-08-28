<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The index hint a target table may carry after its alias.
 *
 * @internal
 */
final class TargetTableHint
{
    private function __construct() {}

    /** The state $token starts, or null when it starts no hint. */
    public static function next(
        TargetTableHostInterface $host,
        TargetTableContext $target,
        Token $token,
    ): ?StateInterface {
        return match ($token->kind) {
            TokenKind::Indexed => new TargetTableIndexed($host, $target),
            TokenKind::Not => new TargetTableNotIndexed($host, $target),
            default => null,
        };
    }
}
