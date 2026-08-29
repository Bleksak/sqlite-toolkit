<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class SelectClause
{
    private function __construct() {}

    /** @param list<TokenKind> $allowed */
    public static function next(
        SelectContext $context,
        Token $token,
        array $allowed,
    ): ?StateInterface {
        if (!\in_array($token->kind, $allowed, true)) {
            return null;
        }

        return match ($token->kind) {
            TokenKind::Where => SelectWhereHost::begin($context, $token->end),
            TokenKind::Group => new SelectGroup($context, $token->end),
            TokenKind::Having => SelectHavingHost::begin($context, $token->end),
            TokenKind::Window => new SelectWindow($context, $token->end),
            TokenKind::Order => new SelectOrder($context, $token->end),
            TokenKind::Limit => new SelectLimit($context, $token->end),
            default => null,
        };
    }
}
