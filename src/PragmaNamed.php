<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

final class PragmaNamed extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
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
            return new PragmaDot($this->start, $end, $this->name);
        }

        if ($kind === Token::KIND_EQUAL) {
            return new PragmaEqual($this->start, $end, $this->name, $this->db);
        }

        if ($kind === Token::KIND_LEFT_PAREN) {
            return new PragmaParen($this->start, $end, $this->name, $this->db);
        }

        if ($kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Pragma(
            name: $this->name,
            db: $this->db,
            value: null,
            word: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
