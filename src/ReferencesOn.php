<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ReferencesOn implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (
            $kind !== Token::KIND_DELETE
            && $kind !== Token::KIND_UPDATE
            && $kind !== Token::KIND_INSERT
        ) {
            throw ParseError::unexpected($text, $start);
        }

        return new ReferencesAction($this->host, $end, $this->key, $kind);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
