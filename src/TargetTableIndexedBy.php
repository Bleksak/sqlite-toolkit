<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TargetTableIndexedBy extends AbstractTargetTable
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new TargetTableHinted(
            $this->host,
            $this->target->withIndexHint(new IndexHint(
                notIndexed: false,
                name: ExpressionPath::name($token),
                start: $this->target->end,
                end: $token->end,
            )),
        );
    }
}
