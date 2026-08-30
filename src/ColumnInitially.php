<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ColumnInitially implements StateInterface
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
        if ($kind !== Token::KIND_DEFERRED && $kind !== Token::KIND_IMMEDIATE) {
            throw ParseError::unexpected($text, $start);
        }

        $this->column->defer(
            $this->deferrable,
            $kind === Token::KIND_DEFERRED,
            $end,
        );

        return new ColumnConstraints($this->host, $this->column, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
