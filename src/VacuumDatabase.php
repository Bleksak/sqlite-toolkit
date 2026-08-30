<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Ast\Vacuum;
use Bleksak\SqliteToolkit\Lexer\Token;

final class VacuumDatabase extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public Name $db,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_INTO) {
            return VacuumIntoHost::begin($this->start, $this->db, $end);
        }

        if ($kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Vacuum(
            db: $this->db,
            into: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
