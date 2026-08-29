<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class FromTermTail
{
    private function __construct() {}

    public static function next(
        AbstractFromTerm $state,
        Token $token,
    ): ?StateInterface {
        return match ($token->kind) {
            TokenKind::Indexed => new FromIndexed(
                $state->host,
                $state->terms,
                $state->pending,
                $state->numbering,
            ),
            TokenKind::Not => new FromNotIndexed(
                $state->host,
                $state->terms,
                $state->pending,
                $state->numbering,
            ),
            TokenKind::On => self::on($state, $token),
            TokenKind::Using => self::using($state, $token),
            default => null,
        };
    }

    private static function on(
        AbstractFromTerm $state,
        Token $token,
    ): StateInterface {
        $join = self::joined($state, $token);

        return new ExpressionOperand(
            new ExpressionStack($state->numbering),
            new FromOnHost(
                $state->host,
                $state->terms,
                $state->pending,
                $join,
                $state->numbering,
            ),
            $token->end,
        );
    }

    private static function using(
        AbstractFromTerm $state,
        Token $token,
    ): StateInterface {
        return new FromUsing(
            $state->host,
            $state->terms,
            $state->pending,
            self::joined($state, $token),
            $state->numbering,
        );
    }

    private static function joined(
        AbstractFromTerm $state,
        Token $token,
    ): JoinContext {
        $join = $state->pending->join;

        if ($join === null) {
            throw new ParseError(
                \sprintf('a JOIN clause is required before %s', $token->text),
                $token->start,
                $token->text,
            );
        }

        if (!$join->natural) {
            return $join;
        }

        throw new ParseError(
            'a NATURAL join may not have an ON or USING clause',
            $token->start,
            $token->text,
        );
    }
}
