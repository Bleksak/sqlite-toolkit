<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AlterAddConstraintCheck implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public Name $name,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_CHECK) {
            throw ParseError::unexpected($text, $start);
        }

        return new AlterAddCheck(
            $this->context,
            $end,
            $this->name->start,
            $this->name,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
