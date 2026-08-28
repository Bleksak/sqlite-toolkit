<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A RETURNING item's expression is complete; an alias, the comma
 * before the next item, or the end of the list is expected.
 */
final class ReturningItemComplete extends AbstractReturningItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::As) {
            return new ReturningItemAs(
                $this->host,
                $this->items,
                $this->numbering,
                $this->item,
            );
        }

        if ($token->kind->isName()) {
            return new ReturningItemDone(
                $this->host,
                $this->items,
                $this->numbering,
                $this->aliased(ExpressionPath::name($token)),
            );
        }

        return $this->endOfList($token, $temporaryAst);
    }
}
