<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

/**
 * @api Base class for keyword tokens.
 */
abstract readonly class AbstractKeywordToken extends AbstractToken
{
    /** @var list<string> */
    protected const array WORDS = [];

    #[\Override]
    public static function lex(string $sql, int $len, int $pos): ?static
    {
        if ($pos >= $len || !IdToken::isIdentStart($sql[$pos])) {
            return null;
        }

        $end = IdToken::scanEnd($sql, $len, $pos + 1);
        $text = \substr($sql, $pos, $end - $pos);
        if (!\in_array(\strtolower($text), static::WORDS, true)) {
            return null;
        }

        return new static($text, $pos, $end);
    }
}
