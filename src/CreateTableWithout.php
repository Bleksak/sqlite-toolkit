<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateTableWithout implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (!Token::isName($kind) || \strtolower($text) !== 'rowid') {
            throw new ParseError(
                \sprintf('unknown table option: %s', $text),
                $start,
                $text,
            );
        }

        $this->body->options[] = 'without rowid';

        return new CreateTableOptions($this->body, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
