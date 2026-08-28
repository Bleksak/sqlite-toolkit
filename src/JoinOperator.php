<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The join type a sequence of join words before JOIN spells.
 *
 * The reference grammar accepts up to three words and validates the
 * combination in its action code, rejecting an unknown word, bare
 * OUTER, CROSS OUTER and NATURAL OUTER with "unknown join type".
 * LEFT RIGHT JOIN is legal and sets both sides, which is a full join.
 *
 * @internal
 */
final class JoinOperator
{
    private function __construct() {}

    /**
     * @param list<Token> $words
     *
     * @throws ParseError
     */
    public static function of(array $words, Token $join): JoinType
    {
        $seen = [];

        foreach ($words as $word) {
            if (!$word->kind->isJoinKeyword()) {
                throw self::unknown($words, $join);
            }

            $seen[] = $word->kind;
        }

        $natural = \in_array(TokenKind::Natural, $seen, true);
        $cross = \in_array(TokenKind::Cross, $seen, true);
        $outer = \in_array(TokenKind::Outer, $seen, true);
        $left = \in_array(TokenKind::Left, $seen, true);
        $right = \in_array(TokenKind::Right, $seen, true);
        $full = \in_array(TokenKind::Full, $seen, true);

        if ($outer && !$left && !$right && !$full) {
            throw self::unknown($words, $join);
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

    /**
     * Whether the words carry NATURAL.
     *
     * @param list<Token> $words
     */
    public static function isNatural(array $words): bool
    {
        foreach ($words as $word) {
            if ($word->kind === TokenKind::Natural) {
                return true;
            }
        }

        return false;
    }

    /** @param list<Token> $words */
    private static function unknown(array $words, Token $join): ParseError
    {
        $spelling = [];

        foreach ($words as $word) {
            $spelling[] = $word->text;
        }

        return new ParseError(
            \sprintf('unknown join type: %s', \implode(' ', $spelling)),
            $words === [] ? $join->start : $words[0]->start,
            $join->text,
        );
    }
}
