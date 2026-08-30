<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class SelectClause
{
    private function __construct() {}

    /** @param list<Token::KIND_*> $allowed */
    public static function next(
        SelectContext $context,
        int $kind,
        string $text,
        int $start,
        int $end,
        array $allowed,
    ): ?StateInterface {
        if (!\in_array($kind, $allowed, true)) {
            return null;
        }

        return match ($kind) {
            Token::KIND_WHERE => SelectWhereHost::begin($context, $end),
            Token::KIND_GROUP => new SelectGroup($context, $end),
            Token::KIND_HAVING => SelectHavingHost::begin($context, $end),
            Token::KIND_WINDOW => new SelectWindow($context, $end),
            Token::KIND_ORDER => new SelectOrder($context, $end),
            Token::KIND_LIMIT => new SelectLimit($context, $end),
            default => null,
        };
    }
}
