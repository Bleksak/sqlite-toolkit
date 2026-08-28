<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The referential action a word after ON DELETE or ON UPDATE spells.
 * SET NULL, SET DEFAULT and NO ACTION take a second word.
 *
 * @internal
 */
final class ForeignKeyActionWord
{
    private function __construct() {}

    /** The one-word actions. */
    public static function single(Token $token): ?ForeignKeyAction
    {
        $kind = match ($token->kind) {
            TokenKind::Cascade => ForeignKeyActionKind::Cascade,
            TokenKind::Restrict => ForeignKeyActionKind::Restrict,
            default => null,
        };

        if ($kind === null) {
            return null;
        }

        return new ForeignKeyAction(
            kind: $kind,
            start: $token->start,
            end: $token->end,
        );
    }

    /** The second word of SET NULL, SET DEFAULT or NO ACTION. */
    public static function paired(
        Token $first,
        Token $second,
    ): ?ForeignKeyAction {
        $kind = match (true) {
            $first->kind === TokenKind::Set && $second->kind === TokenKind::Null
                => ForeignKeyActionKind::SetNull,
            $first->kind === TokenKind::Set
                && $second->kind === TokenKind::Default
                => ForeignKeyActionKind::SetDefault,
            $first->kind === TokenKind::No
                && $second->kind === TokenKind::Action
                => ForeignKeyActionKind::NoAction,
            default => null,
        };

        if ($kind === null) {
            return null;
        }

        return new ForeignKeyAction(
            kind: $kind,
            start: $first->start,
            end: $second->end,
        );
    }
}
