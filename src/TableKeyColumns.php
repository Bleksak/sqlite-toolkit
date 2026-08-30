<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TableKeyColumns implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
        public bool $primary,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_LEFT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return SortItemHost::begin(
            new TableKeyColumnsHost(
                $this->body,
                $this->constraintStart,
                $this->primary,
            ),
            [],
            $this->body->create->numbering,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
