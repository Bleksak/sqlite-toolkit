<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\SortItem;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TableKeyColumnsClose implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
        public bool $primary,
        /** @var list<SortItem> The constrained columns. */
        public array $columns,
        public bool $autoincrement = false,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_AUTOINCREMENT && $this->primary) {
            return new self(
                $this->body,
                $end,
                $this->constraintStart,
                true,
                $this->columns,
                true,
            );
        }

        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return new TableKeyComplete(
            $this->body,
            $end,
            $this->constraintStart,
            $this->primary,
            $this->columns,
            $this->autoincrement,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
