<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class ForeignKeyActionWord
{
    private function __construct() {}

    public static function single(Token $token): ?ForeignKeyAction
    {
        $kind = match ($token->kind) {
            Token::KIND_CASCADE => ForeignKeyActionKind::Cascade,
            Token::KIND_RESTRICT => ForeignKeyActionKind::Restrict,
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

    public static function paired(
        Token $first,
        Token $second,
    ): ?ForeignKeyAction {
        $kind = match (true) {
            $first->kind === Token::KIND_SET
                && $second->kind === Token::KIND_NULL
                => ForeignKeyActionKind::SetNull,
            $first->kind === Token::KIND_SET
                && $second->kind === Token::KIND_DEFAULT
                => ForeignKeyActionKind::SetDefault,
            $first->kind === Token::KIND_NO
                && $second->kind === Token::KIND_ACTION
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
