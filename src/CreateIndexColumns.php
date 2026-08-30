<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateIndexColumns implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
        public Name $table,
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
            new CreateIndexColumnsHost($this->context, $this->table),
            [],
            $this->context->numbering,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
