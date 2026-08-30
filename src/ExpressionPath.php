<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\DotPath;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionPath
{
    private function __construct() {}

    /** @var array<Token::KIND_*, true> */
    private const array QUOTED = [
        Token::KIND_STRING_LITERAL => true,
        Token::KIND_DOUBLE_QUOTED => true,
        Token::KIND_BACKQUOTED => true,
        Token::KIND_BRACKET => true,
    ];

    public static function name(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): Name {
        $quoted = self::QUOTED[$kind] ?? false;

        return new Name(
            text: $quoted ? Token::unquotedText($kind, $text) : $text,
            quoted: $quoted,
            start: $start,
            end: $end,
        );
    }

    public static function path(Name ...$names): DotPath
    {
        $last = $names[\count($names) - 1];

        return new DotPath(
            parts: \array_values($names),
            start: $names[0]->start,
            end: $last->end,
        );
    }
}
