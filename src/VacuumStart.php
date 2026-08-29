<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\Vacuum;
use Bleksak\SqliteParser\Lexer\Token;

final class VacuumStart extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_SEMICOLON) {
            return $this->semicolon();
        }

        if ($kind === Token::KIND_INTO) {
            return VacuumIntoHost::begin($this->start, null, $end);
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new VacuumDatabase(
            $this->start,
            $end,
            ExpressionPath::name($kind, $text, $start, $end),
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Vacuum(
            db: null,
            into: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
