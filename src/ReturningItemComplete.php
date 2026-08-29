<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReturningItemComplete extends AbstractReturningItem
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_AS) {
            return new ReturningItemAs(
                $this->host,
                $this->items,
                $this->numbering,
                $this->item,
            );
        }

        if (Token::isName($token->kind)) {
            return new ReturningItemDone(
                $this->host,
                $this->items,
                $this->numbering,
                $this->aliased(ExpressionPath::name($token)),
            );
        }

        return $this->endOfList($token);
    }
}
