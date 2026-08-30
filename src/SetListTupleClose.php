<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\SetItem;
use Bleksak\SqliteToolkit\Lexer\Token;

final class SetListTupleClose implements StateInterface
{
    public function __construct(
        public SetListHostInterface $host,
        public ParameterNumbering $numbering,
        public int $end,
        /** @var list<SetItem> The items completed so far. */
        public array $sets,
        public int $itemStart,
        /** @var list<Name> The columns being assigned. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_EQUAL) {
            throw ParseError::unexpected($text, $start);
        }

        return SetListValueHost::begin(
            $this->host,
            $this->numbering,
            $this->sets,
            $this->itemStart,
            $this->columns,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
