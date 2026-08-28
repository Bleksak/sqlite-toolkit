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
        if (
            $token->kind !== TokenKind::Indexed
            && $token->kind !== TokenKind::Not
        ) {
            return null;
        }

        if (!$host->allowsIndexHint()) {
            throw new ParseError(
                'the INDEXED BY clause is not allowed on UPDATE or DELETE'
                . ' statements in triggers',
                $token->start,
                $token->text,
            );
        }

        return $token->kind === TokenKind::Indexed
            ? new TargetTableIndexed($host, $target)
            : new TargetTableNotIndexed($host, $target);
    }
}
