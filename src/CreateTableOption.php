<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateTableOption implements StateInterface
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
        if ($kind === Token::KIND_WITHOUT) {
            return new CreateTableWithout($this->body, $end);
        }

        if (Token::isName($kind) && \strtolower($text) === 'strict') {
            $this->body->options[] = \strtolower($text);

            return new CreateTableOptions($this->body, $end);
        }

        throw new ParseError(
            \sprintf('unknown table option: %s', $text),
            $start,
            $text,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
