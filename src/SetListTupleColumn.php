<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\SetItem;
use Bleksak\SqliteToolkit\Lexer\Token;

final class SetListTupleColumn implements StateInterface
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
        if ($kind === Token::KIND_COMMA) {
            return new SetListTuple(
                $this->host,
                $this->numbering,
                $end,
                $this->sets,
                $this->itemStart,
                $this->columns,
            );
        }

        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return new SetListTupleClose(
            $this->host,
            $this->numbering,
            $end,
            $this->sets,
            $this->itemStart,
            $this->columns,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
