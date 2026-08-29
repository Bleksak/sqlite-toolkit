<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReferencesAction implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
        public TokenKind $event,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $action = ForeignKeyActionWord::single($token);

        if ($action === null) {
            if (
                $token->kind !== TokenKind::Set
                && $token->kind !== TokenKind::No
            ) {
                throw ParseError::unexpected($token);
            }

            return new ReferencesActionWord(
                $this->host,
                $token->end,
                $this->key,
                $this->event,
                $token,
            );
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
