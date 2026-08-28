<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A sort item's ASC or DESC direction has been consumed; NULLS,
 * the comma before the next item, or the end of the list is expected.
 */
final class SortItemOrdered extends AbstractSortItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Nulls) {
            return new SortItemNulls(
                $this->host,
                $this->items,
                $this->numbering,
                $this->item,
            );
        }

        return $this->endOfList($token, $temporaryAst);
    }
}
