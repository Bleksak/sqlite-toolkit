<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Drop;
use Bleksak\SqliteToolkit\Ast\Enum\DropKind;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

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
