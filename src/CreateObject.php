<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateObject
{
    private function __construct() {}

    public static function of(
        CreateContext $context,
        int $kind,
        string $text,
        int $start,
        int $end,
        bool $temporary = false,
    ): StateInterface {
        $kind = match ($kind) {
            Token::KIND_TABLE => CreateKind::Table,
            Token::KIND_VIEW => CreateKind::View,
            Token::KIND_TRIGGER => CreateKind::Trigger,
            Token::KIND_INDEX => $temporary ? null : CreateKind::Index,
            default => null,
        };

        if ($kind === null) {
            throw ParseError::unexpected($text, $start);
        }

        $context->kind = $kind;

        return new CreateNameStart($context, $end);
    }
}
