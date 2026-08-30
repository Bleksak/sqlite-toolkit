<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\SetItem;
use Bleksak\SqliteToolkit\Lexer\Token;

final class SetListItem implements StateInterface
{
    /** @param list<SetItem> $sets */
    public function __construct(
        public SetListHostInterface $host,
        public ParameterNumbering $numbering,
        public int $end,
        public array $sets,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return new SetListStart(
                $this->host,
                $this->numbering,
                $end,
                $this->sets,
            );
        }

        return $this->finished()->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->finished()->build();
    }

    private function finished(): StateInterface
    {
        return $this->host->completeSetList($this->sets);
    }
}
