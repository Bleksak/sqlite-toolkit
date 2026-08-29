<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ColumnConstraints implements StateInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return (
            ColumnConstraint::next($this, $token) ?? $this->host
                ->completeColumnDef($this->column, $this->end)
                ->next($token)
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->host
            ->completeColumnDef($this->column, $this->end)
            ->build();
    }
}
