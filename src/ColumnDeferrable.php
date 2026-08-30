<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ColumnDeferrable implements StateInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $end,
        public bool $deferrable,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_INITIALLY) {
            return new ColumnInitially(
                $this->host,
                $this->column,
                $end,
                $this->deferrable,
            );
        }

        $this->column->defer($this->deferrable, false, $this->end);

        return new ColumnConstraints(
            $this->host,
            $this->column,
            $this->end,
        )->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        $this->column->defer($this->deferrable, false, $this->end);

        return $this->host
            ->completeColumnDef($this->column, $this->end)
            ->build();
    }
}
