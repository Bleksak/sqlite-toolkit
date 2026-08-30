<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\ForeignKeyAction;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ReferencesAction implements StateInterface
{
    public function __construct(
        public ReferencesHostInterface $host,
        public int $end,
        public ForeignKeyContext $key,
        public int $event,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $action = ForeignKeyActionWord::single($kind, $text, $start, $end);

        if ($action === null) {
            if ($kind !== Token::KIND_SET && $kind !== Token::KIND_NO) {
                throw ParseError::unexpected($text, $start);
            }

            return new ReferencesActionWord(
                $this->host,
                $end,
                $this->key,
                $this->event,
                $kind,
                $start,
            );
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
