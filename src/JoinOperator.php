<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Enum\JoinType;
use Bleksak\SqliteToolkit\Lexer\Token;

final class JoinOperator
{
    private function __construct() {}

    /**
     * @param list<Token> $words
     * @throws ParseError
     */
    public static function of(array $words, string $join, int $start): JoinType
    {
        $seen = [];

        foreach ($words as $word) {
            if (!Token::isJoinKeyword($word->kind)) {
                throw self::unknown($words, $join, $start);
            }

            $seen[] = $word->kind;
        }

        $natural = \in_array(Token::KIND_NATURAL, $seen, true);
        $cross = \in_array(Token::KIND_CROSS, $seen, true);
        $outer = \in_array(Token::KIND_OUTER, $seen, true);
        $left = \in_array(Token::KIND_LEFT, $seen, true);
        $right = \in_array(Token::KIND_RIGHT, $seen, true);
        $full = \in_array(Token::KIND_FULL, $seen, true);

        if ($outer && !$left && !$right && !$full) {
            throw self::unknown($words, $join, $start);
        }

        if ($full || $left && $right) {
            return JoinType::Full;
        }

        if ($left) {
            return JoinType::Left;
        }

        if ($right) {
            return JoinType::Right;
        }

        if ($cross) {
            return JoinType::Cross;
        }

        return $natural ? JoinType::Natural : JoinType::Inner;
    }

    /** @param list<Token> $words */
    public static function isNatural(array $words): bool
    {
        foreach ($words as $word) {
            if ($word->kind === Token::KIND_NATURAL) {
                return true;
            }
        }

        return false;
    }

    /** @param list<Token> $words */
    private static function unknown(
        array $words,
        string $join,
        int $start,
    ): ParseError {
        $spelling = [];

        foreach ($words as $word) {
            $spelling[] = $word->text;
        }

        return new ParseError(
            \sprintf('unknown join type: %s', \implode(' ', $spelling)),
            $words === [] ? $start : $words[0]->start,
            $join,
        );
    }
}
