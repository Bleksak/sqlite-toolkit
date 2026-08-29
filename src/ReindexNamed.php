<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Reindex;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReindexNamed extends AbstractStatement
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
        if ($token->kind === TokenKind::Dot && $this->db === null) {
            return new ReindexDot($this->start, $token->end, $this->name);
        }

        if ($token->kind !== TokenKind::Semicolon) {
            throw ParseError::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Reindex(
            name: $this->name,
            db: $this->db,
            start: $this->start,
            end: $this->end,
        );
    }
}
