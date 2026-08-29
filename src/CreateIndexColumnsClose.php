<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Lexer\Token;

final class CreateIndexColumnsClose implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
        public Name $table,
        /** @var list<SortItem> The indexed columns. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return new CreateIndexComplete(
            $this->context,
            $end,
            $this->table,
            $this->columns,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
