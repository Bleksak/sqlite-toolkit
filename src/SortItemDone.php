<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A sort item is complete, suffixes and all; the comma before
 * the next item or the end of the list is expected.
 */
final class SortItemDone extends AbstractSortItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return $this->endOfList($token, $temporaryAst);
    }
}
