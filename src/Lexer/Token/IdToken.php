<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class IdToken extends AbstractToken
{
    public static function isIdentStart(string $c): bool
    {
        return (
            $c === '_'
            || $c >= 'a'
            && $c <= 'z'
            || $c >= 'A'
            && $c <= 'Z'
            || \ord($c) >= 0x80
        );
    }

    public static function isIdentChar(string $c): bool
    {
        return self::isIdentStart($c) || $c >= '0' && $c <= '9';
    }

    /** Scan identifier characters starting at $pos; return the end position. */
    public static function scanEnd(string $sql, int $len, int $pos): int
    {
        while ($pos < $len && self::isIdentChar($sql[$pos])) {
            $pos++;
        }

        return $pos;
    }

    #[\Override]
    public static function lex(string $sql, int $len, int $pos): ?self
    {
        if ($pos >= $len || !self::isIdentStart($sql[$pos])) {
            return null;
        }

        $end = self::scanEnd($sql, $len, $pos + 1);

        return new self(\substr($sql, $pos, $end - $pos), $pos, $end);
    }
}
