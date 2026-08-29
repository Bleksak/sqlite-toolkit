<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReferencesActionWord implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
        public TokenKind $event,
        public Token $first,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $action = ForeignKeyActionWord::paired($this->first, $token);

        if ($action === null) {
            throw ParseError::unexpected($token);
        }

        return new ReferencesTable(
            $this->host,
            $token->end,
            $this->applied($action),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function applied(ForeignKeyAction $action): ForeignKeyContext
    {
        return match ($this->event) {
            TokenKind::Delete => $this->key->withOnDelete($action),
            TokenKind::Update => $this->key->withOnUpdate($action),
            default => $this->key,
        };
    }
}
