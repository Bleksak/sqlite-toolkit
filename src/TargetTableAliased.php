<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The alias of a target table has been consumed; an index hint or
 * the rest of the statement is expected.
 */
final class TargetTableAliased extends AbstractTargetTable
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return (
            TargetTableHint::next(
                $this->host,
                $this->target,
                $token,
            ) ?? $this->endOfTarget($token, $temporaryAst)
        );
    }
}
