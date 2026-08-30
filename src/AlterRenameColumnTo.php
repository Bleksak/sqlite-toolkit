<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AlterRenameColumnTo implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public Name $column,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_TO) {
            throw ParseError::unexpected($text, $start);
        }

        return new AlterRenameColumnName($this->context, $end, $this->column);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
