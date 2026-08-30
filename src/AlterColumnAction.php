<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AlterColumnAction implements StateInterface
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
        if ($kind !== Token::KIND_SET && $kind !== Token::KIND_DROP) {
            throw ParseError::unexpected($text, $start);
        }

        return new AlterColumnNot(
            $this->context,
            $end,
            $this->column,
            $kind === Token::KIND_SET,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
