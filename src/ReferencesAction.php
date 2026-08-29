<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReferencesAction implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
        public int $event,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $action = ForeignKeyActionWord::single($token);

        if ($action === null) {
            if (
                $token->kind !== Token::KIND_SET
                && $token->kind !== Token::KIND_NO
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
            Token::KIND_DELETE => $this->key->withOnDelete($action),
            Token::KIND_UPDATE => $this->key->withOnUpdate($action),
            default => $this->key,
        };
    }
}
