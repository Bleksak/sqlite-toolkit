<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\ForeignKeyAction;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ReferencesActionWord implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
        public int $event,
        public int $firstKind,
        public int $firstStart,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $action = ForeignKeyActionWord::paired(
            $this->firstKind,
            $this->firstStart,
            $kind,
            $end,
        );

        if ($action === null) {
            throw ParseError::unexpected($text, $start);
        }

        return new ReferencesTable($this->host, $end, $this->applied($action));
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
