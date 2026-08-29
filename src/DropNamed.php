<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Drop;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

final class DropNamed extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public DropKind $kind,
        public bool $ifExists,
        public Name $name,
        public ?Name $db = null,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_DOT && $this->db === null) {
            return new DropDot(
                $this->start,
                $end,
                $this->kind,
                $this->ifExists,
                $this->name,
            );
        }

        if ($kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Drop(
            kind: $this->kind,
            name: $this->name,
            db: $this->db,
            ifExists: $this->ifExists,
            start: $this->start,
            end: $this->end,
        );
    }
}
