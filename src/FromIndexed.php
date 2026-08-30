<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class FromIndexed extends AbstractFromTerm
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_BY) {
            throw ParseError::unexpected($text, $start);
        }

        return new FromIndexedBy(
            $this->host,
            $this->terms,
            $this->pending,
            $this->numbering,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->pending->end);
    }
}
