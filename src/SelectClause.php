<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class SelectClause
{
    private function __construct() {}

    /** @param list<Token::KIND_*> $allowed */
    public static function next(
        SelectContext $context,
        Token $token,
        array $allowed,
    ): ?StateInterface {
        if (!\in_array($token->kind, $allowed, true)) {
            return null;
        }

        return match ($token->kind) {
            Token::KIND_WHERE => SelectWhereHost::begin($context, $token->end),
            Token::KIND_GROUP => new SelectGroup($context, $token->end),
            Token::KIND_HAVING => SelectHavingHost::begin(
                $context,
                $token->end,
            ),
            Token::KIND_WINDOW => new SelectWindow($context, $token->end),
            Token::KIND_ORDER => new SelectOrder($context, $token->end),
            Token::KIND_LIMIT => new SelectLimit($context, $token->end),
            default => null,
        };
    }
}
