<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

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
            Token::KIND_TABLE => CreateKind::Table,
            Token::KIND_VIEW => CreateKind::View,
            Token::KIND_TRIGGER => CreateKind::Trigger,
            Token::KIND_INDEX => $temporary ? null : CreateKind::Index,
            default => null,
        };

        if ($kind === null) {
            throw ParseError::unexpected($token);
        }

        $context->kind = $kind;

        return new CreateNameStart($context, $token->end);
    }
}
