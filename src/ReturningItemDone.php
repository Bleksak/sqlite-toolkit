<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A RETURNING item is settled, alias and all; the comma before
 * the next item or the end of the list is expected.
 */
final class ReturningItemDone extends AbstractReturningItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return $this->endOfList($token, $temporaryAst);
    }
}
