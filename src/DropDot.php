<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

final class DropDot implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
        public DropKind $kind,
        public bool $ifExists,
        public Name $db,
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

        return new DropNamed(
            $this->start,
            $end,
            $this->kind,
            $this->ifExists,
            ExpressionPath::name($kind, $text, $start, $end),
            $this->db,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
