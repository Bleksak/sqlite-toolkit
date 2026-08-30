<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class TargetTableHint
{
    private function __construct() {}

    public static function next(
        TargetTableHostInterface $host,
        TargetTableContext $target,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ?StateInterface {
        if ($kind !== Token::KIND_INDEXED && $kind !== Token::KIND_NOT) {
            return null;
        }

        if (!$host->allowsIndexHint()) {
            throw new ParseError(
                'the INDEXED BY clause is not allowed on UPDATE or DELETE'
                . ' statements in triggers',
                $start,
                $text,
            );
        }

        return $kind === Token::KIND_INDEXED
            ? new TargetTableIndexed($host, $target)
            : new TargetTableNotIndexed($host, $target);
    }
}
