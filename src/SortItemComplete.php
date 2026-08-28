<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A sort item's expression is complete; ASC, DESC, NULLS, the
 * comma before the next item, or the end of the list is expected.
 */
final class SortItemComplete extends AbstractSortItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Asc => new SortItemOrdered(
                $this->host,
                $this->items,
                $this->numbering,
                $this->ordered(SortOrder::Asc, $token),
            ),
            TokenKind::Desc => new SortItemOrdered(
                $this->host,
                $this->items,
                $this->numbering,
                $this->ordered(SortOrder::Desc, $token),
            ),
            TokenKind::Nulls => new SortItemNulls(
                $this->host,
                $this->items,
                $this->numbering,
                $this->item,
            ),
            default => $this->endOfList($token, $temporaryAst),
        };
    }
}
