<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\RenameColumnAction;
use Bleksak\SqliteParser\Lexer\Token;

final class AlterRenameColumnName implements StateInterface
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
        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new AlterComplete(
            $this->context,
            $end,
            new RenameColumnAction(
                oldName: $this->column,
                newName: ExpressionPath::name($kind, $text, $start, $end),
                start: $this->column->start,
                end: $end,
            ),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
