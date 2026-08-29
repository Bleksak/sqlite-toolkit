<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

final class AlterColumnNotNull implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public Name $column,
        public bool $notNull,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_NULL) {
            throw ParseError::unexpected($text, $start);
        }

        return new AlterColumnNullComplete(
            $this->context,
            $end,
            $this->column,
            $this->notNull,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
