<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class CreateObject
{
    private function __construct() {}

    public static function of(
        CreateContext $context,
        Token $token,
        bool $temporary = false,
    ): StateInterface {
        $kind = match ($token->kind) {
            TokenKind::Table => CreateKind::Table,
            TokenKind::View => CreateKind::View,
            TokenKind::Trigger => CreateKind::Trigger,
            TokenKind::Index => $temporary ? null : CreateKind::Index,
            default => null,
        };

        if ($kind === null) {
            throw ParseError::unexpected($token);
        }

        $context->kind = $kind;

        return new CreateNameStart($context, $token->end);
    }
}
