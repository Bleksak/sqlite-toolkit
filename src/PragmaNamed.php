<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class PragmaNamed extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public Name $name,
        public ?Name $db = null,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_DOT && $this->db === null) {
            return new PragmaDot($this->start, $token->end, $this->name);
        }

        if ($token->kind === Token::KIND_EQUAL) {
            return new PragmaEqual(
                $this->start,
                $token->end,
                $this->name,
                $this->db,
            );
        }

        if ($token->kind === Token::KIND_LEFT_PAREN) {
            return new PragmaParen(
                $this->start,
                $token->end,
                $this->name,
                $this->db,
            );
        }

        if ($token->kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($token);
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
