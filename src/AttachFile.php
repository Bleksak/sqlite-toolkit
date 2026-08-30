<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AttachFile implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
        public AbstractExpr $filename,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_AS) {
            throw ParseError::unexpected($text, $start);
        }

        return new AttachAs($this->start, $end, $this->filename);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
