<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The transitions every completed from-term shares: the comma that
 * starts the next term, the clauses that may follow FROM, the
 * trailing semicolon — and, for a term that has no alias yet, a bare
 * name that is one.
 *
 * @internal
 */
final class SelectFromTerm
{
    private function __construct() {}

    /**
     * The state after $token, which ends the from-term, or null when
     * $token belongs to whatever encloses the select.
     */
    public static function next(
        AbstractCompleteSelect $state,
        Token $token,
    ): ?StateInterface {
        $closed = $state->closedContext();

        return match ($token->kind) {
            TokenKind::Comma => new SelectFrom($closed, $token->end, $token),
            TokenKind::Where => SelectWhereHost::begin($closed, $token->end),
            TokenKind::Limit => new SelectLimit($closed, $token->end),
            TokenKind::Semicolon => new SelectSemicolon($closed, $state->end),
            default => $state->fromAlias === null && $token->kind->isName()
                ? self::aliased($state, $token)
                : null,
        };
    }

    /** The from-term with a bare-word alias attached. */
    private static function aliased(
        AbstractCompleteSelect $state,
        Token $alias,
    ): SelectFromTableAliased {
        \assert($state->fromTable !== null);

        return new SelectFromTableAliased(
            $state->context,
            $alias->end,
            $state->fromTable,
            $state->fromDb,
            $alias,
            $state->fromComma,
        );
    }
}
