<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class DropDot implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
        public DropKind $kind,
        public bool $ifExists,
        public Name $db,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new DropNamed(
            $this->start,
            $token->end,
            $this->kind,
            $this->ifExists,
            ExpressionPath::name($token),
            $this->db,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
