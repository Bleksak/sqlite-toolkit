<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReferencesColumn implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
        /** @var list<Name> The referenced columns so far. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Comma) {
            return new ReferencesColumns(
                $this->host,
                $token->end,
                $this->key,
                $this->columns,
            );
        }

        if ($token->kind !== TokenKind::RightParen) {
            throw ParseError::unexpected($token);
        }

        return new ReferencesTable(
            $this->host,
            $token->end,
            $this->key->withColumns($this->columns),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
