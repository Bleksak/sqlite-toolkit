<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\DropKind;
use Bleksak\SqliteToolkit\Lexer\Token;

final class DropIf implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
        public DropKind $kind,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_EXISTS) {
            throw ParseError::unexpected($text, $start);
        }

        return new DropIfExists($this->start, $end, $this->kind);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
