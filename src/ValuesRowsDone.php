<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ValuesRowsDone implements StateInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function __construct(
        public ValuesRowsHostInterface $host,
        public ParameterNumbering $numbering,
        public int $start,
        public int $end,
        public array $rows,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return new ValuesStart(
                $this->host,
                $this->numbering,
                $this->start,
                $end,
                $this->rows,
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
        return $this->host->completeValuesRows(
            $this->rows,
            $this->start,
            $this->end,
        );
    }
}
