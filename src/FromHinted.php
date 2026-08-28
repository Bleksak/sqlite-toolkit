<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A from-term's index hint has been consumed; the join's ON or
 * USING, a join operator, or the end of the list is expected.
 */
final class FromHinted extends AbstractFromTerm
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return (
            FromTermTail::next($this, $token) ?? $this->joinOrEnd(
                $token,
                $temporaryAst,
            )
        );
    }
}
