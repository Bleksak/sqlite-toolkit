<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The kind of object a CREATE names right after its modifiers.
 *
 * @internal
 */
final class CreateObject
{
    private function __construct() {}

    /** The state after the word naming the kind. */
    public static function of(
        CreateContext $context,
        Token $token,
        bool $temporary = false,
    ): StateInterface {
        $kind = match ($token->kind) {
            TokenKind::Table => CreateKind::Table,
            TokenKind::View => CreateKind::View,
            TokenKind::Trigger => CreateKind::Trigger,
            // Only tables, views and triggers may be temporary.
            TokenKind::Index => $temporary ? null : CreateKind::Index,
            default => null,
        };

        if ($kind === null) {
            throw StateMachine::unexpected($token);
        }

        $context->kind = $kind;

        return new CreateNameStart($context, $token->end);
    }
}
