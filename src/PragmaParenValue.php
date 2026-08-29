<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class PragmaParenValue implements StateInterface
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
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::RightParen) {
            throw ParseError::unexpected($token);
        }

        return new PragmaSet(
            $this->start,
            $token->end,
            $this->name,
            $this->db,
            $this->value,
            $this->word,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
