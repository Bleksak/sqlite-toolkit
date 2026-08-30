<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteToolkit\Ast\ForeignKeyAction;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ForeignKeyActionWord
{
    private function __construct() {}

    public static function single(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ?ForeignKeyAction {
        $kind = match ($kind) {
            Token::KIND_CASCADE => ForeignKeyActionKind::Cascade,
            Token::KIND_RESTRICT => ForeignKeyActionKind::Restrict,
            default => null,
        };

        if ($kind === null) {
            return null;
        }

        return new ForeignKeyAction(kind: $kind, start: $start, end: $end);
    }

    /**
     * @param Token::KIND_* $firstKind
     * @param Token::KIND_* $secondKind
     */
    public static function paired(
        int $firstKind,
        int $firstStart,
        int $secondKind,
        int $secondEnd,
    ): ?ForeignKeyAction {
        $kind = match (true) {
            $firstKind === Token::KIND_SET && $secondKind === Token::KIND_NULL
                => ForeignKeyActionKind::SetNull,
            $firstKind === Token::KIND_SET
                && $secondKind === Token::KIND_DEFAULT
                => ForeignKeyActionKind::SetDefault,
            $firstKind === Token::KIND_NO && $secondKind === Token::KIND_ACTION
                => ForeignKeyActionKind::NoAction,
            default => null,
        };

        if ($kind === null) {
            return null;
        }

        return new ForeignKeyAction(
            kind: $kind,
            start: $firstStart,
            end: $secondEnd,
        );
    }
}
