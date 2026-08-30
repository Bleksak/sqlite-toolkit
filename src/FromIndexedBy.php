<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\IndexHint;
use Bleksak\SqliteToolkit\Lexer\Token;

final class FromIndexedBy extends AbstractFromTerm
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

        return new FromHinted(
            $this->host,
            $this->terms,
            $this->pending->withIndexHint(new IndexHint(
                notIndexed: false,
                name: ExpressionPath::name($kind, $text, $start, $end),
                start: $this->pending->end,
                end: $end,
            )),
            $this->numbering,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->pending->end);
    }
}
