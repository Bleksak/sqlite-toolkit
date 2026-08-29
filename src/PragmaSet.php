<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

final class PragmaSet extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public Name $name,
        public ?Name $db,
        public ?AbstractExpr $value = null,
        public ?string $word = null,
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
        return new Pragma(
            name: $this->name,
            db: $this->db,
            value: $this->value,
            word: $this->word,
            start: $this->start,
            end: $this->end,
        );
    }
}
