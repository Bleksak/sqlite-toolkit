<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\DropKind;
use Bleksak\SqliteToolkit\Lexer\Token;

final class DropStart implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $kind = match ($kind) {
            Token::KIND_TABLE => DropKind::Table,
            Token::KIND_INDEX => DropKind::Index,
            Token::KIND_VIEW => DropKind::View,
            Token::KIND_TRIGGER => DropKind::Trigger,
            default => throw ParseError::unexpected($text, $start),
        };

        return new DropObject($this->start, $end, $kind);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
