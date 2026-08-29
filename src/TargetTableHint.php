<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class TargetTableHint
{
    private function __construct() {}

    public static function next(
        TargetTableHostInterface $host,
        TargetTableContext $target,
        Token $token,
    ): ?StateInterface {
        if (
            $token->kind !== Token::KIND_INDEXED
            && $token->kind !== Token::KIND_NOT
        ) {
            return null;
        }

        if (!$host->allowsIndexHint()) {
            throw new ParseError(
                'the INDEXED BY clause is not allowed on UPDATE or DELETE'
                . ' statements in triggers',
                $token->start,
                $token->text,
            );
        }

        return $token->kind === Token::KIND_INDEXED
            ? new TargetTableIndexed($host, $target)
            : new TargetTableNotIndexed($host, $target);
    }
}
