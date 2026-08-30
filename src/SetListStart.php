<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\SetItem;
use Bleksak\SqliteToolkit\Lexer\Token;

final class SetListStart implements StateInterface
{
    public function __construct(
        public SetListHostInterface $host,
        public ParameterNumbering $numbering,
        public int $end,
        /** @var list<SetItem> The items completed so far. */
        public array $sets,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_LEFT_PAREN) {
            return new SetListTuple(
                $this->host,
                $this->numbering,
                $end,
                $this->sets,
                $start,
                [],
            );
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new SetListColumn(
            $this->host,
            $this->numbering,
            $end,
            $this->sets,
            $start,
            [ExpressionPath::name($kind, $text, $start, $end)],
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
