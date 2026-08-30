<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\IndexHint;
use Bleksak\SqliteToolkit\Lexer\Token;

final class FromNotIndexed extends AbstractFromTerm
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_INDEXED) {
            throw ParseError::unexpected($text, $start);
        }

        return new FromHinted(
            $this->host,
            $this->terms,
            $this->pending->withIndexHint(new IndexHint(
                notIndexed: true,
                name: null,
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
