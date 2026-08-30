<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\Pragma;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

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
