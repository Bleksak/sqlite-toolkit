<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ValuesStart implements StateInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function __construct(
        public ValuesRowsHostInterface $host,
        public ParameterNumbering $numbering,
        public int $start,
        public int $end,
        public array $rows = [],
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_LEFT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return ExpressionListItemHost::begin(
            new ValuesRowHost(
                $this->host,
                $this->numbering,
                $this->start,
                $this->rows,
            ),
            [],
            $this->numbering,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
