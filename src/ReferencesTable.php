<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ReferencesTable implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            Token::KIND_LEFT_PAREN => new ReferencesColumns(
                $this->host,
                $token->end,
                $this->key,
                [],
            ),
            Token::KIND_MATCH => new ReferencesMatch(
                $this->host,
                $token->end,
                $this->key,
            ),
            Token::KIND_ON => new ReferencesOn(
                $this->host,
                $token->end,
                $this->key,
            ),
            default => $this->host
                ->completeReferences($this->key, $this->end)
                ->next($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->host->completeReferences($this->key, $this->end)->build();
    }
}
