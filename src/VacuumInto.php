<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Ast\Vacuum;
use Bleksak\SqliteToolkit\Lexer\Token;

final class VacuumInto extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public ?Name $db,
        public AbstractExpr $into,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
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
            into: $this->into,
            start: $this->start,
            end: $this->end,
        );
    }
}
