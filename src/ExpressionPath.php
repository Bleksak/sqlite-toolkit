<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\DotPath;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class ExpressionPath
{
    private function __construct() {}

    public static function name(Token $token): Name
    {
        $text = match ($token->kind) {
            TokenKind::StringLiteral,
            TokenKind::DoubleQuoted,
            TokenKind::Backquoted,
            TokenKind::Bracket,
                => $token->unquoted(),
            default => $token->text,
        };

        return new Name(
            text: $text,
            quoted: $text !== $token->text,
            start: $token->start,
            end: $token->end,
        );
    }

    public static function path(Token ...$parts): DotPath
    {
        $names = [];

        foreach ($parts as $part) {
            $names[] = self::name($part);
        }

        $first = $parts[0];
        $last = $parts[\count($parts) - 1];

        return new DotPath(
            parts: $names,
            start: $first->start,
            end: $last->end,
        );
    }
}
