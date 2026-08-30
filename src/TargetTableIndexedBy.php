<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\IndexHint;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TargetTableIndexedBy extends AbstractTargetTable
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new TargetTableHinted(
            $this->host,
            $this->target->withIndexHint(new IndexHint(
                notIndexed: false,
                name: ExpressionPath::name($kind, $text, $start, $end),
                start: $this->target->end,
                end: $end,
            )),
        );
    }
}
