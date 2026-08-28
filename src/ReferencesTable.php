<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The referenced table has been consumed; its column list, a
 * MATCH or ON clause, or the end of the REFERENCES is expected.
 */
final class ReferencesTable implements StateInterface
{
    public function __construct(
        /** Where the finished clause goes. */
        public ReferencesHostInterface $host,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The clause read so far. */
        public ForeignKeyContext $key,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::LeftParen => new ReferencesColumns(
                $this->host,
                $token->end,
                $this->key,
                [],
            ),
            TokenKind::Match => new ReferencesMatch(
                $this->host,
                $token->end,
                $this->key,
            ),
            TokenKind::On => new ReferencesOn(
                $this->host,
                $token->end,
                $this->key,
            ),
            default => $this->host->completeReferences(
                $this->key,
                $this->end,
            )->next($token, $temporaryAst),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->host
            ->completeReferences($this->key, $this->end)
            ->build($temporaryAst);
    }
}
